<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });
</script>

<template>
    <Head title="Quality & Sourcing" />

    <section class="page-hero page-hero--cream">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>Quality &amp; Sourcing</span></nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>Radical Provenance Charter</span></span>
                    <h1 class="page-hero__title">Honest Sourcing, <em>Stated</em> Without Hype</h1>
                </div>
                <p class="page-hero__lead">
                    Trust in fine food is built through specificity rather than slogans. Here is exactly how we source, inspect, package, and care for every SKARDU ORCHARDS lot.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div class="standards-grid">
                <div class="standard-block">
                    <span class="eyebrow">Standard I</span>
                    <h2 class="standard-block__title" style="margin-top: 0.65rem;">Single-Valley Traceability</h2>
                    <p class="standard-block__body">We purchase directly from partner orchard families in Skardu, Shigar, Kharmang, Kachura, Satpara, and Khaplu rather than buying unlabelled mixed sacks from regional wholesale brokers.</p>
                </div>
                <div class="standard-block">
                    <span class="eyebrow">Standard II</span>
                    <h2 class="standard-block__title" style="margin-top: 0.65rem;">Strict Zero-Additive Rule</h2>
                    <p class="standard-block__body">Zero sulfur dioxide (E220), zero potassium sorbate, zero refined sugar syrups, zero vegetable oil glazes, and zero synthetic flavourings.</p>
                </div>
                <div class="standard-block">
                    <span class="eyebrow">Standard III</span>
                    <h2 class="standard-block__title" style="margin-top: 0.65rem;">Clean Hygiene &amp; Barrier Sealing</h2>
                    <p class="standard-block__body">Every batch undergoes clean visual grading on sanitized stainless sorting tables before being sealed in moisture- and aroma-barrier food-grade packaging.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="editorial-band editorial-band--soft">
        <div class="container">
            <div class="two-col-editorial">
                <div>
                    <span class="eyebrow">Caring for Pure Unpreserved Harvests</span>
                    <h2 class="display-heading" style="margin-top: 0.85rem;">How to Store Your <em>Skardu</em> Pantry</h2>
                    <div class="editorial-prose" style="margin-top: 1.25rem;">
                        <p>Because our dried fruits and mountain walnuts contain zero chemical preservatives, thoughtful home storage preserves their mountain freshness for months.</p>
                        <p>During warm or humid summer months across Lahore, Karachi, or Islamabad, we recommend keeping opened pouches tightly resealed inside your refrigerator—bringing them back to room temperature ten minutes before serving.</p>
                    </div>
                </div>

                <div class="editorial-table-wrap" style="margin-top: 0;">
                    <table class="editorial-table">
                        <thead><tr><th>Harvest</th><th>Optimal Storage</th><th>Best Enjoyed</th></tr></thead>
                        <tbody>
                            <tr><td><strong>Dried Apricots</strong></td><td>Cool dry pantry; refrigerate in warm/humid weather</td><td>Within 9–12 months</td></tr>
                            <tr><td><strong>Cracked Walnuts</strong></td><td>Airtight glass jar in cool pantry or refrigerator</td><td>Within 6–9 months</td></tr>
                            <tr><td><strong>White Mulberries</strong></td><td>Airtight pouch away from direct sunlight</td><td>Within 10–12 months</td></tr>
                            <tr><td><strong>Sour Cherries</strong></td><td>Airtight cool storage; chill after opening</td><td>Within 9–12 months</td></tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>
</template>
