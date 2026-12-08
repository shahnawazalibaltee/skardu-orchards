<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import ProductCard from '../Components/ProductCard.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    categories: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    initialCategory: { type: String, default: 'all' },
    initialQuery: { type: String, default: '' },
});

const selectedCategory = ref(props.initialCategory || 'all');
const query = ref(props.initialQuery || '');
const sortBy = ref('featured');

const filteredProducts = computed(() => {
    let list = props.products.slice();
    if (selectedCategory.value !== 'all') {
        list = list.filter((p) => p.category_slug === selectedCategory.value);
    }
    const q = query.value.trim().toLowerCase();
    if (q) {
        list = list.filter(
            (p) =>
                p.name.toLowerCase().includes(q) ||
                (p.local_name && p.local_name.toLowerCase().includes(q)) ||
                (p.category_name && p.category_name.toLowerCase().includes(q)) ||
                p.origin.toLowerCase().includes(q) ||
                p.tasting_notes.toLowerCase().includes(q)
        );
    }
    if (sortBy.value === 'price-asc') list.sort((a, b) => a.starting_price - b.starting_price);
    else if (sortBy.value === 'price-desc') list.sort((a, b) => b.starting_price - a.starting_price);
    else if (sortBy.value === 'name') list.sort((a, b) => a.name.localeCompare(b.name));
    return list;
});

function resetFilters() {
    selectedCategory.value = 'all';
    query.value = '';
    sortBy.value = 'featured';
}
</script>

<template>
    <Head title="Shop All Harvests">
        <meta head-key="description" name="description" content="Explore all SKARDU ORCHARDS Baltistan harvests: sun-dried apricots, mountain walnuts, Himalayan Shilajit, Chalghoza pine nuts, figs, cold-pressed oils, raw honey, teas, Kilawo & curated linen gift boxes." />
    </Head>

    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span><span>Shop All Harvests</span>
            </nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>Current Seasonal Archive · Skardu Valley</span></span>
                    <h1 class="page-hero__title">The Complete <em>Harvest</em> Ledger</h1>
                </div>
                <p class="page-hero__lead">
                    Every lot below is sourced directly from partner family orchards across Skardu, Shigar, Kharmang, Kachura, Satpara, and Khaplu—naturally sun-dried without sulfur, refined sugar, or glazing oils.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div class="shop-toolbar">
                <div class="featured-filters" role="group" aria-label="Filter by harvest category">
                    <button type="button" class="filter-tab" :class="{ 'is-active': selectedCategory === 'all' }" @click="selectedCategory = 'all'">All Harvests</button>
                    <button
                        v-for="cat in categories"
                        :key="cat.id"
                        type="button"
                        class="filter-tab"
                        :class="{ 'is-active': selectedCategory === cat.slug }"
                        @click="selectedCategory = cat.slug"
                    >
                        {{ cat.name }}
                    </button>
                </div>

                <div class="shop-controls">
                    <label for="shop-search-input" class="sr-only">Filter harvests by keyword</label>
                    <input id="shop-search-input" v-model="query" type="search" class="shop-search-inline" placeholder="Search variety or valley..." />

                    <label for="shop-sort-select" class="sr-only">Sort harvests</label>
                    <select id="shop-sort-select" v-model="sortBy" class="shop-select">
                        <option value="featured">Sort: Curated Order</option>
                        <option value="price-asc">Price: Low to High</option>
                        <option value="price-desc">Price: High to Low</option>
                        <option value="name">Alphabetical (A–Z)</option>
                    </select>
                </div>
            </div>

            <div class="shop-meta-bar">
                <span>Showing {{ filteredProducts.length }} {{ filteredProducts.length === 1 ? 'harvest lot' : 'harvest lots' }}</span>
                <span>Live Inventory · Nationwide Pakistan Delivery</span>
            </div>

            <div v-if="filteredProducts.length" class="shop-grid-3" aria-live="polite">
                <ProductCard v-for="product in filteredProducts" :key="product.id" :product="product" />
            </div>

            <div v-else style="padding: 3rem 0; text-align: center;">
                <h2 style="font-family: var(--font-serif); font-size: 1.65rem;">No harvests match your selection.</h2>
                <p style="color: var(--color-charcoal-secondary); margin: 0.65rem 0 1.5rem;">Try clearing your search or exploring all Baltistan categories.</p>
                <button type="button" class="btn btn--outline" @click="resetFilters">Reset Filters</button>
            </div>
        </div>
    </section>
</template>
