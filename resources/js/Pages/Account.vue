<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import { formatPKR } from '../composables/useCurrency';

defineOptions({ layout: MainLayout });

const props = defineProps({
    provinces: { type: Array, default: () => [] },
    memberStats: { type: Object, default: null },
    orders: { type: Array, default: () => [] },
    addresses: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || null);

const activeTab = ref('orders');
const orderFilter = ref('all');
const authMode = ref('login');

const userInitials = computed(() => {
    if (!user.value?.name) return 'SO';
    return user.value.name
        .split(' ')
        .filter(Boolean)
        .slice(0, 2)
        .map((w) => w[0].toUpperCase())
        .join('');
});

const filteredOrders = computed(() => {
    if (orderFilter.value === 'all') return props.orders;
    if (orderFilter.value === 'active') {
        return props.orders.filter((o) => ['pending', 'confirmed', 'packing', 'dispatched'].includes(o.order_status));
    }
    if (orderFilter.value === 'delivered') {
        return props.orders.filter((o) => o.order_status === 'delivered');
    }
    if (orderFilter.value === 'cancelled') {
        return props.orders.filter((o) => o.order_status === 'cancelled');
    }
    return props.orders;
});

const progressSteps = [
    { key: 'pending', label: 'Placed' },
    { key: 'confirmed', label: 'Confirmed' },
    { key: 'packing', label: 'Packing' },
    { key: 'dispatched', label: 'Dispatched' },
    { key: 'delivered', label: 'Delivered' },
];

function stepIndex(status) {
    const idx = progressSteps.findIndex((s) => s.key === status);
    return idx === -1 ? 0 : idx;
}

const loginForm = useForm({ email: '', password: '', remember: true });
const forgotForm = useForm({ email: '' });
const forgotSent = ref(false);
const registerForm = useForm({ name: '', email: '', phone: '', password: '', password_confirmation: '' });
const profileForm = useForm({ name: user.value?.name || '', phone: user.value?.phone || '' });
const addressForm = useForm({
    label: 'Home',
    recipient_name: user.value?.name || '',
    phone: user.value?.phone || '',
    address_line: '',
    city: '',
    province: props.provinces[0] || 'Islamabad Capital Territory',
    postal_code: '',
});

watch(user, (u) => {
    if (!u) return;
    if (!profileForm.name) profileForm.name = u.name || '';
    if (!profileForm.phone) profileForm.phone = u.phone || '';
    if (!addressForm.recipient_name) addressForm.recipient_name = u.name || '';
    if (!addressForm.phone) addressForm.phone = u.phone || '';
});

function submitLogin() {
    loginForm.post('/login');
}
function submitForgot() {
    forgotSent.value = false;
    forgotForm.post('/forgot-password', {
        preserveScroll: true,
        onSuccess: () => {
            forgotSent.value = true;
            forgotForm.reset();
        },
    });
}
function submitRegister() {
    registerForm.post('/register');
}
function submitLogout() {
    router.post('/logout');
}
function submitProfile() {
    profileForm.patch('/account/profile', { preserveScroll: true });
}
function submitAddress() {
    addressForm.post('/account/addresses', {
        preserveScroll: true,
        onSuccess: () => addressForm.reset('address_line', 'city', 'postal_code'),
    });
}
function setDefaultAddress(id) {
    router.patch(`/account/addresses/${id}/default`, {}, { preserveScroll: true });
}
function deleteAddress(id) {
    router.delete(`/account/addresses/${id}`, { preserveScroll: true });
}
</script>

<template>
    <Head title="Customer Account" />

    <section class="page-hero page-hero--cream">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span><span>Customer Account</span>
            </nav>
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-end; gap: 1.5rem;">
                <div>
                    <span class="eyebrow">
                        <span class="eyebrow__dot"></span>
                        <span>{{ user ? `Member Since ${memberStats?.member_since || '2026'}` : 'Member Ledger' }}</span>
                    </span>
                    <h1 class="page-hero__title">
                        <template v-if="user">Welcome back, <em>{{ user.name.split(' ')[0] }}</em></template>
                        <template v-else>Your <em>Account</em> &amp; Orders</template>
                    </h1>
                </div>
                <div v-if="user" style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                    <Link href="/shop" class="btn btn--primary">Shop Current Harvests</Link>
                    <a v-if="user.is_admin" href="/admin" class="btn btn--outline">Open Admin Portal</a>
                    <button type="button" class="btn btn--outline" @click="submitLogout">Sign Out</button>
                </div>
            </div>

            <!-- Authenticated Member KPI Ledger Strip -->
            <dl v-if="user && memberStats" class="member-kpi-strip" aria-label="Account summary metrics">
                <div class="member-kpi">
                    <dt class="member-kpi__label">Total Orders</dt>
                    <dd class="member-kpi__value tabular-nums">{{ memberStats.total_orders }}</dd>
                </div>
                <div class="member-kpi">
                    <dt class="member-kpi__label">Active / In Transit</dt>
                    <dd class="member-kpi__value tabular-nums">{{ memberStats.active_orders }}</dd>
                </div>
                <div class="member-kpi">
                    <dt class="member-kpi__label">Delivered</dt>
                    <dd class="member-kpi__value tabular-nums">{{ memberStats.delivered_orders }}</dd>
                </div>
                <div class="member-kpi">
                    <dt class="member-kpi__label">Harvest Value</dt>
                    <dd class="member-kpi__value tabular-nums">{{ formatPKR(memberStats.lifetime_spend_pkr) }}</dd>
                </div>
            </dl>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <!-- Guest Sign-In / Registration + Recent Guest Orders -->
            <div v-if="!user">
                <div class="two-col-editorial" style="align-items: start;">
                    <div style="background: var(--color-ivory-pure); border: 1px solid var(--border-hairline); padding: clamp(1.5rem, 3vw, 2.5rem);">
                        <div class="account-tabs" style="margin-bottom: 1.75rem;">
                            <button type="button" class="account-tab" :class="{ 'is-active': authMode === 'login' }" @click="authMode = 'login'">Sign In</button>
                            <button type="button" class="account-tab" :class="{ 'is-active': authMode === 'register' }" @click="authMode = 'register'">Create Account</button>
                        </div>

                        <form v-if="authMode === 'login'" class="form-grid" @submit.prevent="submitLogin">
                            <div class="form-field form-field--full">
                                <label class="form-label" for="login-email">Email Address *</label>
                                <input id="login-email" v-model="loginForm.email" class="form-input" type="email" inputmode="email" autocomplete="email" required />
                                <span v-if="loginForm.errors.email" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ loginForm.errors.email }}</span>
                            </div>
                            <div class="form-field form-field--full">
                                <div style="display: flex; justify-content: space-between; align-items: baseline;">
                                    <label class="form-label" for="login-password">Password *</label>
                                    <button
                                        type="button"
                                        style="font-size: 0.72rem; color: var(--color-burgundy); text-decoration: underline; text-underline-offset: 3px;"
                                        @click="authMode = 'forgot'"
                                    >
                                        Forgot password?
                                    </button>
                                </div>
                                <input id="login-password" v-model="loginForm.password" class="form-input" type="password" autocomplete="current-password" required />
                            </div>
                            <div class="form-field form-field--full">
                                <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="loginForm.processing">Sign In</button>
                            </div>
                        </form>

                        <form v-else-if="authMode === 'forgot'" class="form-grid" @submit.prevent="submitForgot">
                            <div class="form-field form-field--full">
                                <p style="font-size: 0.9rem; color: var(--color-charcoal-secondary); line-height: 1.6; margin-bottom: 0.5rem;">
                                    Enter the email address associated with your account and we will send you a secure password reset link.
                                </p>
                                <label class="form-label" for="forgot-email">Email Address *</label>
                                <input id="forgot-email" v-model="forgotForm.email" class="form-input" type="email" inputmode="email" autocomplete="email" required />
                                <span v-if="forgotForm.errors.email" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ forgotForm.errors.email }}</span>
                            </div>
                            <div class="form-field form-field--full" style="display: grid; gap: 0.65rem;">
                                <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="forgotForm.processing">
                                    {{ forgotForm.processing ? 'Sending Link...' : 'Send Password Reset Link' }}
                                </button>
                                <button type="button" class="btn btn--outline" style="width: 100%;" @click="authMode = 'login'">
                                    ← Back to Sign In
                                </button>
                            </div>
                            <div v-if="forgotSent" class="form-field form-field--full">
                                <div class="form-notice is-visible" role="status">
                                    If an account matches that email, a password reset link has been sent to your inbox.
                                </div>
                            </div>
                        </form>

                        <form v-else class="form-grid" @submit.prevent="submitRegister">
                            <div class="form-field form-field--full">
                                <label class="form-label" for="reg-name">Full Name *</label>
                                <input id="reg-name" v-model="registerForm.name" class="form-input" type="text" autocomplete="name" required />
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="reg-email">Email Address *</label>
                                <input id="reg-email" v-model="registerForm.email" class="form-input" type="email" inputmode="email" autocomplete="email" required />
                                <span v-if="registerForm.errors.email" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ registerForm.errors.email }}</span>
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="reg-phone">Mobile Number</label>
                                <input id="reg-phone" v-model="registerForm.phone" class="form-input" type="tel" inputmode="tel" autocomplete="tel" placeholder="+92 3XX XXXXXXX" />
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="reg-pass">Password (min 8) *</label>
                                <input id="reg-pass" v-model="registerForm.password" class="form-input" type="password" required />
                                <span v-if="registerForm.errors.password" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ registerForm.errors.password }}</span>
                            </div>
                            <div class="form-field">
                                <label class="form-label" for="reg-pass2">Confirm Password *</label>
                                <input id="reg-pass2" v-model="registerForm.password_confirmation" class="form-input" type="password" required />
                            </div>
                            <div class="form-field form-field--full">
                                <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="registerForm.processing">Create Account</button>
                            </div>
                        </form>
                    </div>

                    <div>
                        <span class="eyebrow">Recent Session Orders</span>
                        <h2 style="font-family: var(--font-serif); font-size: 1.75rem; margin: 0.65rem 0 1.25rem;">Your Harvest Receipts</h2>
                        <div v-if="!orders.length" class="order-card">
                            <p style="color: var(--color-charcoal-secondary); line-height: 1.65;">
                                Sign in or create an account to save Pakistan delivery addresses, track courier dispatches live, and access your full Skardu harvest archive from any device.
                            </p>
                        </div>
                        <div v-for="o in orders" :key="o.order_number" class="order-card">
                            <div class="order-card__head">
                                <div style="display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.25rem 0.85rem;">
                                    <strong style="font-family: var(--font-serif); font-size: 1.35rem;">{{ o.order_number }}</strong>
                                    <span style="font-size: 0.8rem; color: var(--color-walnut);">{{ o.placed_at }}</span>
                                </div>
                                <span class="member-status-pill" :class="`is-${o.order_status}`">{{ o.status_label }}</span>
                            </div>
                            <p style="margin: 0.9rem 0; font-size: 0.9rem; color: var(--color-charcoal-secondary);">{{ o.items_summary }}</p>
                            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 0.75rem;">
                                <span class="tabular-nums" style="font-weight: 500;">Total: {{ formatPKR(o.total_pkr) }}</span>
                                <Link :href="`/orders/${o.order_number}/confirmation`" class="btn--ghost-link">View Receipt →</Link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Authenticated Luxury Member Dashboard -->
            <div v-else class="member-shell">
                <!-- Left Editorial Sidebar -->
                <aside class="member-sidebar">
                    <div class="member-identity">
                        <div class="member-avatar">{{ userInitials }}</div>
                        <div style="min-width: 0;">
                            <div class="member-identity__name">{{ user.name }}</div>
                            <div class="member-identity__email">{{ user.email }}</div>
                            <div v-if="user.phone" class="member-identity__phone">{{ user.phone }}</div>
                        </div>
                    </div>

                    <nav class="member-nav" role="tablist" aria-label="Account sections">
                        <button
                            type="button"
                            class="member-nav__item"
                            :class="{ 'is-active': activeTab === 'orders' }"
                            @click="activeTab = 'orders'"
                        >
                            <span>Order History</span>
                            <span class="member-nav__count tabular-nums">{{ orders.length }}</span>
                        </button>
                        <button
                            type="button"
                            class="member-nav__item"
                            :class="{ 'is-active': activeTab === 'addresses' }"
                            @click="activeTab = 'addresses'"
                        >
                            <span>Saved Addresses</span>
                            <span class="member-nav__count tabular-nums">{{ addresses.length }}</span>
                        </button>
                        <button
                            type="button"
                            class="member-nav__item"
                            :class="{ 'is-active': activeTab === 'profile' }"
                            @click="activeTab = 'profile'"
                        >
                            <span>Profile Details</span>
                            <span>→</span>
                        </button>
                    </nav>

                    <div class="member-concierge">
                        <div class="member-concierge__label">Orchard Concierge</div>
                        <p class="member-concierge__text">
                            Need to adjust a delivery address, check courier tracking, or arrange a bespoke Eid gift box?
                        </p>
                        <Link href="/contact" class="btn--ghost-link">Contact Customer Care →</Link>
                    </div>
                </aside>

                <!-- Right Main Panel -->
                <div class="member-main">
                    <!-- ORDER HISTORY TAB -->
                    <div v-if="activeTab === 'orders'">
                        <div class="member-panel-head">
                            <div>
                                <span class="eyebrow">Dispatch Ledger</span>
                                <h2 class="member-panel-title">Your Harvest Orders</h2>
                            </div>
                            <div class="featured-filters" role="group" aria-label="Filter orders by status">
                                <button type="button" class="filter-tab" :class="{ 'is-active': orderFilter === 'all' }" @click="orderFilter = 'all'">All ({{ orders.length }})</button>
                                <button type="button" class="filter-tab" :class="{ 'is-active': orderFilter === 'active' }" @click="orderFilter = 'active'">Active</button>
                                <button type="button" class="filter-tab" :class="{ 'is-active': orderFilter === 'delivered' }" @click="orderFilter = 'delivered'">Delivered</button>
                                <button type="button" class="filter-tab" :class="{ 'is-active': orderFilter === 'cancelled' }" @click="orderFilter = 'cancelled'">Cancelled</button>
                            </div>
                        </div>

                        <div v-if="!filteredOrders.length" class="order-card" style="text-align: center; padding: 3.25rem 1.5rem;">
                            <img src="/assets/brand/logo-emblem.png" alt="" width="44" height="44" style="margin: 0 auto 1rem; opacity: 0.7;" />
                            <h3 style="font-family: var(--font-serif); font-size: 1.6rem;">
                                {{ orders.length ? 'No orders in this filter.' : 'No harvest orders yet.' }}
                            </h3>
                            <p style="color: var(--color-charcoal-secondary); margin: 0.65rem auto 1.5rem; max-width: 44ch;">
                                {{ orders.length ? 'Switch to All to view your complete order archive.' : 'Orders placed through Checkout appear here with live dispatch tracking and archival receipts.' }}
                            </p>
                            <button v-if="orders.length" type="button" class="btn btn--outline" @click="orderFilter = 'all'">Show All Orders</button>
                            <Link v-else href="/shop" class="btn btn--primary">Browse Current Harvests</Link>
                        </div>

                        <article v-for="o in filteredOrders" :key="o.order_number" class="member-order-card">
                            <div class="member-order-card__head">
                                <div>
                                    <div style="display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.3rem 0.9rem;">
                                        <strong class="member-order-card__num">{{ o.order_number }}</strong>
                                        <span class="member-order-card__date">{{ o.placed_at }} · {{ o.shipping_city }}</span>
                                    </div>
                                </div>
                                <span class="member-status-pill" :class="`is-${o.order_status}`">{{ o.status_label }}</span>
                            </div>

                            <!-- Visual 5-Stage Dispatch Progress Bar (for non-cancelled orders) -->
                            <div v-if="!o.is_cancelled" class="member-progress" :aria-label="`Order stage: ${o.status_label}`">
                                <div
                                    v-for="(step, idx) in progressSteps"
                                    :key="step.key"
                                    class="member-progress__step"
                                    :class="{
                                        'is-done': idx < stepIndex(o.order_status),
                                        'is-current': idx === stepIndex(o.order_status),
                                    }"
                                >
                                    <span class="member-progress__dot"></span>
                                    <span class="member-progress__label">{{ step.label }}</span>
                                </div>
                            </div>

                            <!-- Pending Order 1-Click Confirmation Callout -->
                            <div v-if="o.is_pending && o.verify_url" class="member-order-alert">
                                <span>Awaiting your confirmation before hand-grading &amp; packing.</span>
                                <a :href="o.verify_url" class="btn btn--primary" style="min-height: 38px; padding: 0.5rem 1.15rem;">Confirm Order Now →</a>
                            </div>

                            <!-- Courier Tracking Strip -->
                            <div v-if="o.courier_name || o.tracking_number" class="member-tracking-bar">
                                <span>Courier Dispatch: <strong>{{ o.courier_name }}</strong></span>
                                <span v-if="o.tracking_number" class="tabular-nums">Tracking #: <strong>{{ o.tracking_number }}</strong></span>
                            </div>

                            <!-- Visual Harvest Items List with Thumbnails -->
                            <div class="member-order-items">
                                <div v-for="(item, idx) in o.items" :key="idx" class="member-order-item">
                                    <img :src="item.image" :alt="item.product_name" class="member-order-item__img" />
                                    <div style="min-width: 0; flex: 1;">
                                        <Link
                                            v-if="item.product_slug"
                                            :href="`/products/${item.product_slug}`"
                                            class="member-order-item__name"
                                        >
                                            {{ item.product_name }}
                                        </Link>
                                        <div v-else class="member-order-item__name">{{ item.product_name }}</div>
                                        <div class="member-order-item__meta tabular-nums">{{ item.weight_label }} × {{ item.quantity }}</div>
                                    </div>
                                    <div class="member-order-item__price tabular-nums">{{ formatPKR(item.line_total_pkr) }}</div>
                                </div>
                            </div>

                            <div class="member-order-card__foot">
                                <div>
                                    <span class="member-order-card__total tabular-nums">{{ formatPKR(o.total_pkr) }}</span>
                                    <span class="member-order-card__pay">{{ o.payment_method_label }} · {{ o.payment_status_label }}</span>
                                </div>
                                <Link :href="`/orders/${o.order_number}/confirmation`" class="btn--ghost-link">View Archival Receipt →</Link>
                            </div>
                        </article>
                    </div>

                    <!-- SAVED ADDRESSES TAB -->
                    <div v-if="activeTab === 'addresses'">
                        <div class="member-panel-head">
                            <div>
                                <span class="eyebrow">Pakistan Delivery Book</span>
                                <h2 class="member-panel-title">Saved Addresses</h2>
                            </div>
                        </div>

                        <div class="member-addresses-grid">
                            <div>
                                <div v-if="!addresses.length" class="order-card">
                                    <p style="color: var(--color-charcoal-secondary);">No saved delivery addresses yet. Add your primary address for faster checkout.</p>
                                </div>
                                <div v-for="a in addresses" :key="a.id" class="order-card" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                                    <div>
                                        <div style="display: flex; align-items: center; gap: 0.6rem;">
                                            <strong style="font-family: var(--font-serif); font-size: 1.3rem;">{{ a.label }}</strong>
                                            <span v-if="a.is_default" class="member-status-pill is-delivered">Default</span>
                                        </div>
                                        <div style="font-size: 0.9rem; color: var(--color-charcoal-secondary); margin-top: 0.45rem; line-height: 1.6;">
                                            {{ a.recipient_name }}<br />
                                            {{ a.address_line }}<br />
                                            {{ a.city }}, {{ a.province }} {{ a.postal_code }}<br />
                                            {{ a.phone }}
                                        </div>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 0.9rem;">
                                        <button
                                            v-if="!a.is_default"
                                            type="button"
                                            class="cart-item__remove"
                                            style="color: var(--color-burgundy);"
                                            @click="setDefaultAddress(a.id)"
                                        >
                                            Set as Default
                                        </button>
                                        <button type="button" class="cart-item__remove" @click="deleteAddress(a.id)">Remove</button>
                                    </div>
                                </div>
                            </div>

                            <div style="background: var(--color-cream-soft); border: 1px solid var(--border-hairline); padding: clamp(1.35rem, 3vw, 2rem);">
                                <h3 style="font-family: var(--font-serif); font-size: 1.55rem; margin-bottom: 1.25rem;">Add Delivery Address</h3>
                                <form class="form-grid" @submit.prevent="submitAddress">
                                    <div class="form-field">
                                        <label class="form-label" for="addr-label">Label</label>
                                        <input id="addr-label" v-model="addressForm.label" class="form-input" type="text" required placeholder="Home / Office" />
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label" for="addr-name">Recipient Name *</label>
                                        <input id="addr-name" v-model="addressForm.recipient_name" class="form-input" type="text" required />
                                    </div>
                                    <div class="form-field form-field--full">
                                        <label class="form-label" for="addr-street">Street Address *</label>
                                        <input id="addr-street" v-model="addressForm.address_line" class="form-input" type="text" required />
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label" for="addr-city">City *</label>
                                        <input id="addr-city" v-model="addressForm.city" class="form-input" type="text" required />
                                    </div>
                                    <div class="form-field">
                                        <label class="form-label" for="addr-province">Province *</label>
                                        <select id="addr-province" v-model="addressForm.province" class="form-select" required>
                                            <option v-for="p in provinces" :key="p" :value="p">{{ p }}</option>
                                        </select>
                                    </div>
                                    <div class="form-field form-field--full">
                                        <label class="form-label" for="addr-phone">Mobile Number *</label>
                                        <input id="addr-phone" v-model="addressForm.phone" class="form-input" type="tel" inputmode="tel" autocomplete="tel" required />
                                    </div>
                                    <div class="form-field form-field--full">
                                        <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="addressForm.processing">Save Address</button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- PROFILE DETAILS TAB -->
                    <div v-if="activeTab === 'profile'">
                        <div class="member-panel-head">
                            <div>
                                <span class="eyebrow">Member Information</span>
                                <h2 class="member-panel-title">Profile Details</h2>
                            </div>
                        </div>

                        <div style="background: var(--color-ivory-pure); border: 1px solid var(--border-hairline); padding: clamp(1.5rem, 3vw, 2.25rem); max-width: 640px;">
                            <form class="form-grid" @submit.prevent="submitProfile">
                                <div class="form-field form-field--full">
                                    <label class="form-label" for="prof-name">Full Name</label>
                                    <input id="prof-name" v-model="profileForm.name" class="form-input" type="text" required />
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="prof-email">Email Address</label>
                                    <input id="prof-email" :value="user.email" class="form-input" type="email" disabled style="opacity: 0.72;" />
                                </div>
                                <div class="form-field">
                                    <label class="form-label" for="prof-phone">Mobile / WhatsApp Number</label>
                                    <input id="prof-phone" v-model="profileForm.phone" class="form-input" type="tel" inputmode="tel" autocomplete="tel" placeholder="+92 3XX XXXXXXX" />
                                </div>
                                <div class="form-field form-field--full">
                                    <button type="submit" class="btn btn--primary" :disabled="profileForm.processing">
                                        {{ profileForm.processing ? 'Saving...' : 'Save Profile Details' }}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
