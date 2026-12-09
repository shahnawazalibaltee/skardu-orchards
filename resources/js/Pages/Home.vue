<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import ProductCard from '../Components/ProductCard.vue';
import { formatPKR } from '../composables/useCurrency';
import { useScrollReveal } from '../composables/useScrollReveal';

defineOptions({ layout: MainLayout });
useScrollReveal();

const props = defineProps({
    categories: { type: Array, default: () => [] },
    featuredProducts: { type: Array, default: () => [] },
    allProducts: { type: Array, default: () => [] },
    totalProductsCount: { type: Number, default: 0 },
    giftBox: { type: Object, default: null },
});

const activeFilter = ref('all');
const displayedProducts = computed(() => {
    if (activeFilter.value === 'all') return props.featuredProducts.slice(0, 8);
    return props.allProducts.filter((p) => p.category_slug === activeFilter.value).slice(0, 8);
});

const giftVariantIndex = ref(0);
const activeGiftVariant = computed(() => props.giftBox?.variants?.[giftVariantIndex.value] || null);
const addingGift = ref(false);
const giftAdded = ref(false);

function addGiftBox() {
    if (!activeGiftVariant.value || addingGift.value) return;
    addingGift.value = true;
    router.post(
        '/cart/items',
        { variant_id: activeGiftVariant.value.id, quantity: 1 },
        {
            preserveScroll: true,
            onSuccess: () => {
                giftAdded.value = true;
                window.setTimeout(() => { giftAdded.value = false; }, 1800);
            },
            onFinish: () => {
                addingGift.value = false;
            },
        }
    );
}
</script>

