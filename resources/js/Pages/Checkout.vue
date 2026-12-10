<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import { formatPKR } from '../composables/useCurrency';

defineOptions({ layout: MainLayout });

const props = defineProps({
    shippingZones: { type: Array, default: () => [] },
    provinces: { type: Array, default: () => [] },
    paymentMethods: { type: Array, default: () => [] },
    savedAddress: { type: Object, default: null },
    savedAddresses: { type: Array, default: () => [] },
});

const page = usePage();
const cart = computed(() => page.props.cart || { items: [], count: 0, subtotal: 0, gift_note: '' });
const user = computed(() => page.props.auth?.user || null);
const mobileSummaryOpen = ref(false);
const selectedAddressId = ref(props.savedAddress?.id ?? (props.savedAddresses[0]?.id || 'new'));

const form = useForm({
    customer_name: props.savedAddress?.recipient_name || user.value?.name || '',
    customer_email: user.value?.email || '',
    customer_phone: props.savedAddress?.phone || user.value?.phone || '',
    shipping_address: props.savedAddress?.address_line || '',
    shipping_city: props.savedAddress?.city || '',
    shipping_province: props.savedAddress?.province || props.provinces[0] || 'Islamabad Capital Territory',
    shipping_postal_code: props.savedAddress?.postal_code || '',
    shipping_zone_code: props.shippingZones[1]?.code || props.shippingZones[0]?.code || 'major',
    payment_method: props.paymentMethods[0]?.id || 'cod',
    gift_note: cart.value.gift_note || '',
});

const PK_CITY_DIRECTORY = [
    { city: 'Islamabad', province: 'Islamabad Capital Territory', zone: 'major' },
    { city: 'Rawalpindi', province: 'Punjab', zone: 'major' },
    { city: 'Lahore', province: 'Punjab', zone: 'major' },
    { city: 'Karachi', province: 'Sindh', zone: 'major' },
    { city: 'Skardu', province: 'Gilgit-Baltistan', zone: 'gb' },
    { city: 'Gilgit', province: 'Gilgit-Baltistan', zone: 'gb' },
    { city: 'Shigar', province: 'Gilgit-Baltistan', zone: 'gb' },
    { city: 'Khaplu', province: 'Gilgit-Baltistan', zone: 'gb' },
    { city: 'Hunza', province: 'Gilgit-Baltistan', zone: 'gb' },
    { city: 'Kharmang', province: 'Gilgit-Baltistan', zone: 'gb' },
    { city: 'Chilas', province: 'Gilgit-Baltistan', zone: 'gb' },
    { city: 'Astore', province: 'Gilgit-Baltistan', zone: 'gb' },
    { city: 'Ghizer', province: 'Gilgit-Baltistan', zone: 'gb' },
    { city: 'Peshawar', province: 'Khyber Pakhtunkhwa', zone: 'nationwide' },
    { city: 'Faisalabad', province: 'Punjab', zone: 'nationwide' },
    { city: 'Multan', province: 'Punjab', zone: 'nationwide' },
    { city: 'Gujranwala', province: 'Punjab', zone: 'nationwide' },
    { city: 'Sialkot', province: 'Punjab', zone: 'nationwide' },
    { city: 'Bahawalpur', province: 'Punjab', zone: 'nationwide' },
    { city: 'Sargodha', province: 'Punjab', zone: 'nationwide' },
    { city: 'Gujrat', province: 'Punjab', zone: 'nationwide' },
    { city: 'Sahiwal', province: 'Punjab', zone: 'nationwide' },
    { city: 'Hyderabad', province: 'Sindh', zone: 'nationwide' },
    { city: 'Sukkur', province: 'Sindh', zone: 'nationwide' },
    { city: 'Quetta', province: 'Balochistan', zone: 'nationwide' },
    { city: 'Abbottabad', province: 'Khyber Pakhtunkhwa', zone: 'nationwide' },
    { city: 'Mardan', province: 'Khyber Pakhtunkhwa', zone: 'nationwide' },
    { city: 'Swat', province: 'Khyber Pakhtunkhwa', zone: 'nationwide' },
    { city: 'Muzaffarabad', province: 'Azad Jammu & Kashmir', zone: 'nationwide' },
    { city: 'Mirpur', province: 'Azad Jammu & Kashmir', zone: 'nationwide' },
];

