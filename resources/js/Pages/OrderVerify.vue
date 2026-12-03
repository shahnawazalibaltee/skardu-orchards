<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import { formatPKR } from '../composables/useCurrency';

defineOptions({ layout: MainLayout });

const props = defineProps({
    order: { type: Object, required: true },
    confirmUrl: { type: String, required: true },
    cancelUrl: { type: String, required: true },
});

const processing = ref(false);
const showCancelBox = ref(false);
const cancelReason = ref('');

function confirmOrder() {
    if (processing.value) return;
    processing.value = true;
    router.post(props.confirmUrl, {}, {
        preserveScroll: true,
        onFinish: () => { processing.value = false; },
    });
}

function cancelOrder() {
    if (processing.value) return;
    processing.value = true;
    router.post(props.cancelUrl, {
        reason: cancelReason.value || 'Cancelled by customer via verification link',
    }, {
        preserveScroll: true,
        onFinish: () => { processing.value = false; },
    });
}
</script>

<template>
    <Head :title="`Confirm Order ${order.order_number}`" />

    <section class="editorial-band">
        <div class="container">
            <div class="receipt-card">
                <div class="receipt-header">
                    <img src="/assets/brand/logo-emblem.png" alt="SKARDU ORCHARDS Emblem" width="56" height="56" style="margin: 0 auto 1rem;" />
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>Order Verification · {{ order.order_number }}</span></span>
                    <h1 class="display-heading" style="margin-top: 0.75rem;">
                        <template v-if="order.is_pending">Please Confirm Your <em>Harvest</em> Order</template>
                        <template v-else-if="order.is_cancelled">Order <em>Cancelled</em></template>
                        <template v-else>Order <em>Confirmed</em></template>
                    </h1>
                    <p style="color: var(--color-charcoal-secondary); margin-top: 0.65rem; max-width: 52ch; margin-inline: auto;">
                        <template v-if="order.is_pending">
                            Assalam-o-Alaikum {{ order.customer_name }} — review your harvest details below and confirm so our Skardu desk can begin hand-grading and packing your parcel.
                        </template>
                        <template v-else-if="order.is_cancelled">
                            This order has been cancelled and reserved inventory has been restored.
                        </template>
                        <template v-else>
                            Thank you, {{ order.customer_name }}. Your order is currently marked <strong>{{ order.order_status_label }}</strong>.
                        </template>
                    </p>
                </div>

                <!-- Primary 1-Click Customer Confirmation Actions (when Pending) -->
                <div
                    v-if="order.is_pending"
                    style="margin-top: 1.75rem; padding: 1.5rem; background: var(--color-cream-soft); border: 1px solid var(--border-medium); text-align: center;"
                >
                    <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 0.9rem;">
                        <button
                            type="button"
                            class="btn btn--primary"
                            style="min-height: 52px; padding-inline: 2.1rem;"
                            :disabled="processing"
                            @click="confirmOrder"
                        >
                            {{ processing ? 'Confirming...' : '✓ Yes, Confirm My Order for Packing' }}
                        </button>
                        <button
                            type="button"
                            class="btn btn--outline"
                            style="min-height: 52px;"
                            :disabled="processing"
                            @click="showCancelBox = !showCancelBox"
                        >
                            Cancel This Order
                        </button>
                    </div>

                    <div v-if="showCancelBox" style="max-width: 440px; margin: 1.25rem auto 0; text-align: left;">
                        <label class="form-label" for="cancel-reason">Optional Cancellation Note</label>
                        <textarea
                            id="cancel-reason"
                            v-model="cancelReason"
                            class="form-textarea"
                            style="min-height: 72px; margin-top: 0.45rem;"
                            placeholder="e.g., Ordered by mistake or changing pack size..."
                        ></textarea>
                        <button
                            type="button"
                            class="btn btn--outline"
                            style="width: 100%; margin-top: 0.65rem; border-color: var(--color-burgundy); color: var(--color-burgundy);"
                            :disabled="processing"
                            @click="cancelOrder"
                        >
                            Confirm Cancellation
                        </button>
                    </div>
                </div>

                <div
                    v-else-if="!order.is_cancelled"
                    style="margin-top: 1.5rem; padding: 1.15rem 1.35rem; background: var(--color-orchard-green-tint); border-left: 3px solid var(--color-orchard-green); font-size: 0.92rem;"
                >
                    <strong style="color: var(--color-orchard-green); display: block; margin-bottom: 0.2rem;">
                        Status: {{ order.order_status_label }}
                    </strong>
                    <span v-if="order.courier_name && order.tracking_number">
                        Dispatched via <strong>{{ order.courier_name }}</strong> · Tracking #: <strong>{{ order.tracking_number }}</strong>
                    </span>
                    <span v-else>
                        Your order is confirmed in our Skardu dispatch queue and will be packed carefully shortly.
                    </span>
                </div>

                <div class="receipt-meta-grid">
                    <div>
                        <div class="category-spec__label">Order Reference</div>
                        <div style="margin-top: 0.35rem; font-weight: 500;">{{ order.order_number }}</div>
                        <div style="font-size: 0.8rem; color: var(--color-walnut);">{{ order.placed_at }}</div>
                    </div>
                    <div>
                        <div class="category-spec__label">Deliver To</div>
                        <div style="margin-top: 0.35rem; font-size: 0.9rem; line-height: 1.5;">
                            {{ order.shipping_address }}<br />
                            {{ order.shipping_city }}, {{ order.shipping_province }}<br />
                            {{ order.customer_phone }}
                        </div>
                    </div>
                    <div>
                        <div class="category-spec__label">Payment</div>
                        <div style="margin-top: 0.35rem; font-weight: 500;">{{ order.payment_method_name }}</div>
                        <div style="font-size: 0.8rem; color: var(--color-walnut); margin-top: 0.2rem;">{{ order.payment_status_label }}</div>
                    </div>
                </div>

                <div class="editorial-table-wrap">
                    <table class="editorial-table">
                        <thead>
                            <tr><th>Harvest Item</th><th>Qty</th><th style="text-align: right;">Line Total</th></tr>
                        </thead>
                        <tbody>
                            <tr v-for="item in order.items" :key="item.sku">
                                <td>
                                    <strong>{{ item.product_name }}</strong>
                                    <div style="font-size: 0.78rem; color: var(--color-walnut);">{{ item.weight_label }}</div>
                                    <div v-if="item.custom_details" class="cart-item__custom">Box Selection: {{ item.custom_details }}</div>
                                </td>
                                <td class="tabular-nums">{{ item.quantity }}</td>
                                <td class="tabular-nums" style="text-align: right;">{{ formatPKR(item.line_total_pkr) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="max-width: 340px; margin-left: auto; margin-top: 1.25rem;">
                    <div class="summary-line"><span>Subtotal</span><span class="tabular-nums">{{ formatPKR(order.subtotal_pkr) }}</span></div>
                    <div v-if="order.discount_pkr > 0" class="summary-line" style="color: #2f5b3a;">
                        <span>Promo{{ order.coupon_code ? ` (${order.coupon_code})` : '' }}</span>
                        <span class="tabular-nums">− {{ formatPKR(order.discount_pkr) }}</span>
                    </div>
                    <div class="summary-line"><span>Delivery</span><span class="tabular-nums">{{ order.shipping_pkr === 0 ? 'Complimentary' : formatPKR(order.shipping_pkr) }}</span></div>
                    <div class="summary-line summary-line--total"><span>Total</span><strong class="tabular-nums">{{ formatPKR(order.total_pkr) }}</strong></div>
                </div>

                <div class="receipt-actions" style="margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--border-hairline); display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem;">
                    <Link href="/shop" class="btn btn--outline">Continue Browsing</Link>
                    <Link href="/contact" class="btn--ghost-link">Need to change delivery address? Contact us →</Link>
                </div>
            </div>
        </div>
    </section>
</template>
