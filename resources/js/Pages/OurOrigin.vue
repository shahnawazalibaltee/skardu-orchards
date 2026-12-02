<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });
</script>

<template>
    <Head title="Our Origin — Skardu & Baltistan">
        <meta head-key="description" name="description" content="Discover the terroir of Skardu and Gilgit-Baltistan: 2,228m Karakoram valleys, glacial snowmelt irrigation, heirloom orchard varieties, and our June–October harvest calendar." />
    </Head>

    <section class="page-hero page-hero--cream">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>Our Origin</span></nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>35°17′N 75°38′E · Gilgit-Baltistan, Pakistan</span></span>
                    <h1 class="page-hero__title">The High Valleys of <em>Baltistan</em></h1>
                </div>
                <p class="page-hero__lead">
                    Between the Karakoram and the western Himalaya lies a high-altitude desert transformed into green terraced oasis orchards by pure glacial water. This geography shapes every note you taste.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <figure class="origin-panorama">
                <img src="/assets/images/origin-skardu-valley.jpg" alt="Dry-stone apricot orchard terraces and glacial irrigation stream in Skardu Valley" class="origin-panorama__img" />
            </figure>

            <dl class="origin-facts">
                <div class="origin-fact"><dt class="origin-fact__label">Orchard Elevation Band</dt><dd class="origin-fact__value tabular-nums">2,180–2,700m</dd></div>
                <div class="origin-fact"><dt class="origin-fact__label">Annual Rainfall</dt><dd class="origin-fact__value tabular-nums">&lt; 220mm</dd></div>
                <div class="origin-fact"><dt class="origin-fact__label">Water Source</dt><dd class="origin-fact__value">Glacial Melt</dd></div>
                <div class="origin-fact"><dt class="origin-fact__label">Partner Valleys</dt><dd class="origin-fact__value tabular-nums">5 Sub-Valleys</dd></div>
            </dl>
        </div>
    </section>

    <section class="editorial-band editorial-band--soft">
        <div class="container">
            <div class="two-col-editorial">
                <div>
                    <span class="eyebrow">Why Elevation Changes Everything</span>
                    <h2 class="display-heading" style="margin-top: 0.85rem;">Cold Nights, Clear Sun, <em>Glacial</em> Minerals</h2>
                </div>
                <div class="editorial-prose">
                    <p>Skardu sits in the rain shadow of the great Himalayan and Karakoram peaks. While summer days are bright with crisp, unfiltered high-altitude sunlight, mountain nights cool sharply—slowing fruit ripening so trees concentrate natural sugars and aromatic compounds rather than swelling with excess water.</p>
                    <p>Just as vital is the arid summer air. Because relative humidity remains remarkably low from June through September, freshly harvested apricots, mulberries, and cherries dry naturally outdoors without spoiling—rendering chemical preservatives entirely unnecessary.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <span class="eyebrow">Valley Provenance &amp; Seasonal Calendar</span>
            <h2 class="display-heading" style="margin-top: 0.75rem;">Where Each Harvest Grows</h2>

            <div class="editorial-table-wrap">
                <table class="editorial-table">
                    <thead>
                        <tr><th>Valley / Terrace</th><th>Elevation</th><th>Signature Harvest</th><th>Harvest Window</th><th>Terroir Character</th></tr>
                    </thead>
                    <tbody>
                        <tr><td><strong>Kachura Valley</strong></td><td class="tabular-nums">2,240m</td><td>White Mulberries (<em>Shahtoot</em>)</td><td>June – Early July</td><td>Sheltered lakeside slopes along clear meltwater courses yielding crisp, honey-sweet berries.</td></tr>
                        <tr><td><strong>Satpara High Terraces</strong></td><td class="tabular-nums">2,550m – 2,650m</td><td>Sour &amp; Sweet Mountain Cherries</td><td>Late June</td><td>Cool alpine altitude fostering bright, wine-dark acidity and compact berry density.</td></tr>
                        <tr><td><strong>Shigar &amp; Central Skardu</strong></td><td class="tabular-nums">2,280m – 2,420m</td><td>Halman &amp; Marghulam Apricots</td><td>July – August</td><td>Broad sun-exposed river terraces producing Baltistan’s most aromatic heirloom apricots.</td></tr>
                        <tr><td><strong>Khaplu &amp; Upper Terraces</strong></td><td class="tabular-nums">2,400m – 2,700m</td><td>Paper-Shell Mountain Walnuts</td><td>September – October</td><td>Long cool autumn maturation giving light-amber kernels with clean, creamy richness.</td></tr>
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 3rem; display: flex; flex-wrap: wrap; gap: 1rem;">
                <Link href="/our-process" class="btn btn--outline">Next: How We Prepare Each Lot →</Link>
                <Link href="/shop" class="btn btn--primary">Explore the Harvests</Link>
            </div>
        </div>
    </section>
</template>