<template>
    <Head title="">
        <meta
            head-key="description"
            name="description"
            content="SKARDU ORCHARDS brings naturally sun-dried apricots, hand-cracked mountain walnuts, dried white mulberries, sour cherries, and curated gift boxes directly from the high valleys of Skardu, Gilgit-Baltistan, Pakistan."
        />
    </Head>

    <!-- SECTION 1: ASYMMETRIC ARCHITECTURAL HERO -->
    <section class="hero" id="top" aria-label="Introduction to Skardu Orchards">
        <div class="hero__grid">
            <div class="hero__content">
                <div class="hero__body">
                    <div class="eyebrow">
                        <span class="eyebrow__dot" aria-hidden="true"></span>
                        <span>35°17′N 75°38′E · Skardu, Gilgit-Baltistan</span>
                    </div>

                    <h1 class="hero__title">Grown in Glacial Valleys. <em>Sun-Dried</em> at Altitude.</h1>
                    <p class="hero__intro">
                        Single-valley dried apricots, paper-shell mountain walnuts, white mulberries, and sour cherries harvested by hand from generational orchards in Skardu—cured solely by crisp Karakoram sun and air.
                    </p>

                    <div class="hero__actions">
                        <Link href="/shop" class="btn btn--primary">Shop Now</Link>
                        <Link href="/our-story" class="btn--ghost-link">
                            <span>Discover Our Story</span>
                            <svg width="15" height="10" viewBox="0 0 15 10" fill="none" aria-hidden="true">
                                <path d="M0 5H13.5M13.5 5L9.5 1M13.5 5L9.5 9" stroke="currentColor" stroke-width="1.2" />
                            </svg>
                        </Link>
                    </div>
                </div>

                <div class="hero__ledger" aria-label="Provenance specifications">
                    <span>2,228m Elevation</span>
                    <span>·</span>
                    <span>Zero Sulfur or Glaze</span>
                    <span>·</span>
                    <span>Direct Family Orchards</span>
                </div>
            </div>

            <figure class="hero__media">
                <img
                    src="/assets/images/hero-orchard-table.jpg"
                    alt="Naturally sun-dried Baltistan apricots and hand-cracked mountain walnuts in a stoneware bowl on raw linen and travertine stone"
                    class="hero__image"
                    width="960"
                    height="1200"
                    fetchpriority="high"
                />
                <figcaption class="hero__caption">Autumn Table · Unsulfured Halman Apricots &amp; Skardu Walnuts</figcaption>
            </figure>
        </div>
    </section>

    <!-- VALLEY PROVENANCE COORDINATE RIBBON -->
    <div class="valley-ribbon" aria-label="Partner Baltistan valleys and elevations">
        <div class="container">
            <ul class="valley-ribbon__list">
                <li class="valley-ribbon__item"><span>Skardu Valley</span><span class="valley-ribbon__alt">2,228m</span></li>
                <li class="valley-ribbon__item"><span>Shigar Terraces</span><span class="valley-ribbon__alt">2,300m</span></li>
                <li class="valley-ribbon__item"><span>Kachura Slopes</span><span class="valley-ribbon__alt">2,480m</span></li>
                <li class="valley-ribbon__item"><span>Kharmang Valley</span><span class="valley-ribbon__alt">2,550m</span></li>
                <li class="valley-ribbon__item"><span>Khaplu Orchards</span><span class="valley-ribbon__alt">2,600m</span></li>
                <li class="valley-ribbon__item"><span>Satpara Uplands</span><span class="valley-ribbon__alt">2,630m</span></li>
            </ul>
        </div>
    </div>

    <!-- SECTION 2: PRODUCT COLLECTION — STAGGERED EDITORIAL SPREAD -->
    <section class="collection-section" id="collections" aria-labelledby="collections-heading">
        <div class="container">
            <div class="section-header reveal">
                <div>
                    <span class="eyebrow">01 / The Harvest Collection</span>
                    <h2 class="display-heading" id="collections-heading" style="margin-top: 0.9rem;">
                        Expressions of <em>Baltistan</em>
                    </h2>
                </div>
                <div class="section-header__copy">
                    <p class="section-header__text">
                        Each harvest follows the mountain calendar—from June white mulberries along glacial streams to late-autumn walnuts cracked fresh to order.
                    </p>
                    <Link href="/shop" class="btn--ghost-link">
                        <span>Explore All Harvests</span>
                        <svg width="15" height="10" viewBox="0 0 15 10" fill="none" aria-hidden="true">
                            <path d="M0 5H13.5M13.5 5L9.5 1M13.5 5L9.5 9" stroke="currentColor" stroke-width="1.2" />
                        </svg>
                    </Link>
                </div>
            </div>

            <div class="collection-spread reveal" v-if="categories.length >= 2">
                <Link :href="`/collections/${categories[0].slug}`" class="category-card category-card--wide">
                    <div class="category-card__media">
                        <img :src="categories[0].image" :alt="categories[0].alt" class="category-card__img" loading="lazy" width="800" height="1066" />
                    </div>
                    <div class="category-card__meta">
                        <h3 class="category-card__name">{{ categories[0].name }}</h3>
                        <span class="category-card__local">{{ categories[0].local_name }}</span>
                    </div>
                    <div class="category-card__details">
                        <p class="category-card__tagline">{{ categories[0].tagline }}</p>
                        <span class="category-card__season">{{ categories[0].harvest_window }}</span>
                    </div>
                </Link>

                <Link :href="`/collections/${categories[1].slug}`" class="category-card collection-spread__offset">
                    <div class="category-card__media">
                        <img :src="categories[1].image" :alt="categories[1].alt" class="category-card__img" loading="lazy" width="800" height="1066" />
                    </div>
                    <div class="category-card__meta">
                        <h3 class="category-card__name">{{ categories[1].name }}</h3>
                        <span class="category-card__local">{{ categories[1].local_name }}</span>
                    </div>
                    <div class="category-card__details">
                        <p class="category-card__tagline">{{ categories[1].tagline }}</p>
                        <span class="category-card__season">{{ categories[1].harvest_window }}</span>
                    </div>
                </Link>
            </div>

            <div class="collection-trio reveal" v-if="categories.length >= 5">
                <Link
                    v-for="cat in categories.slice(2, 5)"
                    :key="cat.id"
                    :href="cat.slug === 'gift-collections' ? '/gifts' : `/collections/${cat.slug}`"
                    class="category-card"
                >
                    <div class="category-card__media">
                        <img :src="cat.image" :alt="cat.alt" class="category-card__img" loading="lazy" width="600" height="800" />
                    </div>
                    <div class="category-card__meta">
                        <h3 class="category-card__name">{{ cat.name }}</h3>
                        <span class="category-card__local">{{ cat.local_name }}</span>
                    </div>
                    <div class="category-card__details">
                        <p class="category-card__tagline">{{ cat.tagline }}</p>
                        <span class="category-card__season">{{ cat.harvest_window }}</span>
                    </div>
                </Link>
            </div>

            <div class="collection-pantry reveal" v-if="categories.length > 5">
                <div class="collection-pantry__head">
                    <span class="eyebrow">Expanded Baltistan Pantry · {{ categories.slice(5).length }} Collections</span>
                    <Link href="/shop" class="collection-pantry__all">Browse Full Ledger →</Link>
                </div>
                <div class="collection-pantry__grid">
                    <Link
                        v-for="cat in categories.slice(5)"
                        :key="cat.id"
                        :href="cat.slug === 'gift-collections' ? '/gifts' : `/collections/${cat.slug}`"
                        class="pantry-tile"
                    >
                        <div class="pantry-tile__thumb">
                            <img :src="cat.image" :alt="cat.alt" loading="lazy" width="160" height="160" />
                        </div>
                        <div class="pantry-tile__body">
                            <div class="pantry-tile__name">{{ cat.name }}</div>
                            <div class="pantry-tile__sub">{{ cat.local_name || cat.harvest_window }}</div>
                            <div v-if="cat.products_count" class="pantry-tile__count tabular-nums">
                                {{ cat.products_count }} {{ cat.products_count === 1 ? 'Harvest Lot' : 'Harvest Lots' }}
                            </div>
                        </div>
                        <span class="pantry-tile__arrow" aria-hidden="true">→</span>
                    </Link>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 3: OUR ORIGIN — PANORAMIC KARAKORAM SPREAD -->
    <section class="origin-section" id="origin" aria-labelledby="origin-heading">
        <div class="container">
            <div class="origin-intro reveal">
                <div>
                    <span class="eyebrow">02 / Our Origin · Skardu &amp; Baltistan</span>
                    <h2 class="display-heading origin-intro__title" id="origin-heading">
                        Where Glacial Water Meets <em>High-Altitude</em> Sun
                    </h2>
                </div>

                <div class="origin-intro__prose">
                    <p>
                        Nestled at 2,228 metres along the upper Indus River and framed by the granite spires of the Karakoram Range, Skardu is a rare desert-alpine sanctuary. Long, freezing winters rest the orchard trees deeply; intense high-altitude summer sunlight and cold mineral snowmelt coax extraordinary natural sweetness into every apricot, walnut, mulberry, and cherry.
                    </p>
                    <p>
                        For centuries, Balti families have tended stone-walled terraces carved into the valley slopes—passing down grafted heirloom varieties and water channels from one generation to the next.
                    </p>
                    <div>
                        <Link href="/our-origin" class="btn--ghost-link">
                            <span>Explore Baltistan Terroir &amp; Harvest Calendar</span>
                            <svg width="15" height="10" viewBox="0 0 15 10" fill="none" aria-hidden="true">
                                <path d="M0 5H13.5M13.5 5L9.5 1M13.5 5L9.5 9" stroke="currentColor" stroke-width="1.2" />
                            </svg>
                        </Link>
                    </div>
                </div>
            </div>

            <figure class="origin-panorama reveal">
                <img
                    src="/assets/images/origin-skardu-valley.jpg"
                    alt="Traditional dry-stone terraced apricot orchards and glacial meltwater channel in Skardu Valley with Karakoram peaks rising in the distance"
                    class="origin-panorama__img"
                    loading="lazy"
                    width="1400"
                    height="788"
                />
            </figure>

            <dl class="origin-facts">
                <div class="origin-fact">
                    <dt class="origin-fact__label">Valley Elevation</dt>
                    <dd class="origin-fact__value tabular-nums">2,228m</dd>
                </div>
                <div class="origin-fact">
                    <dt class="origin-fact__label">Karakoram Coordinates</dt>
                    <dd class="origin-fact__value tabular-nums">35°17′N</dd>
                </div>
                <div class="origin-fact">
                    <dt class="origin-fact__label">Glacial Irrigation</dt>
                    <dd class="origin-fact__value tabular-nums">100%</dd>
                </div>
                <div class="origin-fact">
                    <dt class="origin-fact__label">Added Sulfur or Sugar</dt>
                    <dd class="origin-fact__value tabular-nums">0%</dd>
                </div>
            </dl>
        </div>
    </section>

    <!-- SECTION 4: FEATURED PRODUCTS — LIVE MYSQL INVENTORY SHELF -->
    <section class="featured-section" id="featured" aria-labelledby="featured-heading">
        <div class="container">
            <div class="featured-topbar">
                <div>
                    <span class="eyebrow">03 / Current Harvest Release</span>
                    <h2 class="display-heading" id="featured-heading" style="margin-top: 0.75rem;">
                        Signature Single-Valley Lots
                    </h2>
                </div>

                <div class="featured-filters" role="group" aria-label="Filter featured harvests by category">
                    <button type="button" class="filter-tab" :class="{ 'is-active': activeFilter === 'all' }" @click="activeFilter = 'all'">Featured</button>
                    <button type="button" class="filter-tab" :class="{ 'is-active': activeFilter === 'dried-apricots' }" @click="activeFilter = 'dried-apricots'">Apricots</button>
                    <button type="button" class="filter-tab" :class="{ 'is-active': activeFilter === 'walnuts' }" @click="activeFilter = 'walnuts'">Walnuts</button>
                    <button type="button" class="filter-tab" :class="{ 'is-active': activeFilter === 'shilajit-wellness' }" @click="activeFilter = 'shilajit-wellness'">Shilajit</button>
                    <button type="button" class="filter-tab" :class="{ 'is-active': activeFilter === 'mountain-nuts-seeds' }" @click="activeFilter = 'mountain-nuts-seeds'">Nuts &amp; Seeds</button>
                    <button type="button" class="filter-tab" :class="{ 'is-active': activeFilter === 'dried-fruits-berries' }" @click="activeFilter = 'dried-fruits-berries'">Figs &amp; Berries</button>
                    <button type="button" class="filter-tab" :class="{ 'is-active': activeFilter === 'oils-honey-preserves' }" @click="activeFilter = 'oils-honey-preserves'">Oils &amp; Honey</button>
                    <button type="button" class="filter-tab" :class="{ 'is-active': activeFilter === 'artisan-bars-confections' }" @click="activeFilter = 'artisan-bars-confections'">Kilawo &amp; Bars</button>
                </div>
            </div>

            <div class="product-grid" aria-live="polite">
                <ProductCard v-for="product in displayedProducts" :key="product.id" :product="product" />
            </div>

            <div class="featured-footnote">
                <Link href="/shop" class="btn--ghost-link">View All {{ totalProductsCount || allProducts.length }} Seasonal Lots &amp; Gift Sets →</Link>
                <span class="eyebrow--muted" style="font-size: 0.75rem; letter-spacing: 0.1em; text-transform: uppercase;">
                    Live Inventory · Nationwide Pakistan Dispatch
                </span>
            </div>

            <div class="crest-divider" aria-hidden="true">
                <img src="/assets/brand/logo-emblem.png" alt="" class="crest-divider__img" width="28" height="28" />
            </div>
        </div>
    </section>

    <!-- SECTION 5: FROM ORCHARD TO CUSTOMER — PROCESS DOSSIER -->
    <section class="process-section" id="process" aria-labelledby="process-heading">
        <div class="container">
            <div class="process-grid">
                <figure class="process-visual">
                    <div class="process-visual__frame">
                        <img
                            src="/assets/images/process-sun-drying.jpg"
                            alt="Weathered hands gently arranging halved golden Baltistan apricots on a woven reed mat atop a sun-warmed stone terrace in Skardu"
                            class="process-visual__img"
                            loading="lazy"
                            width="960"
                            height="720"
                        />
                    </div>
                    <figcaption class="process-visual__caption">
                        <span>Fig. 02 — Traditional open-air sun drying on woven reed mats</span>
                        <span>Skardu Valley · July</span>
                    </figcaption>
                </figure>

                <div>
                    <span class="eyebrow">04 / From Orchard to Customer</span>
                    <h2 class="display-heading process-heading" id="process-heading">
                        Nothing Hurried. <em>Nothing</em> Added.
                    </h2>
                    <p class="process-lead">
                        Most commercial dried fruit is treated with sulfur dioxide for bright uniform colour and hurried through industrial dehydrators. We keep our preparation faithful to Baltistan’s quiet, patient craft.
                    </p>

                    <ol class="journey-list">
                        <li class="journey-step">
                            <span class="journey-step__num">01</span>
                            <div>
                                <h3 class="journey-step__title">Glacial-Fed Terraces</h3>
                                <div class="journey-step__loc">Skardu, Shigar, Kharmang &amp; Khaplu</div>
                                <p class="journey-step__body">Trees rooted in mineral-rich mountain soil are irrigated by pure glacial runoff guided along hand-laid stone courses.</p>
                            </div>
                        </li>
                        <li class="journey-step">
                            <span class="journey-step__num">02</span>
                            <div>
                                <h3 class="journey-step__title">Hand-Harvested at Peak Ripeness</h3>
                                <div class="journey-step__loc">June through October</div>
                                <p class="journey-step__body">Fruit is picked selectively over several passes as natural sugars mature on the branch, avoiding bruising or premature picking.</p>
                            </div>
                        </li>
                        <li class="journey-step">
                            <span class="journey-step__num">03</span>
                            <div>
                                <h3 class="journey-step__title">High-Altitude Sun Curing</h3>
                                <div class="journey-step__loc">Dry Alpine Air · 2,228m+</div>
                                <p class="journey-step__body">Clean mountain sunlight and crisp dry winds cure each batch naturally on elevated mats—concentrating flavour while keeping texture tender.</p>
                            </div>
                        </li>
                        <li class="journey-step">
                            <span class="journey-step__num">04</span>
                            <div>
                                <h3 class="journey-step__title">Hand-Graded &amp; Sealed in Small Lots</h3>
                                <div class="journey-step__loc">Traceable Batch Dispatch</div>
                                <p class="journey-step__body">Every harvest is sorted by hand for wholeness and flavour, sealed promptly in aroma-protective packaging, and dispatched directly to you.</p>
                            </div>
                        </li>
                    </ol>

                    <div style="margin-top: 2rem;">
                        <Link href="/our-process" class="btn--ghost-link">Read Our Complete Preparation Guide →</Link>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 6: CURATED GIFT COLLECTIONS — DEEP BURGUNDY FEATURE -->
    <section v-if="giftBox" class="gifting-section" id="gifting" aria-labelledby="gifting-heading">
        <div class="container">
            <div class="gifting-grid">
                <div>
                    <span class="eyebrow eyebrow--on-dark">05 / Curated Gift Collections</span>
                    <h2 class="gifting-content__title" id="gifting-heading">The Baltistan <em>Harvest</em> Box</h2>
                    <p class="gifting-content__text">
                        Designed for tables worth gathering around—our signature warm-ivory linen presentation box brings together four distinct high-valley harvests, finished with deep-burgundy grosgrain ribbon and a printed provenance card naming the season and origin of every lot inside.
                    </p>

                    <ul class="gifting-includes" aria-label="Included in The Baltistan Harvest Box">
                        <li>Whole Sun-Dried Halman Apricots</li>
                        <li>Hand-Cracked Mountain Walnuts</li>
                        <li>Sun-Dried White Mulberries</li>
                        <li>Baltistan Garnet Sour Cherries</li>
                    </ul>

                    <div class="gifting-variants" role="group" aria-label="Select gift box size">
                        <button
                            v-for="(v, idx) in giftBox.variants"
                            :key="v.id"
                            type="button"
                            class="gifting-variant-btn"
                            :class="{ 'is-selected': idx === giftVariantIndex }"
                            @click="giftVariantIndex = idx"
                        >
                            {{ v.weight }} · {{ formatPKR(v.price) }}
                        </button>
                    </div>

                    <div class="gifting-actions">
                        <button type="button" class="btn btn--ivory" :disabled="addingGift || !activeGiftVariant" @click="addGiftBox">
                            {{ addingGift ? 'Adding...' : giftAdded ? '✓ Added Harvest Box to Bag' : `Add Harvest Box — ${formatPKR(activeGiftVariant?.price)}` }}
                        </button>
                        <Link href="/gifts" class="gifting-link">Explore All Gift Boxes &amp; Corporate Orders</Link>
                    </div>
                </div>

                <figure class="gifting-media">
                    <Link href="/gifts">
                        <img
                            :src="giftBox.image"
                            :alt="giftBox.alt"
                            class="gifting-media__img"
                            loading="lazy"
                            width="800"
                            height="1066"
                        />
                    </Link>
                </figure>
            </div>
        </div>
    </section>

    <!-- SECTION 7: OUR STORY — HUMAN PORTRAIT & BRAND MANIFESTO -->
    <section class="story-section" id="story" aria-labelledby="story-heading">
        <div class="container">
            <div class="story-grid reveal">
                <figure>
                    <div class="story-portrait__frame">
                        <img
                            src="/assets/images/story-orchard-farmer.jpg"
                            alt="Dignified older Balti orchard keeper standing beneath leafy apricot branches inspecting freshly picked golden apricots in a handwoven willow basket"
                            class="story-portrait__img"
                            loading="lazy"
                            width="800"
                            height="1066"
                        />
                    </div>
                    <figcaption class="story-portrait__caption">Morning inspection beneath old-growth apricot boughs, Skardu Valley.</figcaption>
                </figure>

                <div>
                    <span class="eyebrow">06 / Our Story</span>
                    <h2 class="display-heading" id="story-heading" style="margin-top: 0.9rem;">
                        Rooted in Baltistan, Presented with <em>Quiet</em> Pride
                    </h2>

                    <blockquote class="story-content__quote">
                        “Good fruit does not ask to be bleached, glazed, or hurried. It asks only for cold mountain water, clear summer light, and patient hands.”
                    </blockquote>

                    <div class="story-content__prose">
                        <p>
                            SKARDU ORCHARDS was founded on a simple conviction: the orchards of Gilgit-Baltistan produce some of the finest dried fruits and mountain nuts on earth, yet rarely reach customers with the care, traceability, and dignity they deserve.
                        </p>
                        <p>
                            By working directly with family growers across Skardu, Shigar, Kharmang, Kachura, and Khaplu, we honour both the agricultural heritage of the valley and the expectations of discerning kitchens across Pakistan and beyond—offering pure harvests with honest provenance from branch to table.
                        </p>
                    </div>

                    <div class="story-content__signature">
                        <div class="story-emblem-stamp">
                            <img src="/assets/brand/logo-emblem.png" alt="Skardu Orchards tree emblem seal" class="story-emblem-stamp__img" width="48" height="48" />
                            <div>
                                <div class="story-emblem-stamp__label">Skardu Orchards</div>
                                <div class="story-emblem-stamp__sub">From the High Valleys of Baltistan</div>
                            </div>
                        </div>

                        <Link href="/our-story" class="btn--ghost-link">
                            <span>Read Our Full Story</span>
                            <svg width="15" height="10" viewBox="0 0 15 10" fill="none" aria-hidden="true">
                                <path d="M0 5H13.5M13.5 5L9.5 1M13.5 5L9.5 9" stroke="currentColor" stroke-width="1.2" />
                            </svg>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- SECTION 8: QUALITY, SOURCING & DELIVERY LEDGER -->
    <section class="trust-section" aria-labelledby="trust-heading">
        <div class="container">
            <div class="trust-header">
                <div>
                    <span class="eyebrow">07 / Quality &amp; Transparency</span>
                    <h2 class="display-heading" id="trust-heading" style="margin-top: 0.75rem;">Our Standards, Stated Plainly</h2>
                </div>
                <Link href="/quality-sourcing" class="btn--ghost-link">Read Our Quality &amp; Sourcing Charter →</Link>
            </div>

            <div class="trust-grid reveal">
                <div class="trust-pillar">
                    <div class="trust-pillar__roman">I.</div>
                    <h3 class="trust-pillar__title">Direct Valley Partnerships</h3>
                    <p class="trust-pillar__text">
                        Sourced directly from partner orchard families in Skardu and neighbouring Baltistan valleys—never anonymous wholesale lots blended across origins.
                    </p>
                </div>
                <div class="trust-pillar">
                    <div class="trust-pillar__roman">II.</div>
                    <h3 class="trust-pillar__title">Naturally Unsulfured</h3>
                    <p class="trust-pillar__text">
                        True sun-dried apricots carry warm amber-russet tones rather than neon orange—free from sulfur dioxide, refined sugar syrups, and synthetic glazes.
                    </p>
                </div>
                <div class="trust-pillar">
                    <div class="trust-pillar__roman">III.</div>
                    <h3 class="trust-pillar__title">Small-Batch Protective Packing</h3>
                    <p class="trust-pillar__text">
                        Graded by hand and sealed in food-grade moisture-barrier packaging shortly before dispatch to protect aroma, natural nut oils, and tender bite.
                    </p>
                </div>
                <div class="trust-pillar">
                    <div class="trust-pillar__roman">IV.</div>
                    <h3 class="trust-pillar__title">Careful Pakistan Dispatch</h3>
                    <p class="trust-pillar__text">
                        Packed cleanly for nationwide courier delivery across Pakistan with COD and Direct Bank Transfer / IBFT support, scalable for international expansion.
                    </p>
                </div>
            </div>
        </div>
    </section>
</template>
