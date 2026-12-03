<script setup>
import { computed } from 'vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });

const page = usePage();
const site = computed(() => page.props.site || {});
</script>

<template>
    <Head title="Privacy Policy" />

    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>Privacy Policy</span></nav>
            <span class="eyebrow">Last Updated · November 2026</span>
            <h1 class="page-hero__title">Privacy <em>Policy</em></h1>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div class="legal-document">
                <p>SKARDU ORCHARDS respects the privacy of every customer, visitor, and trade partner. This policy explains plainly what information we collect, why we collect it, and how we protect it.</p>
                <h2>1. Information We Collect</h2>
                <ul>
                    <li><strong>Order &amp; Fulfillment Details:</strong> Recipient name, phone/WhatsApp number, email address, delivery address, and optional gift note supplied during Checkout.</li>
                    <li><strong>Account &amp; Correspondence:</strong> Profile details, saved addresses, and inquiries submitted via Contact, Corporate Gifting, or Wholesale forms.</li>
                    <li><strong>Newsletter Preferences:</strong> Email addresses explicitly submitted to receive seasonal harvest dispatches.</li>
                </ul>
                <h2>2. How We Use Your Information</h2>
                <p>We use your information strictly to verify and dispatch orders across Pakistan, provide courier updates, answer customer care inquiries, and send harvest notes if subscribed. We never sell or rent customer data.</p>
                <h2>3. Courier &amp; Service Sharing</h2>
                <p>Recipient name, phone number, and street address are shared solely with the domestic courier partner assigned to deliver your parcel.</p>
                <h2>4. Your Rights &amp; Contact</h2>
                <p>You may unsubscribe or request correction or deletion of your data at any time by writing to <a :href="`mailto:${site.contactEmail || 'hello@skarduorchards.com'}`" style="color: var(--color-burgundy); text-decoration: underline;">{{ site.contactEmail || 'hello@skarduorchards.com' }}</a>.</p>
            </div>
        </div>
    </section>
</template>
