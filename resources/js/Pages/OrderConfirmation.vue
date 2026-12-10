<script setup>
import { computed, ref } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import { formatPKR } from '../composables/useCurrency';
import { buildWhatsAppUrl } from '../composables/useWhatsApp';

defineOptions({ layout: MainLayout });

const props = defineProps({
    order: { type: Object, required: true },
});

const page = usePage();
const site = computed(() => page.props.site || {});
const copiedBank = ref(false);

const isBankTransfer = computed(() => props.order.payment_method === 'bank_transfer');

const whatsappPaymentSlipUrl = computed(() => {
    const number = site.value.whatsapp || site.value.whatsappNumber || site.value.phone;
    const msg = isBankTransfer.value
        ? `Assalam-o-Alaikum SKARDU ORCHARDS, I have placed Bank Transfer order ${props.order.order_number} for ${formatPKR(props.order.total_pkr)} (${props.order.customer_name}). Sharing my transfer slip below:`
        : `Assalam-o-Alaikum SKARDU ORCHARDS, please confirm my COD order ${props.order.order_number} for ${formatPKR(props.order.total_pkr)} (${props.order.customer_name}, ${props.order.shipping_city}).`;
    return buildWhatsAppUrl(number, msg);
});

function copyBankInstructions() {
    if (!props.order.payment_instructions || !navigator.clipboard) return;
    navigator.clipboard.writeText(props.order.payment_instructions);
    copiedBank.value = true;
    window.setTimeout(() => { copiedBank.value = false; }, 2200);
}

function printReceipt() {
    window.print();
}
</script>