const zoneAutoHint = ref('');

function syncZoneFromCity(rawCity) {
    const clean = String(rawCity || '').trim().toLowerCase();
    if (!clean) {
        zoneAutoHint.value = '';
        return;
    }
    const matched = PK_CITY_DIRECTORY.find((entry) => entry.city.toLowerCase() === clean);
    if (!matched) {
        zoneAutoHint.value = '';
        return;
    }
    if (props.provinces.includes(matched.province)) {
        form.shipping_province = matched.province;
    }
    const targetZone = props.shippingZones.find((z) => z.code === matched.zone);
    if (targetZone) {
        form.shipping_zone_code = targetZone.code;
        zoneAutoHint.value = `Auto-matched for ${matched.city} (${targetZone.estimated_days})`;
    }
}

watch(() => form.shipping_city, (cityVal) => {
    syncZoneFromCity(cityVal);
});

watch(() => form.shipping_province, (prov) => {
    const hasGb = props.shippingZones.some((z) => z.code === 'gb');
    const hasNationwide = props.shippingZones.some((z) => z.code === 'nationwide');
    if (prov === 'Gilgit-Baltistan' && hasGb) {
        form.shipping_zone_code = 'gb';
    } else if (prov !== 'Gilgit-Baltistan' && form.shipping_zone_code === 'gb' && hasNationwide) {
        const cleanCity = String(form.shipping_city || '').trim().toLowerCase();
        const isMajor = ['islamabad', 'rawalpindi', 'lahore', 'karachi'].includes(cleanCity);
        form.shipping_zone_code = isMajor && props.shippingZones.some((z) => z.code === 'major') ? 'major' : 'nationwide';
    }
});

const activeZone = computed(() => props.shippingZones.find((z) => z.code === form.shipping_zone_code) || props.shippingZones[0]);

const shippingPkr = computed(() => {
    if (!cart.value.subtotal || !activeZone.value) return 0;
    if (cart.value.free_shipping_coupon) return 0;
    if (cart.value.subtotal >= activeZone.value.free_shipping_threshold_pkr) return 0;
    return activeZone.value.rate_pkr;
});

const discountPkr = computed(() => cart.value.discount_pkr || 0);
const grandTotalPkr = computed(() => Math.max(0, (cart.value.subtotal || 0) - discountPkr.value) + shippingPkr.value);

const promoInput = ref('');
const promoBusy = ref(false);

function applyCheckoutPromo() {
    if (!promoInput.value.trim() || promoBusy.value) return;
    promoBusy.value = true;
    router.post(
        '/cart/coupon',
        { code: promoInput.value.trim() },
        {
            preserveScroll: true,
            onSuccess: () => { promoInput.value = ''; },
            onFinish: () => { promoBusy.value = false; },
        }
    );
}

function removeCheckoutPromo() {
    router.delete('/cart/coupon', { preserveScroll: true });
}

function selectSavedAddress(addr) {
    selectedAddressId.value = addr.id;
    form.customer_name = addr.recipient_name || form.customer_name;
    form.customer_phone = addr.phone || form.customer_phone;
    form.shipping_address = addr.address_line || '';
    form.shipping_city = addr.city || '';
    form.shipping_province = addr.province || props.provinces[0] || 'Islamabad Capital Territory';
    form.shipping_postal_code = addr.postal_code || '';
}

function selectNewAddress() {
    selectedAddressId.value = 'new';
    form.shipping_address = '';
    form.shipping_city = '';
    form.shipping_postal_code = '';
}

function submitOrder() {
    form.post('/checkout');
}
</script>

