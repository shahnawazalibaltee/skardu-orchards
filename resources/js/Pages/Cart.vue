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
    if (cart.value.subtotal >= selectedZone.value.free_shipping_threshold_pkr) return 0;
    return selectedZone.value.rate_pkr;
});

const remaining = computed(() => {
    const threshold = selectedZone.value?.free_shipping_threshold_pkr || 6000;
    return Math.max(0, threshold - cart.value.subtotal);
});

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
                            class="cart-item"
                            style="grid-template-columns: 96px 1fr; padding-block: 1.45rem;"
                        >
                            <Link :href="`/products/${item.slug}`">
                                <img class="cart-item__img" style="width: 96px; height: 120px;" :src="item.image" :alt="item.name" />
                            </Link>
                            <div>
                                <div class="cart-item__top">
                                    <div>
                                        <Link :href="`/products/${item.slug}`" class="cart-item__name" style="font-size: 1.35rem;">{{ item.name }}</Link>
                                        <div class="cart-item__variant">{{ item.weight }} · {{ item.origin }} · SKU {{ item.sku }}</div>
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
                    <div class="form-field" style="margin-bottom: 1.1rem;">
                        <label class="form-label" for="cart-shipping-zone">Pakistan Delivery Region</label>
                        <select id="cart-shipping-zone" v-model="selectedZoneCode" class="form-select">
                            <option v-for="z in shippingZones" :key="z.code" :value="z.code">
                                {{ z.name }} ({{ z.estimated_days }})
                            </option>
                        </select>
                    </div>
                    <div class="summary-line">
                        <span>Harvest Subtotal ({{ cart.count }} items)</span>
                        <span class="tabular-nums">{{ formatPKR(cart.subtotal) }}</span>
                    </div>
                    <div class="summary-line">
                        <span>Estimated Delivery</span>
                        <span class="tabular-nums">{{ shippingCost === 0 ? 'Complimentary' : formatPKR(shippingCost) }}</span>
                    </div>
                    <div class="summary-line summary-line--total">
                        <span>Estimated Total</span>
                        <strong class="tabular-nums">{{ formatPKR(cart.subtotal + shippingCost) }}</strong>
                    </div>
                    <p style="font-size: 0.78rem; color: var(--color-walnut); margin: 0.85rem 0 1.4rem; line-height: 1.55;">
                        <template v-if="remaining > 0">
                            Add {{ formatPKR(remaining) }} more to unlock complimentary nationwide Pakistan delivery.
                        </template>
                        <template v-else>
                            Your order qualifies for complimentary nationwide Pakistan delivery.
                        </template>
                    </p>
                    <Link href="/checkout" class="btn btn--primary" style="width: 100%;">Proceed to Checkout</Link>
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
