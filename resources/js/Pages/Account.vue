<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import { formatPKR } from '../composables/useCurrency';

defineOptions({ layout: MainLayout });

const props = defineProps({
    provinces: { type: Array, default: () => [] },
    orders: { type: Array, default: () => [] },
    addresses: { type: Array, default: () => [] },
});

const page = usePage();
const user = computed(() => page.props.auth?.user || null);

const activeTab = ref('orders');
const authMode = ref('login');

const loginForm = useForm({ email: '', password: '', remember: true });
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
                    <span class="eyebrow">Member Ledger</span>
                    <h1 class="page-hero__title">Your <em>Account</em> &amp; Orders</h1>
                </div>
                <div v-if="user" style="display: flex; flex-wrap: wrap; gap: 0.85rem;">
                    <a v-if="user.is_admin" href="/admin" class="btn btn--primary">Open Admin Portal</a>
                    <button type="button" class="btn btn--outline" @click="submitLogout">Sign Out</button>
                </div>
            </div>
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
                                <label class="form-label" for="login-password">Password *</label>
                                <input id="login-password" v-model="loginForm.password" class="form-input" type="password" autocomplete="current-password" required />
                            </div>
                            <div class="form-field form-field--full">
                                <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="loginForm.processing">Sign In</button>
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
                            <p style="color: var(--color-charcoal-secondary);">Sign in or create an account to save Pakistan delivery addresses and access your full order archive from any device.</p>
                        </div>
                        <div v-for="o in orders" :key="o.order_number" class="order-card">
                            <div class="order-card__head">
                                <div style="display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.25rem 0.85rem;">
                                    <strong style="font-family: var(--font-serif); font-size: 1.35rem;">{{ o.order_number }}</strong>
                                    <span style="font-size: 0.8rem; color: var(--color-walnut);">{{ o.placed_at }}</span>
                                </div>
                                <span style="font-size: 0.72rem; letter-spacing: 0.13em; text-transform: uppercase; color: var(--color-orchard-green);">{{ o.status_label }}</span>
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

            <!-- Authenticated Member Dashboard -->
            <div v-else>
                <div class="account-tabs" role="tablist">
                    <button type="button" class="account-tab" :class="{ 'is-active': activeTab === 'orders' }" @click="activeTab = 'orders'">Order History ({{ orders.length }})</button>
                    <button type="button" class="account-tab" :class="{ 'is-active': activeTab === 'profile' }" @click="activeTab = 'profile'">Profile Details</button>
                    <button type="button" class="account-tab" :class="{ 'is-active': activeTab === 'addresses' }" @click="activeTab = 'addresses'">Saved Addresses ({{ addresses.length }})</button>
                </div>

                <div v-if="activeTab === 'orders'">
                    <div v-if="!orders.length" class="order-card" style="text-align: center; padding: 3rem 1.5rem;">
                        <h3 style="font-family: var(--font-serif); font-size: 1.55rem;">No harvest orders yet.</h3>
                        <p style="color: var(--color-charcoal-secondary); margin: 0.65rem 0 1.5rem;">Orders placed through Checkout appear here with courier tracking and archival receipts.</p>
                        <Link href="/shop" class="btn btn--primary">Browse Current Harvests</Link>
                    </div>
                    <div v-for="o in orders" :key="o.order_number" class="order-card">
                        <div class="order-card__head">
                            <div style="display: flex; flex-wrap: wrap; align-items: baseline; gap: 0.25rem 0.85rem;">
                                <strong style="font-family: var(--font-serif); font-size: 1.35rem;">{{ o.order_number }}</strong>
                                <span style="font-size: 0.8rem; color: var(--color-walnut);">{{ o.placed_at }}</span>
                            </div>
                            <span style="font-size: 0.72rem; letter-spacing: 0.13em; text-transform: uppercase; color: var(--color-orchard-green);">{{ o.status_label }}</span>
                        </div>
                        <p style="margin: 1rem 0; font-size: 0.9rem; color: var(--color-charcoal-secondary);">{{ o.items_summary }}</p>
                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                            <span class="tabular-nums" style="font-weight: 500;">Total: {{ formatPKR(o.total_pkr) }} · {{ o.payment_status_label }}</span>
                            <Link :href="`/orders/${o.order_number}/confirmation`" class="btn--ghost-link">View Archival Receipt →</Link>
                        </div>
                    </div>
                </div>

                <div v-if="activeTab === 'profile'" style="max-width: 620px;">
                    <form class="form-grid" @submit.prevent="submitProfile">
                        <div class="form-field form-field--full">
                            <label class="form-label" for="prof-name">Full Name</label>
                            <input id="prof-name" v-model="profileForm.name" class="form-input" type="text" required />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="prof-email">Email Address</label>
                            <input id="prof-email" :value="user.email" class="form-input" type="email" disabled />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="prof-phone">Mobile / WhatsApp Number</label>
                            <input id="prof-phone" v-model="profileForm.phone" class="form-input" type="tel" inputmode="tel" autocomplete="tel" />
                        </div>
                        <div class="form-field form-field--full">
                            <button type="submit" class="btn btn--primary" :disabled="profileForm.processing">Save Profile Details</button>
                        </div>
                    </form>
                </div>

                <div v-if="activeTab === 'addresses'" class="two-col-editorial" style="align-items: start;">
                    <div>
                        <h2 style="font-family: var(--font-serif); font-size: 1.65rem; margin-bottom: 1.25rem;">Saved Delivery Addresses</h2>
                        <p v-if="!addresses.length" style="color: var(--color-charcoal-secondary);">No saved addresses yet.</p>
                        <div v-for="a in addresses" :key="a.id" class="order-card" style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                            <div>
                                <strong style="font-family: var(--font-serif); font-size: 1.25rem;">{{ a.label }}</strong>
                                <div style="font-size: 0.9rem; color: var(--color-charcoal-secondary); margin-top: 0.35rem; line-height: 1.55;">
                                    {{ a.recipient_name }}<br />{{ a.address_line }}<br />{{ a.city }}, {{ a.province }}<br />{{ a.phone }}
                                </div>
                            </div>
                            <button type="button" class="cart-item__remove" @click="deleteAddress(a.id)">Remove</button>
                        </div>
                    </div>

                    <div style="background: var(--color-cream-soft); border: 1px solid var(--border-hairline); padding: 1.75rem;">
                        <h3 style="font-family: var(--font-serif); font-size: 1.55rem; margin-bottom: 1.25rem;">Add Delivery Address</h3>
                        <form class="form-grid" @submit.prevent="submitAddress">
                            <div class="form-field">
                                <label class="form-label" for="addr-label">Label</label>
                                <input id="addr-label" v-model="addressForm.label" class="form-input" type="text" required />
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
                                <button type="submit" class="btn btn--primary" :disabled="addressForm.processing">Save Address</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
