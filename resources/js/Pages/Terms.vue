<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });
</script>

<template>
    <Head title="Terms & Conditions" />

    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>Terms &amp; Conditions</span></nav>
            <span class="eyebrow">Last Updated · November 2026</span>
            <h1 class="page-hero__title">Terms &amp; <em>Conditions</em></h1>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div class="legal-document">
                <p>Welcome to SKARDU ORCHARDS. By accessing our website or placing an order, you agree to the clear commercial terms set forth below.</p>
                <h2>1. Nature of Seasonal Agricultural Goods</h2>
                <p>Our dried fruits and mountain nuts are pure, minimally processed agricultural harvests grown in Gilgit-Baltistan without chemical bleaching or artificial standardization. Modest seasonal differences in colour shade, natural sweetness, or kernel size reflect authentic orchard variation.</p>
                <h2>2. Pricing &amp; Order Confirmation</h2>
                <p>Retail prices are stated in Pakistani Rupees (PKR). Orders placed via Checkout represent an offer to purchase subject to live stock availability and dispatch confirmation.</p>
                <h2>3. Payment Arrangements</h2>
                <p>Orders across Pakistan may be settled via Cash on Delivery (COD) or Direct Bank Transfer / IBFT / Raast. Bank Transfer orders are confirmed for dispatch upon verification of cleared payment quoting your assigned Order Number.</p>
                <h2>4. Allergen Notice</h2>
                <p>All products are graded and sealed in an environment that handles tree nuts (mountain walnuts) and stone-fruit kernels (sweet apricot kernels).</p>
                <h2>5. Brand &amp; Intellectual Property</h2>
                <p>The SKARDU ORCHARDS name, tree emblem, photography, copy, and packaging design remain the exclusive property of SKARDU ORCHARDS.</p>
                <h2>6. Governing Law</h2>
                <p>These terms are governed by the applicable laws of the Islamic Republic of Pakistan.</p>
            </div>
        </div>
    </section>
</template>
