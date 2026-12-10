<script setup>
import { ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import { formatPKR } from '../composables/useCurrency';
import { buildWhatsAppUrl } from '../composables/useWhatsApp';

defineOptions({ layout: MainLayout });

const props = defineProps({
    trackedOrder: { type: Object, default: null },
    lookup: { type: Object, default: () => ({ order_number: '', contact: '' }) },
    errorMessage: { type: String, default: null },
});

const page = usePage();
const site = page.props.site || {};

const form = useForm({
    order_number: props.lookup?.order_number || '',
    contact: props.lookup?.contact || '',
});

const copiedTracking = ref(false);

const stages = [
    { step: 1, label: 'Order Received', desc: 'Awaiting confirmation' },
    { step: 2, label: 'Confirmed', desc: 'Approved for packing' },
    { step: 3, label: 'Packing in Skardu', desc: 'Sealed fresh to order' },
    { step: 4, label: 'Dispatched', desc: 'With courier partner' },
    { step: 5, label: 'Delivered', desc: 'Arrived safely' },
];

function submitLookup() {
    form.post('/track-order', {
        preserveScroll: true,
    });
}

function copyTracking(num) {
    if (!num || !navigator.clipboard) return;
    navigator.clipboard.writeText(num);
    copiedTracking.value = true;
    window.setTimeout(() => { copiedTracking.value = false; }, 2200);
}

function whatsappHelpUrl() {
    const number = site.whatsapp || site.whatsappNumber || site.phone;
    const refText = props.trackedOrder?.order_number
        ? `Assalam-o-Alaikum, I have a question regarding order ${props.trackedOrder.order_number}.`
        : 'Assalam-o-Alaikum, I would like assistance tracking my Skardu Orchards order.';
    return buildWhatsAppUrl(number, refText) || '/contact';
}
</script>

<template>
    <Head title="Track Your Order">
        <meta head-key="description" name="description" content="Track your SKARDU ORCHARDS dried fruit or linen gift box order across Pakistan using your order number and email or phone." />
    </Head>

    <section class="page-hero page-hero--burgundy">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span><span>Track Order</span>
            </nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow eyebrow--on-dark">Dispatch Ledger</span>
                    <h1 class="page-hero__title">Track Your <em>Harvest</em> Order</h1>
                </div>
                <p class="page-hero__lead">
                    Enter your SKARDU ORCHARDS order reference and the email or phone number used at checkout for live packing, courier, and delivery updates — no account sign-in required.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container" style="max-width: 960px;">
            <!-- Lookup Form Card -->
            <div class="track-card">
                <form class="track-form" @submit.prevent="submitLookup">
                    <div class="form-field">
                        <label class="form-label" for="track-order-number">Order Reference *</label>
                        <input
                            id="track-order-number"
                            v-model="form.order_number"
                            type="text"
                            class="form-input"
                            placeholder="e.g., SO-2026-4821"
                            autocomplete="off"
                            required
                        />
                        <p v-if="form.errors.order_number" class="field-error">{{ form.errors.order_number }}</p>
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="track-contact">Email Address or Phone Number *</label>
                        <input
                            id="track-contact"
                            v-model="form.contact"
                            type="text"
                            class="form-input"
                            placeholder="e.g., name@email.com or 0300 1234567"
                            required
                        />
                        <p v-if="form.errors.contact" class="field-error">{{ form.errors.contact }}</p>
                    </div>
                    <div class="track-form__action">
                        <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="form.processing">
                            {{ form.processing ? 'Checking Ledger...' : 'Track Order' }}
                        </button>
                    </div>
                </form>

                <div v-if="errorMessage" class="track-alert" role="alert">
                    {{ errorMessage }}
                </div>
            </div>

            <!-- Order Tracking Results -->
            <div v-if="trackedOrder" class="track-result">
                <div class="track-result__header">
                    <div>
                        <span class="eyebrow">Order Reference</span>
                        <h2 class="track-result__number tabular-nums">{{ trackedOrder.order_number }}</h2>
                        <p class="track-result__meta">
                            Placed {{ trackedOrder.placed_at }} · Destination: {{ trackedOrder.shipping_city }}, {{ trackedOrder.shipping_province }}
                        </p>
                    </div>
                    <div class="track-badges">
                        <span class="track-badge" :class="trackedOrder.is_cancelled ? 'track-badge--danger' : 'track-badge--primary'">
                            {{ trackedOrder.order_status_label }}
                        </span>
                        <span class="track-badge track-badge--neutral">
                            Payment: {{ trackedOrder.payment_status_label }}
                        </span>
                    </div>
                </div>

                <!-- 5-Stage Visual Stepper -->
                <div v-if="!trackedOrder.is_cancelled" class="track-stepper" aria-label="Order fulfillment progress">
                    <div
                        v-for="stage in stages"
                        :key="stage.step"
                        class="track-step"
                        :class="{
                            'is-done': trackedOrder.stage_index > stage.step,
                            'is-current': trackedOrder.stage_index === stage.step,
                        }"
                    >
                        <div class="track-step__dot">
                            <span v-if="trackedOrder.stage_index > stage.step">✓</span>
                            <span v-else>{{ stage.step }}</span>
                        </div>
                        <div class="track-step__body">
                            <div class="track-step__label">{{ stage.label }}</div>
                            <div class="track-step__desc">{{ stage.desc }}</div>
                        </div>
                    </div>
                </div>
                <div v-else class="track-alert" style="margin-top: 1.5rem;">
                    This order has been cancelled and is no longer scheduled for dispatch.
                </div>

                <!-- Courier Tracking Box -->
                <div v-if="trackedOrder.courier_name || trackedOrder.tracking_number" class="track-courier-box">
                    <div>
                        <span class="eyebrow">Courier Dispatch Details</span>
                        <div class="track-courier-box__value">
                            {{ trackedOrder.courier_name || 'Courier Partner' }}
                            <span v-if="trackedOrder.tracking_number" class="tabular-nums">· Tracking #{{ trackedOrder.tracking_number }}</span>
                        </div>
                        <p v-if="trackedOrder.dispatched_at" class="track-courier-box__meta">
                            Dispatched on {{ trackedOrder.dispatched_at }}
                            <template v-if="trackedOrder.delivered_at"> · Delivered on {{ trackedOrder.delivered_at }}</template>
                        </p>
                    </div>
                    <button
                        v-if="trackedOrder.tracking_number"
                        type="button"
                        class="btn btn--outline"
                        @click="copyTracking(trackedOrder.tracking_number)"
                    >
                        {{ copiedTracking ? '✓ Copied Tracking #' : 'Copy Tracking #' }}
                    </button>
                </div>

                <!-- Items & Totals + Timeline Grid -->
                <div class="track-detail-grid">
                    <div class="track-panel">
                        <h3 class="track-panel__heading">Harvest Lots in This Parcel</h3>
                        <div class="track-items">
                            <div v-for="(item, idx) in trackedOrder.items" :key="idx" class="track-item">
                                <div>
                                    <div class="track-item__name">{{ item.product_name }}</div>
                                    <div class="track-item__meta">{{ item.weight_label }} × {{ item.quantity }}</div>
                                    <div v-if="item.custom_details" class="track-item__custom">
                                        Box Selection: {{ item.custom_details }}
                                    </div>
                                </div>
                                <span class="tabular-nums" style="font-weight: 500;">{{ formatPKR(item.line_total_pkr) }}</span>
                            </div>
                        </div>
                        <div class="track-totals">
                            <div class="track-totals__row">
                                <span>Subtotal</span>
                                <span class="tabular-nums">{{ formatPKR(trackedOrder.subtotal_pkr) }}</span>
                            </div>
                            <div v-if="trackedOrder.discount_pkr > 0" class="track-totals__row" style="color: #2f5b3a;">
                                <span>Promo{{ trackedOrder.coupon_code ? ` (${trackedOrder.coupon_code})` : '' }}</span>
                                <span class="tabular-nums">− {{ formatPKR(trackedOrder.discount_pkr) }}</span>
                            </div>
                            <div class="track-totals__row">
                                <span>Courier Delivery</span>
                                <span class="tabular-nums">{{ trackedOrder.shipping_pkr === 0 ? 'Complimentary' : formatPKR(trackedOrder.shipping_pkr) }}</span>
                            </div>
                            <div class="track-totals__row track-totals__row--grand">
                                <span>Total</span>
                                <span class="tabular-nums">{{ formatPKR(trackedOrder.total_pkr) }}</span>
                            </div>
                        </div>
                    </div>

                    <div class="track-panel">
                        <h3 class="track-panel__heading">Fulfillment Timeline</h3>
                        <ul v-if="trackedOrder.status_logs?.length" class="track-timeline">
                            <li v-for="(log, idx) in trackedOrder.status_logs" :key="idx" class="track-timeline__item">
                                <div class="track-timeline__at">{{ log.at }}</div>
                                <div class="track-timeline__note">{{ log.note }}</div>
                            </li>
                        </ul>
                        <p v-else style="font-size: 0.9rem; color: var(--color-walnut);">Your order is logged and awaiting next status update.</p>
                    </div>
                </div>
            </div>

            <!-- Concierge Note -->
            <div style="margin-top: 2.5rem; text-align: center; color: var(--color-walnut); font-size: 0.92rem;">
                Have an account? <Link href="/account" style="color: var(--color-burgundy); text-decoration: underline;">Sign in to view all past orders</Link>
                or <a :href="whatsappHelpUrl()" target="_blank" rel="noopener" style="color: var(--color-burgundy); text-decoration: underline;">message our concierge</a> for live dispatch assistance.
            </div>
        </div>
    </section>
</template>