<template>
    <Head title="Checkout" />

    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span><Link href="/cart">Bag</Link><span>/</span><span>Checkout</span>
            </nav>
            <span class="eyebrow"><span class="eyebrow__dot"></span><span>Direct Pakistan Fulfillment</span></span>
            <h1 class="page-hero__title">Checkout &amp; <em>Dispatch</em></h1>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div v-if="!cart.items.length" style="text-align: center; padding: 3rem 0;">
                <h2 class="display-heading">Your bag is currently empty.</h2>
                <p style="color: var(--color-charcoal-secondary); margin: 0.85rem 0 1.85rem;">Add seasonal Baltistan harvests to your bag before checking out.</p>
                <Link href="/shop" class="btn btn--primary">Browse Harvests</Link>
            </div>

            <div v-else class="commerce-layout">
                <div>
                    <!-- Mobile-Only Collapsible Order Summary Banner -->
                    <div class="checkout-mobile-summary">
                        <button
                            type="button"
                            class="checkout-mobile-summary__toggle"
                            :aria-expanded="mobileSummaryOpen"
                            @click="mobileSummaryOpen = !mobileSummaryOpen"
                        >
                            <span>
                                <strong style="color: var(--color-burgundy); font-weight: 500;">
                                    {{ mobileSummaryOpen ? 'Hide' : 'Show' }} Order Summary
                                </strong>
                                <span style="color: var(--color-walnut); margin-left: 0.45rem;">({{ cart.count || cart.items.length }} {{ (cart.count || cart.items.length) === 1 ? 'item' : 'items' }})</span>
                            </span>
                            <strong class="tabular-nums" style="font-family: var(--font-serif); font-size: 1.25rem; color: var(--color-charcoal);">
                                {{ formatPKR(grandTotalPkr) }}
                            </strong>
                        </button>
                        <div v-show="mobileSummaryOpen" class="checkout-mobile-summary__body">
                            <div
                                v-for="it in cart.items"
                                :key="`mob-${it.variant_id}`"
                                style="display: flex; justify-content: space-between; gap: 0.75rem; padding-block: 0.65rem; border-bottom: 1px solid var(--border-hairline); font-size: 0.85rem;"
                            >
                                <div>
                                    <strong>{{ it.name }}</strong>
                                    <div style="font-size: 0.75rem; color: var(--color-walnut);">{{ it.weight }} × {{ it.quantity }}</div>
                                    <div v-if="it.custom_details" class="cart-item__custom">{{ it.custom_details }}</div>
                                </div>
                                <span class="tabular-nums">{{ formatPKR(it.line_total) }}</span>
                            </div>
                            <div style="margin-top: 0.85rem;">
                                <div class="summary-line"><span>Subtotal</span><span class="tabular-nums">{{ formatPKR(cart.subtotal) }}</span></div>
                                <div v-if="discountPkr > 0" class="summary-line" style="color: #2f5b3a;"><span>Promo ({{ cart.coupon_code }})</span><span class="tabular-nums">− {{ formatPKR(discountPkr) }}</span></div>
                                <div class="summary-line"><span>Pakistan Delivery</span><span class="tabular-nums">{{ shippingPkr === 0 ? 'Complimentary' : formatPKR(shippingPkr) }}</span></div>
                                <div class="summary-line summary-line--total"><span>Total</span><strong class="tabular-nums">{{ formatPKR(grandTotalPkr) }}</strong></div>
                            </div>
                        </div>
                    </div>

                    <form @submit.prevent="submitOrder">
                        <div style="margin-bottom: 2.5rem;">
                            <span class="eyebrow">01 / Recipient &amp; Contact</span>
                            <h2 style="font-family: var(--font-serif); font-size: 1.75rem; margin: 0.55rem 0 1.35rem;">Contact Details</h2>
                            <div class="form-grid">
                                <div class="form-field form-field--full">
                                    <label class="form-label" for="co-name">Full Name *</label>
                                    <input id="co-name" v-model="form.customer_name" class="form-input" type="text" required autocomplete="name" />
                                    <span v-if="form.errors.customer_name" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ form.errors.customer_name }}</span>
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="co-email">Email Address *</label>
                                    <input id="co-email" v-model="form.customer_email" class="form-input" type="email" inputmode="email" required autocomplete="email" />
                                    <span v-if="form.errors.customer_email" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ form.errors.customer_email }}</span>
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="co-phone">Mobile / WhatsApp Number *</label>
                                    <input id="co-phone" v-model="form.customer_phone" class="form-input" type="tel" inputmode="tel" required autocomplete="tel" placeholder="+92 3XX XXXXXXX" />
                                    <span v-if="form.errors.customer_phone" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ form.errors.customer_phone }}</span>
                                </div>
                            </div>
                        </div>

                        <div style="margin-bottom: 2.5rem; padding-top: 2rem; border-top: 1px solid var(--border-hairline);">
                            <span class="eyebrow">02 / Delivery Address (Pakistan)</span>
                            <h2 style="font-family: var(--font-serif); font-size: 1.75rem; margin: 0.55rem 0 1.35rem;">Where Should We Dispatch?</h2>

                            <!-- 1-Tap Saved Address Picker (for Logged-In Members) -->
                            <div v-if="savedAddresses.length" style="margin-bottom: 1.5rem;">
                                <div class="form-label" style="margin-bottom: 0.65rem;">Choose a Saved Address or Enter a New One</div>
                                <div class="saved-address-grid" role="radiogroup" aria-label="Saved delivery addresses">
                                    <button
                                        v-for="addr in savedAddresses"
                                        :key="addr.id"
                                        type="button"
                                        class="saved-address-card"
                                        :class="{ 'is-selected': selectedAddressId === addr.id }"
                                        :aria-pressed="selectedAddressId === addr.id"
                                        @click="selectSavedAddress(addr)"
                                    >
                                        <div class="saved-address-card__head">
                                            <strong class="saved-address-card__label">{{ addr.label }}</strong>
                                            <span v-if="addr.is_default" class="member-status-pill is-delivered" style="padding: 0.15rem 0.5rem; font-size: 0.58rem;">Default</span>
                                        </div>
                                        <div class="saved-address-card__body">
                                            {{ addr.recipient_name }}<br />
                                            {{ addr.address_line }}, {{ addr.city }}<br />
                                            <span>{{ addr.phone }}</span>
                                        </div>
                                    </button>

                                    <button
                                        type="button"
                                        class="saved-address-card saved-address-card--new"
                                        :class="{ 'is-selected': selectedAddressId === 'new' }"
                                        :aria-pressed="selectedAddressId === 'new'"
                                        @click="selectNewAddress"
                                    >
                                        <strong class="saved-address-card__label">+ Deliver to a New Address</strong>
                                        <div class="saved-address-card__body">
                                            Enter a different address or ship a gift directly to family &amp; friends.
                                        </div>
                                    </button>
                                </div>
                            </div>

                            <div class="form-grid">
                                <div class="form-field form-field--full">
                                    <label class="form-label" for="co-address">Street Address, House / Sector *</label>
                                    <input id="co-address" v-model="form.shipping_address" class="form-input" type="text" required autocomplete="street-address" />
                                    <span v-if="form.errors.shipping_address" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ form.errors.shipping_address }}</span>
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="co-city">City *</label>
                                    <input
                                        id="co-city"
                                        v-model="form.shipping_city"
                                        class="form-input"
                                        type="text"
                                        list="pk-city-list"
                                        required
                                        autocomplete="address-level2"
                                        placeholder="Islamabad, Lahore, Karachi, Skardu..."
                                    />
                                    <datalist id="pk-city-list">
                                        <option v-for="item in PK_CITY_DIRECTORY" :key="item.city" :value="item.city" />
                                    </datalist>
                                    <span v-if="form.errors.shipping_city" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ form.errors.shipping_city }}</span>
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="co-province">Province / Territory *</label>
                                    <select id="co-province" v-model="form.shipping_province" class="form-select" required>
                                        <option v-for="p in provinces" :key="p" :value="p">{{ p }}</option>
                                    </select>
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="co-postal">Postal Code (Optional)</label>
                                    <input id="co-postal" v-model="form.shipping_postal_code" class="form-input" type="text" inputmode="numeric" autocomplete="postal-code" placeholder="e.g., 44000" />
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="co-zone">Shipping Region *</label>
                                    <select id="co-zone" v-model="form.shipping_zone_code" class="form-select" required>
                                        <option v-for="z in shippingZones" :key="z.code" :value="z.code">{{ z.name }} — {{ z.estimated_days }}</option>
                                    </select>
                                    <span v-if="zoneAutoHint" style="color: var(--color-orchard-green); font-size: 0.75rem; margin-top: 0.25rem; display: block;">✓ {{ zoneAutoHint }}</span>
                                </div>
                                <div class="form-field form-field--full">
                                    <label class="form-label" for="co-gift">Optional Gift Card Message</label>
                                    <textarea id="co-gift" v-model="form.gift_note" class="form-textarea" style="min-height: 84px;"></textarea>
                                </div>
                            </div>
                        </div>

                        <div style="margin-bottom: 2rem; padding-top: 2rem; border-top: 1px solid var(--border-hairline);">
                            <span class="eyebrow">03 / Payment Arrangement</span>
                            <h2 style="font-family: var(--font-serif); font-size: 1.75rem; margin: 0.55rem 0 1.25rem;">Supported Pakistani Payment Methods</h2>

                            <label
                                v-for="pay in paymentMethods"
                                :key="pay.id"
                                class="payment-option"
                                :class="{ 'is-selected': form.payment_method === pay.id }"
                            >
                                <input v-model="form.payment_method" type="radio" name="payment_method" :value="pay.id" />
                                <div>
                                    <div class="payment-option__title">
                                        {{ pay.name }}
                                        <span class="payment-option__badge">{{ pay.badge }}</span>
                                    </div>
                                    <div class="payment-option__desc">{{ pay.summary }}</div>
                                </div>
                            </label>
                        </div>

                        <div v-if="form.errors.cart" style="margin-bottom: 1.25rem; padding: 1rem; border: 1px solid var(--color-burgundy); background: var(--color-burgundy-tint); color: var(--color-burgundy-deep);">
                            {{ form.errors.cart }}
                        </div>

                        <button type="submit" class="btn btn--primary" style="width: 100%; min-height: 54px;" :disabled="form.processing">
                            {{ form.processing ? 'Confirming Order...' : `Confirm Harvest Order — ${formatPKR(grandTotalPkr)}` }}
                        </button>
                    </form>
                </div>

                <aside class="summary-panel">
                    <h2 class="summary-panel__title">Order Summary</h2>
                    <div>
                        <div
                            v-for="it in cart.items"
                            :key="it.variant_id"
                            style="display: flex; justify-content: space-between; gap: 1rem; padding-block: 0.75rem; border-bottom: 1px solid var(--border-hairline); font-size: 0.88rem;"
                        >
                            <div>
                                <strong>{{ it.name }}</strong>
                                <div style="font-size: 0.76rem; color: var(--color-walnut);">{{ it.weight }} × {{ it.quantity }}</div>
                                <div v-if="it.custom_details" class="cart-item__custom">{{ it.custom_details }}</div>
                            </div>
                            <span class="tabular-nums">{{ formatPKR(it.line_total) }}</span>
                        </div>
                    </div>

                    <div class="promo-bar" style="margin: 1rem 0;">
                        <div v-if="cart.coupon_code" class="promo-applied">
                            <span>Promo <strong>{{ cart.coupon_code }}</strong> active</span>
                            <button type="button" class="cart-item__remove" @click="removeCheckoutPromo">Remove</button>
                        </div>
                        <form v-else class="promo-form" @submit.prevent="applyCheckoutPromo">
                            <input
                                v-model="promoInput"
                                type="text"
                                class="promo-form__input"
                                placeholder="Promo code (e.g. WELCOME10)"
                                aria-label="Promo code"
                            />
                            <button type="submit" class="promo-form__btn" :disabled="promoBusy || !promoInput.trim()">
                                {{ promoBusy ? '...' : 'Apply' }}
                            </button>
                        </form>
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <div class="summary-line"><span>Subtotal</span><span class="tabular-nums">{{ formatPKR(cart.subtotal) }}</span></div>
                        <div v-if="discountPkr > 0" class="summary-line" style="color: #2f5b3a;"><span>Promo ({{ cart.coupon_code }})</span><span class="tabular-nums">− {{ formatPKR(discountPkr) }}</span></div>
                        <div class="summary-line"><span>Pakistan Delivery</span><span class="tabular-nums">{{ shippingPkr === 0 ? 'Complimentary' : formatPKR(shippingPkr) }}</span></div>
                        <div class="summary-line summary-line--total"><span>Total</span><strong class="tabular-nums">{{ formatPKR(grandTotalPkr) }}</strong></div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</template>
