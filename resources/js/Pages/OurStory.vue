<script setup>
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });
</script>

<template>
    <Head title="Our Story">
        <meta name="description" content="The story behind SKARDU ORCHARDS: partnering directly with Baltistan orchard families to share naturally sun-dried apricots, mountain walnuts, mulberries, and sour cherries." />
    </Head>

    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>Our Story</span></nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>The House of Skardu Orchards</span></span>
                    <h1 class="page-hero__title">Built Around a <em>Valley</em>, Not a Trend</h1>
                </div>
                <p class="page-hero__lead">
                    For generations, Baltistan’s finest harvests remained known mostly to mountain families and travellers fortunate enough to reach Skardu. We founded SKARDU ORCHARDS to honour that heritage and carry it cleanly to tables across Pakistan and the world.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div class="story-grid">
                <figure>
                    <div class="story-portrait__frame">
                        <img src="/assets/images/story-orchard-farmer.jpg" alt="Balti orchard keeper examining fresh apricots beneath orchard branches in Skardu" class="story-portrait__img" />
                    </div>
                    <figcaption class="story-portrait__caption">Orchard stewardship passed down across generations in Skardu Valley.</figcaption>
                </figure>

                <div>
                    <span class="eyebrow">Why We Began</span>
                    <blockquote class="story-content__quote">
                        “When you taste a truly sun-cured Halman apricot straight from a Baltistan terrace, you realize how much industrial processing has asked us to forget.”
                    </blockquote>
                    <div class="editorial-prose">
                        <p>Walk through a Skardu orchard in late July and the contrast with commercial agriculture is immediate. There are no vast monoculture tracts or mechanical harvesters. Instead, gnarled apricot, walnut, mulberry, and cherry trees stand behind low hand-built granite walls, fed by icy channels cut decades ago from mountain snowmelt.</p>
                        <p>Yet when Baltistan fruit entered conventional wholesale markets, its identity disappeared. Exceptional single-valley harvests were mixed indiscriminately with lower-grade lots, chemically bleached with sulfur to achieve an artificial bright orange sheen, and packed without telling customers where the fruit came from or who grew it.</p>
                        <p>SKARDU ORCHARDS was created to reverse that path. We work directly with trusted grower families across Skardu, Shigar, Kachura, Satpara, and Khaplu—paying fairly for selective hand-picking, respecting slow natural sun drying, and presenting every lot with international discipline and quiet honesty.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="editorial-band editorial-band--cream">
        <div class="container">
            <span class="eyebrow">Our Guiding Principles</span>
            <h2 class="display-heading" style="margin-top: 0.75rem;">Four Commitments That Define Every Harvest</h2>

            <div class="standards-grid" style="grid-template-columns: repeat(2, minmax(0, 1fr));">
                <div class="standard-block">
                    <h3 class="standard-block__title">01. Origin First, Always</h3>
                    <p class="standard-block__body">Every SKARDU ORCHARDS pouch names the Baltistan valley, altitude band, and seasonal window behind the fruit inside. Provenance is not decoration—it is accountability.</p>
                </div>
                <div class="standard-block">
                    <h3 class="standard-block__title">02. Restraint Over Intervention</h3>
                    <p class="standard-block__body">We never bleach apricots with sulfur dioxide, steep cherries in refined sugar syrup, or polish fruit with vegetable oil. Natural alpine air does the work cleanly.</p>
                </div>
                <div class="standard-block">
                    <h3 class="standard-block__title">03. Standing with Orchard Families</h3>
                    <p class="standard-block__body">Direct seasonal purchasing rewards careful pruning, ripe hand-harvesting, and clean drying mats—returning greater value directly to Baltistan’s agricultural communities.</p>
                </div>
                <div class="standard-block">
                    <h3 class="standard-block__title">04. International Standards from Pakistan</h3>
                    <p class="standard-block__body">From protective moisture-barrier packing to archival linen gifting, we hold Pakistani agricultural craft to the same aesthetic and quality rigour as the world’s finest food houses.</p>
                </div>
            </div>

            <div style="margin-top: 3.5rem; padding-top: 2rem; border-top: 1px solid var(--border-medium); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1.5rem;">
                <div class="story-emblem-stamp">
                    <img src="/assets/brand/logo-emblem.png" alt="SKARDU ORCHARDS tree emblem" class="story-emblem-stamp__img" width="52" height="52" />
                    <div>
                        <div class="story-emblem-stamp__label">SKARDU ORCHARDS</div>
                        <div class="story-emblem-stamp__sub">From the High Valleys of Baltistan</div>
                    </div>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 1rem;">
                    <Link href="/our-origin" class="btn btn--outline">Explore Our Origin</Link>
                    <Link href="/shop" class="btn btn--primary">Shop Current Harvests</Link>
                </div>
            </div>
        </div>
    </section>
</template>
