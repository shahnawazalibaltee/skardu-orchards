<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import ProductCard from '../Components/ProductCard.vue';

defineOptions({ layout: MainLayout });

defineProps({
    category: { type: Object, required: true },
    categories: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    faqs: { type: Array, default: () => [] },
});

const openFaq = ref(0);
function toggleFaq(idx) {
    openFaq.value = openFaq.value === idx ? -1 : idx;
}
</script>

<template>
    <Head :title="category.meta_title || category.name">
        <meta head-key="description" name="description" :content="category.meta_description || category.tagline" />
    </Head>

    <nav class="category-nav-strip" aria-label="Switch harvest category">
        <div class="container category-nav-strip__inner">
            <Link
                v-for="cat in categories"
                :key="cat.id"
                :href="cat.slug === 'gift-collections' ? '/gifts' : `/collections/${cat.slug}`"
                class="category-nav-strip__link"
                :class="{ 'is-active': cat.slug === category.slug }"
            >
                {{ cat.name }}
            </Link>
            <Link href="/shop" class="category-nav-strip__link category-nav-strip__link--all">View All Lots →</Link>
        </div>
    </nav>

    <section class="page-hero page-hero--cream">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span>
                <Link href="/shop">Collections</Link><span>/</span>
                <span>{{ category.name }}</span>
            </nav>

            <div class="category-monograph">
                <div>
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>{{ category.local_name }} · {{ category.elevation }}</span></span>
                    <h1 class="page-hero__title">{{ category.name }}</h1>
                    <p class="page-hero__lead" style="margin-top: 1.35rem;">{{ category.editorial_intro }}</p>

                    <div class="category-specs">
                        <div>
                            <div class="category-spec__label">Harvest Window</div>
                            <div class="category-spec__val">{{ category.harvest_window }}</div>
                        </div>
                        <div>
                            <div class="category-spec__label">Orchard Elevation</div>
                            <div class="category-spec__val tabular-nums">{{ category.elevation }}</div>
                        </div>
                    </div>
                </div>

                <figure class="category-monograph__media">
                    <img :src="category.image" :alt="category.alt" class="category-monograph__img" fetchpriority="high" />
                </figure>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div class="shop-meta-bar">
                <span class="eyebrow">Available Seasonal Lots ({{ products.length }})</span>
                <span style="max-width: 48ch; text-align: right;">{{ category.storage_note }}</span>
            </div>
            <div class="shop-grid-3">
                <ProductCard v-for="product in products" :key="product.id" :product="product" />
            </div>
        </div>
    </section>

    <section v-if="faqs && faqs.length" class="editorial-band editorial-band--soft" aria-labelledby="cat-faq-heading">
        <div class="container" style="max-width: 880px;">
            <span class="eyebrow">Provenance &amp; Buying Guide</span>
            <h2 class="display-heading" id="cat-faq-heading" style="margin-top: 0.65rem;">
                Frequently Asked About <em>{{ category.name }}</em>
            </h2>

            <div class="pdp-accordion" style="margin-top: 1.75rem;">
                <div
                    v-for="(faq, idx) in faqs"
                    :key="idx"
                    class="accordion-item"
                    :class="{ 'is-open': openFaq === idx }"
                >
                    <button type="button" class="accordion-trigger" @click="toggleFaq(idx)">
                        <span>{{ faq.q }}</span>
                        <span class="accordion-trigger__icon">{{ openFaq === idx ? '−' : '+' }}</span>
                    </button>
                    <div class="accordion-panel">
                        <p>{{ faq.a }}</p>
                    </div>
                </div>
            </div>

            <div style="margin-top: 2rem; display: flex; flex-wrap: wrap; gap: 1rem 2rem; align-items: center;">
                <Link href="/shop" class="btn--ghost-link">Explore Complete Baltistan Ledger →</Link>
                <Link href="/journal" class="btn--ghost-link">Read Orchard Journal Guides →</Link>
            </div>
        </div>
    </section>
</template>
