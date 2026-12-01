<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import { formatPKR } from '../composables/useCurrency';

defineOptions({ layout: MainLayout });

defineProps({
    shippingZones: { type: Array, default: () => [] },
});
</script>

<template>
    <Head title="Shipping & Returns" />

    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>Shipping &amp; Returns</span></nav>
            <span class="eyebrow">Fulfillment &amp; Freshness Care</span>
            <h1 class="page-hero__title">Shipping &amp; <em>Returns</em></h1>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div class="legal-document">
                <h2 style="margin-top: 0;">Pakistan Delivery Zones &amp; Timelines</h2>
                <p>All retail orders are inspected, sealed in protective barrier pouches, cushioned inside rigid corrugated dispatch cartons, and shipped across Pakistan via established domestic courier partners.</p>

                <div class="editorial-table-wrap" style="margin-bottom: 2rem;">
                    <table class="editorial-table">
                        <thead><tr><th>Delivery Region</th><th>Estimated Transit</th><th>Rate</th><th>Free Shipping Over</th></tr></thead>
                        <tbody>
                            <tr v-for="z in shippingZones" :key="z.code">
                                <td><strong>{{ z.name }}</strong></td>
                                <td>{{ z.estimated_days }}</td>
                                <td class="tabular-nums">{{ formatPKR(z.rate_pkr) }}</td>
                                <td class="tabular-nums">{{ formatPKR(z.free_shipping_threshold_pkr) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <h2>Order Verification &amp; Dispatch</h2>
                <p>Cash on Delivery (COD) orders may receive a brief verification message or call prior to handover to the courier. Bank Transfer / IBFT orders dispatch promptly upon confirmation of your transfer reference.</p>

                <h2>Freshness Guarantee &amp; Replacements</h2>
                <p>Because dried fruits and nuts are perishable agricultural goods, opened pouches cannot be resold. However, we stand firmly behind every lot we pack:</p>
                <ul>
                    <li>If your parcel arrives damaged in transit, sealed improperly, or containing an incorrect item, contact us within <strong>48 hours of delivery</strong> with your Order Number and a clear photograph.</li>
                    <li>We will arrange a prompt replacement dispatch or full refund via bank transfer at zero additional cost.</li>
                    <li>Natural seasonal variation in fruit size or golden-russet colour is an authentic hallmark of unsulfured sun-dried fruit.</li>
                </ul>
            </div>
        </div>
    </section>
</template>
