<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import ProductCard from '../Components/ProductCard.vue';
import { formatPKR } from '../composables/useCurrency';

defineOptions({ layout: MainLayout });

const props = defineProps({
    shippingZones: { type: Array, default: () => [] },
    featuredProducts: { type: Array, default: () => [] },
});

const page = usePage();
const cart = computed(() => page.props.cart || { items: [], count: 0, subtotal: 0, gift_note: '', free_shipping_threshold: 6000 });

const selectedZoneCode = ref(props.shippingZones[1]?.code || props.shippingZones[0]?.code || 'major');
const giftNote = ref(cart.value.gift_note || '');

watch(
    () => cart.value.gift_note,
    (val) => {
        if (typeof val === 'string' && val !== giftNote.value) {
            giftNote.value = val;
        }
    }
);

const selectedZone = computed(() => props.shippingZones.find((z) => z.code === selectedZoneCode.value) || props.shippingZones[0]);

const shippingCost = computed(() => {
    if (!cart.value.subtotal || !selectedZone.value) return 0;
    if (cart.value.free_shipping_coupon) return 0;
    if (cart.value.subtotal >= selectedZone.value.free_shipping_threshold_pkr) return 0;
    return selectedZone.value.rate_pkr;
});

const remaining = computed(() => {
    if (cart.value.free_shipping_coupon) return 0;
    const threshold = selectedZone.value?.free_shipping_threshold_pkr || 6000;
    return Math.max(0, threshold - cart.value.subtotal);
});

const freeShippingPct = computed(() => {
    if (cart.value.free_shipping_coupon) return 100;
    const threshold = selectedZone.value?.free_shipping_threshold_pkr || 6000;
    return Math.min(100, Math.round((cart.value.subtotal / threshold) * 100));
});

const estimatedTotal = computed(() => {
    return Math.max(0, (cart.value.subtotal || 0) - (cart.value.discount_pkr || 0)) + shippingCost.value;
});

const promoCodeInput = ref('');
const promoLoading = ref(false);

function applyPromo() {
    if (!promoCodeInput.value.trim() || promoLoading.value) return;
    promoLoading.value = true;
    router.post(
        '/cart/coupon',
        { code: promoCodeInput.value.trim() },
        {
            preserveScroll: true,
            onSuccess: () => { promoCodeInput.value = ''; },
            onFinish: () => { promoLoading.value = false; },
        }
    );
}

function removePromo() {
    router.delete('/cart/coupon', { preserveScroll: true });
}

function quickAddPairing(variantId) {
    router.post('/cart/items', { variant_id: variantId, quantity: 1 }, { preserveScroll: true });
}

function updateQty(variantId, qty) {
    router.patch(`/cart/items/${variantId}`, { quantity: qty }, { preserveScroll: true });
}

function removeItem(variantId) {
    router.delete(`/cart/items/${variantId}`, { preserveScroll: true });
}

function saveGiftNote() {
    router.patch('/cart/gift-note', { gift_note: giftNote.value }, { preserveScroll: true });
}
</script>

