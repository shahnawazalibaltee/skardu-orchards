<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });
</script>

<template>
    <Head title="Our Process — From Orchard to Customer" />

    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>Our Process</span></nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>From Orchard to Customer</span></span>
                    <h1 class="page-hero__title">Patience Is Our Only <em>Preservative</em></h1>
                </div>
                <p class="page-hero__lead">
                    Between a tree in Skardu and a sealed pouch in your pantry stand four quiet, manual stages—designed to protect flavour, tenderness, and nutritional integrity without industrial shortcuts.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band editorial-band--soft">
        <div class="container">
            <div class="process-grid">
                <figure class="process-visual">
                    <div class="process-visual__frame">
                        <img src="/assets/images/process-sun-drying.jpg" alt="Hands sorting halved golden Baltistan apricots on a woven reed drying mat in Skardu" class="process-visual__img" />
                    </div>
                    <figcaption class="process-visual__caption">
                        <span>Woven reed drying mats elevated on warm granite terraces</span>
                        <span>Skardu · 2,350m</span>
                    </figcaption>
                </figure>

                <div>
                    <ol class="journey-list" style="border-top: none;">
                        <li class="journey-step" style="padding-top: 0;">
                            <span class="journey-step__num">01</span>
                            <div>
                                <h2 class="journey-step__title">Selective Hand Harvesting</h2>
                                <div class="journey-step__loc">Multiple Orchard Passes</div>
                                <p class="journey-step__body">Apricots, cherries, and mulberries do not ripen uniformly on a single tree. Partner growers make several careful passes by hand—or gently shake ripe white mulberries onto clean woven cotton cloths—so unripe or bruised fruit never enters a lot.</p>
                            </div>
                        </li>
                        <li class="journey-step">
                            <span class="journey-step__num">02</span>
                            <div>
                                <h2 class="journey-step__title">Clean Glacial Rinse &amp; Hand Pitting</h2>
                                <div class="journey-step__loc">Zero Chemical Baths</div>
                                <p class="journey-step__body">Ripe fruit is washed in cold mountain spring water and pitted manually. For Whole Halman Apricots, the stone is pressed carefully from the stem end to preserve the plump silhouette of the fruit.</p>
                            </div>
                        </li>
                        <li class="journey-step">
                            <span class="journey-step__num">03</span>
                            <div>
                                <h2 class="journey-step__title">High-Altitude Sun Curing</h2>
                                <div class="journey-step__loc">5 to 9 Days in Alpine Breeze</div>
                                <p class="journey-step__body">Arranged in single layers on clean woven mats raised off the ground, the fruit dries slowly under dry mountain sun. Growers turn batches by hand until moisture reaches the ideal tender balance.</p>
                            </div>
                        </li>
                        <li class="journey-step">
                            <span class="journey-step__num">04</span>
                            <div>
                                <h2 class="journey-step__title">Hand-Grading &amp; Protective Packing</h2>
                                <div class="journey-step__loc">Small-Batch Sealed Dispatch</div>
                                <p class="journey-step__body">Every lot is inspected by hand—removing stems or broken pieces. Mountain walnuts are cracked fresh in small lots shortly prior to packing so their light-amber halves arrive sweet and crisp.</p>
                            </div>
                        </li>
                    </ol>
                </div>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <span class="eyebrow">Why Unsulfured Fruit Looks &amp; Tastes Different</span>
            <h2 class="display-heading" style="margin-top: 0.75rem;">Natural Mountain Curing vs. Conventional Processing</h2>

            <div class="editorial-table-wrap">
                <table class="editorial-table">
                    <thead>
                        <tr><th>Characteristic</th><th>SKARDU ORCHARDS Natural Harvest</th><th>Conventional Commercial Dried Fruit</th></tr>
                    </thead>
                    <tbody>
                        <tr><td><strong>Natural Colour</strong></td><td>Warm golden amber, honey, and russet—varying organically with sunlight exposure.</td><td>Uniform neon orange achieved through sulfur dioxide gas fumigation.</td></tr>
                        <tr><td><strong>Surface Texture</strong></td><td>Naturally matte, softly wrinkled skin with clean dry handling.</td><td>Often artificially glossy from sunflower oil coating or sugar syrup glazing.</td></tr>
                        <tr><td><strong>Flavour Profile</strong></td><td>Deep caramelised orchard honey with a clean, lingering finish.</td><td>Sharp sulfurous aftertaste or cloying added sweetness masking under-ripe fruit.</td></tr>
                        <tr><td><strong>Walnut Shelling</strong></td><td>Thin-shelled mountain walnuts hand-cracked in small lots ahead of dispatch.</td><td>High-speed mechanical shelling months ahead of sale, oxidizing delicate oils.</td></tr>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 3rem; display: flex; flex-wrap: wrap; gap: 1rem;">
                <Link href="/quality-sourcing" class="btn btn--outline">Read Our Quality &amp; Sourcing Charter →</Link>
                <Link href="/shop" class="btn btn--primary">Taste the Harvest</Link>
            </div>
        </div>
    </section>
</template>