<template>
    <Head :title="`Order ${order.order_number}`" />

    <section class="editorial-band">
        <div class="container">
            <div class="receipt-card">
                <div class="receipt-header">
                    <img src="/assets/brand/logo-emblem.png" alt="SKARDU ORCHARDS Emblem" width="58" height="58" style="margin: 0 auto 1rem;" />
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>Order Received · {{ order.order_number }}</span></span>
                    <h1 class="display-heading" style="margin-top: 0.75rem;">Thank You, {{ order.customer_name }}</h1>
                    <p style="color: var(--color-charcoal-secondary); margin-top: 0.65rem;">
                        Your harvest order has been confirmed in our Skardu dispatch ledger and assigned reference {{ order.order_number }}.
                    </p>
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
                        <div class="category-spec__label">Payment &amp; Status</div>
                        <div style="margin-top: 0.35rem; font-weight: 500;">{{ order.payment_method_name }}</div>
                        <div style="font-size: 0.8rem; color: var(--color-orchard-green); margin-top: 0.2rem;">{{ order.order_status }}</div>
                    </div>
                </div>

                <div
                    v-if="order.is_pending && order.verify_url"
                    style="margin-top: 1.5rem; padding: 1.25rem 1.4rem; background: var(--color-cream-soft); border: 1px solid var(--border-medium); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;"
                >
                    <div style="font-size: 0.9rem; line-height: 1.6; color: var(--color-charcoal-secondary); max-width: 48ch;">
                        <strong style="color: var(--color-burgundy); display: block; margin-bottom: 0.2rem;">Awaiting Confirmation Before Packing</strong>
                        We have sent a confirmation link to your email (and may verify via WhatsApp/phone). Want priority packing right away?
                    </div>
                    <a :href="order.verify_url" class="btn btn--primary">Confirm Order Now →</a>
                </div>

                <div v-if="order.courier_name || order.tracking_number" style="margin-top: 1.25rem; padding: 1.1rem 1.35rem; background: var(--color-orchard-green-tint); border-left: 2px solid var(--color-orchard-green); font-size: 0.9rem;">
                    <strong style="color: var(--color-orchard-green); display: block; margin-bottom: 0.2rem;">Courier Tracking Assigned</strong>
                    Courier: <strong>{{ order.courier_name }}</strong>
                    <span v-if="order.tracking_number"> · Tracking #: <strong>{{ order.tracking_number }}</strong></span>
                    <span v-if="order.dispatched_at"> · Dispatched {{ order.dispatched_at }}</span>
                </div>

                <div style="margin-top: 1.5rem; padding: 1.15rem 1.35rem; background: var(--color-cream-soft); border-left: 2px solid var(--color-burgundy); font-size: 0.88rem; line-height: 1.65; color: var(--color-charcoal-secondary);">
                    <strong style="color: var(--color-burgundy); display: block; margin-bottom: 0.25rem;">Next Step — {{ order.payment_method_name }} ({{ order.payment_status }})</strong>
                    <div>{{ order.payment_instructions }}</div>

                    <div style="margin-top: 0.95rem; display: flex; flex-wrap: wrap; gap: 0.65rem;">
                        <button
                            v-if="isBankTransfer"
                            type="button"
                            class="btn btn--outline"
                            style="padding: 0.55rem 0.95rem; font-size: 0.68rem;"
                            @click="copyBankInstructions"
                        >
                            {{ copiedBank ? '✓ Bank / IBFT Details Copied' : 'Copy Bank / IBFT Details' }}
                        </button>
                        <a
                            v-if="whatsappPaymentSlipUrl"
                            :href="whatsappPaymentSlipUrl"
                            target="_blank"
                            rel="noopener"
                            class="btn btn--primary"
                            style="padding: 0.55rem 1rem; font-size: 0.68rem;"
                        >
                            {{ isBankTransfer ? 'Send Transfer Slip on WhatsApp →' : 'Confirm Order on WhatsApp →' }}
                        </a>
                    </div>
                </div>

                <div v-if="order.status_logs && order.status_logs.length" style="margin-top: 1.5rem; padding-top: 1.25rem; border-top: 1px solid var(--border-hairline);">
                    <div class="category-spec__label" style="margin-bottom: 0.65rem;">Order Status Timeline</div>
                    <ul style="display: grid; gap: 0.45rem; font-size: 0.86rem; color: var(--color-charcoal-secondary);">
                        <li v-for="(log, idx) in order.status_logs" :key="idx" style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 0.25rem 1rem;">
                            <span>— {{ log.note }}</span>
                            <span style="color: var(--color-walnut); white-space: nowrap;">{{ log.at }}</span>
                        </li>
                    </ul>
                </div>

                <div v-if="order.gift_note" style="margin-top: 1rem; font-size: 0.88rem; color: var(--color-walnut);">
                    <strong>Included Gift Note:</strong> “{{ order.gift_note }}”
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
                                    <div style="font-size: 0.78rem; color: var(--color-walnut);">{{ item.weight_label }} · {{ item.origin_snapshot }}</div>
                                    <div v-if="item.custom_details" class="cart-item__custom">Box Selection: {{ item.custom_details }}</div>
                                </td>
                                <td class="tabular-nums">{{ item.quantity }}</td>
                                <td class="tabular-nums" style="text-align: right;">{{ formatPKR(item.line_total_pkr) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div style="max-width: 340px; margin-left: auto; margin-top: 1.5rem;">
                    <div class="summary-line"><span>Subtotal</span><span class="tabular-nums">{{ formatPKR(order.subtotal_pkr) }}</span></div>
                    <div v-if="order.discount_pkr > 0" class="summary-line" style="color: #2f5b3a;">
                        <span>Promo{{ order.coupon_code ? ` (${order.coupon_code})` : '' }}</span>
                        <span class="tabular-nums">− {{ formatPKR(order.discount_pkr) }}</span>
                    </div>
                    <div class="summary-line"><span>Delivery</span><span class="tabular-nums">{{ order.shipping_pkr === 0 ? 'Complimentary' : formatPKR(order.shipping_pkr) }}</span></div>
                    <div class="summary-line summary-line--total"><span>Total</span><strong class="tabular-nums">{{ formatPKR(order.total_pkr) }}</strong></div>
                </div>

                <div class="receipt-actions" style="margin-top: 2.5rem; padding-top: 1.75rem; border-top: 1px solid var(--border-hairline); display: flex; flex-wrap: wrap; justify-content: space-between; gap: 1rem;">
                    <div style="display: flex; flex-wrap: wrap; gap: 0.75rem;">
                        <button type="button" class="btn btn--outline" @click="printReceipt">Print Receipt</button>
                        <Link :href="`/track-order?order=${encodeURIComponent(order.order_number)}`" class="btn btn--outline">Track Order</Link>
                    </div>
                    <div style="display: flex; flex-wrap: wrap; gap: 0.85rem;">
                        <Link href="/account" class="btn btn--outline">View in Account</Link>
                        <Link href="/shop" class="btn btn--primary">Continue Shopping</Link>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