<template>
    <Head title="Shopping Bag" />

    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span><span>Shopping Bag</span>
            </nav>
            <span class="eyebrow">Your Selection</span>
            <h1 class="page-hero__title">Shopping <em>Bag</em></h1>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div v-if="!cart.items.length" style="max-width: 520px; margin: 2rem auto; text-align: center;">
                <h2 class="display-heading">Your bag is empty.</h2>
                <p style="color: var(--color-charcoal-secondary); margin: 1rem 0 2rem;">
                    Explore our single-valley sun-dried apricots, hand-cracked mountain walnuts, mulberries, sour cherries, and curated gift boxes.
                </p>
                <Link href="/shop" class="btn btn--primary">Explore All Harvests</Link>
            </div>

            <div v-else class="commerce-layout">
                <div>
                    <div style="border-top: 1px solid var(--border-medium);">
                        <div
                            v-for="item in cart.items"
                            :key="item.variant_id"
                            class="cart-item cart-page-item"
                        >
                            <Link :href="`/products/${item.slug}`">
                                <img class="cart-item__img cart-page-item__img" :src="item.image" :alt="item.name" />
                            </Link>
                            <div>
                                <div class="cart-item__top">
                                    <div>
                                        <Link :href="`/products/${item.slug}`" class="cart-item__name cart-page-item__name">{{ item.name }}</Link>
                                        <div class="cart-item__variant">{{ item.weight }} · {{ item.origin }} · SKU {{ item.sku }}</div>
                                        <div v-if="item.custom_details" class="cart-item__custom">Box Selection: {{ item.custom_details }}</div>
                                    </div>
                                    <button type="button" class="cart-item__remove" @click="removeItem(item.variant_id)">Remove</button>
                                </div>
                                <div class="cart-item__bottom" style="margin-top: 1.35rem;">
                                    <div class="qty-control">
                                        <button type="button" class="qty-control__btn" @click="updateQty(item.variant_id, item.quantity - 1)">−</button>
                                        <span class="qty-control__val tabular-nums">{{ item.quantity }}</span>
                                        <button type="button" class="qty-control__btn" @click="updateQty(item.variant_id, item.quantity + 1)">+</button>
                                    </div>
                                    <div style="text-align: right;">
                                        <div class="cart-item__price tabular-nums" style="font-size: 1.05rem;">{{ formatPKR(item.line_total) }}</div>
                                        <div style="font-size: 0.75rem; color: var(--color-walnut);">{{ formatPKR(item.unit_price) }} each</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div v-if="cart.pairings && cart.pairings.length" class="bag-pairings" style="margin-top: 2rem;">
                        <div class="bag-pairings__title">Recommended Valley Pairings</div>
                        <div class="bag-pairings__list bag-pairings__list--row">
                            <div v-for="pair in cart.pairings" :key="pair.variant_id" class="bag-pairing-card">
                                <img :src="pair.image" :alt="pair.name" class="bag-pairing-card__img" />
                                <div class="bag-pairing-card__info">
                                    <Link :href="`/products/${pair.slug}`" class="bag-pairing-card__name">{{ pair.name }}</Link>
                                    <div class="bag-pairing-card__meta tabular-nums">{{ pair.weight }} · {{ formatPKR(pair.price) }}</div>
                                </div>
                                <button type="button" class="bag-pairing-card__btn" @click="quickAddPairing(pair.variant_id)">+ Add</button>
                            </div>
                        </div>
                    </div>

                    <div style="margin-top: 2rem;">
                        <label class="form-label" for="cart-gift-note">Complimentary Printed Gift Message (Optional)</label>
                        <textarea
                            id="cart-gift-note"
                            v-model="giftNote"
                            class="form-textarea"
                            style="margin-top: 0.55rem; min-height: 92px;"
                            placeholder="Add a brief card message for your recipient..."
                            @blur="saveGiftNote"
                        ></textarea>
                    </div>
                </div>

                <aside class="summary-panel">
                    <h2 class="summary-panel__title">Order Summary</h2>

                    <div class="shipping-progress" style="margin-bottom: 1.15rem;">
                        <div class="shipping-progress__label">
                            <template v-if="remaining > 0">
                                Add <strong class="tabular-nums">{{ formatPKR(remaining) }}</strong> for complimentary Pakistan delivery
                            </template>
                            <template v-else>
                                <span style="color: #2f5b3a; font-weight: 500;">✓ Complimentary nationwide delivery unlocked</span>
                            </template>
                        </div>
                        <div class="shipping-progress__track">
                            <div class="shipping-progress__fill" :style="{ width: freeShippingPct + '%' }"></div>
                        </div>
                    </div>

                    <div class="form-field" style="margin-bottom: 1.1rem;">
                        <label class="form-label" for="cart-shipping-zone">Pakistan Delivery Region</label>
                        <select id="cart-shipping-zone" v-model="selectedZoneCode" class="form-select">
                            <option v-for="z in shippingZones" :key="z.code" :value="z.code">
                                {{ z.name }} ({{ z.estimated_days }})
                            </option>
                        </select>
                    </div>

                    <!-- Promo Code Box -->
                    <div class="promo-bar" style="margin-bottom: 1.15rem;">
                        <label class="form-label" for="cart-promo-input" style="display: block; margin-bottom: 0.45rem;">Promo / Privilege Code</label>
                        <div v-if="cart.coupon_code" class="promo-applied">
                            <span>Code <strong>{{ cart.coupon_code }}</strong> active</span>
                            <button type="button" class="cart-item__remove" @click="removePromo">Remove</button>
                        </div>
                        <form v-else class="promo-form" @submit.prevent="applyPromo">
                            <input
                                id="cart-promo-input"
                                v-model="promoCodeInput"
                                type="text"
                                class="promo-form__input"
                                placeholder="Enter code (e.g. WELCOME10)"
                            />
                            <button type="submit" class="promo-form__btn" :disabled="promoLoading || !promoCodeInput.trim()">
                                {{ promoLoading ? '...' : 'Apply' }}
                            </button>
                        </form>
                    </div>

                    <div class="summary-line">
                        <span>Harvest Subtotal ({{ cart.count }} items)</span>
                        <span class="tabular-nums">{{ formatPKR(cart.subtotal) }}</span>
                    </div>
                    <div v-if="cart.discount_pkr > 0" class="summary-line" style="color: #2f5b3a;">
                        <span>Promo ({{ cart.coupon_code }})</span>
                        <span class="tabular-nums">− {{ formatPKR(cart.discount_pkr) }}</span>
                    </div>
                    <div class="summary-line">
                        <span>Estimated Delivery</span>
                        <span class="tabular-nums">{{ shippingCost === 0 ? 'Complimentary' : formatPKR(shippingCost) }}</span>
                    </div>
                    <div class="summary-line summary-line--total">
                        <span>Estimated Total</span>
                        <strong class="tabular-nums">{{ formatPKR(estimatedTotal) }}</strong>
                    </div>
                    <Link href="/checkout" class="btn btn--primary" style="width: 100%; margin-top: 1.25rem;">Proceed to Checkout</Link>
                    <Link href="/shop" class="btn btn--outline" style="width: 100%; margin-top: 0.7rem;">Continue Browsing</Link>
                </aside>
            </div>
        </div>
    </section>

    <section class="editorial-band editorial-band--soft">
        <div class="container">
            <div class="featured-topbar" style="border-bottom: none; padding-bottom: 0; margin-bottom: 2rem;">
                <div>
                    <span class="eyebrow">Complete Your Table</span>
                    <h2 class="display-heading" style="margin-top: 0.65rem;">Signature Harvest Additions</h2>
                </div>
                <Link href="/shop" class="btn--ghost-link">Shop All →</Link>
            </div>
            <div class="product-grid">
                <ProductCard v-for="product in featuredProducts" :key="product.id" :product="product" />
            </div>
        </div>
    </section>
</template>
