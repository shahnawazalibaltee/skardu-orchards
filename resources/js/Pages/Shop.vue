<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import ProductCard from '../Components/ProductCard.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    categories: { type: Array, default: () => [] },
    products: { type: Array, default: () => [] },
    initialCategory: { type: String, default: 'all' },
    initialQuery: { type: String, default: '' },
    initialSort: { type: String, default: 'featured' },
    initialQuick: { type: String, default: '' },
});

const SHILAJIT_ALIASES = ['shilajit', 'salajeet', 'himalayan-shilajit', 'shilajit-wellness'];
const VALID_SORTS = ['featured', 'price-asc', 'price-desc', 'name', 'newest'];
const VALID_QUICKS = ['', 'under-2000', 'featured', 'in-stock'];
const PAGE_SIZE = 24;

function normalizeCategorySlug(slug) {
    if (!slug || slug === 'all') return 'all';
    const hasWellness = props.categories.some((c) => c.slug === 'shilajit-wellness');
    if (hasWellness && SHILAJIT_ALIASES.includes(slug.toLowerCase())) {
        return 'shilajit-wellness';
    }
    return slug;
}

const selectedCategory = ref(normalizeCategorySlug(props.initialCategory));
const query = ref(props.initialQuery || '');
const sortBy = ref(VALID_SORTS.includes(props.initialSort) ? props.initialSort : 'featured');
const quickFilter = ref(VALID_QUICKS.includes(props.initialQuick) ? props.initialQuick : '');
const gridCols = ref(3);
const mobileCols = ref(2);
const visibleCount = ref(PAGE_SIZE);

const quickFilterOptions = [
    { key: 'under-2000', label: 'Under PKR 2,000' },
    { key: 'featured', label: 'Signature Featured' },
    { key: 'in-stock', label: 'In Stock Only' },
];

function matchesCategory(productSlug, filterSlug) {
    if (filterSlug === 'all') return true;
    if (filterSlug === 'shilajit-wellness' && SHILAJIT_ALIASES.includes((productSlug || '').toLowerCase())) {
        return true;
    }
    return productSlug === filterSlug;
}

const categoryCounts = computed(() => {
    const counts = {};
    for (const p of props.products) {
        const key = SHILAJIT_ALIASES.includes((p.category_slug || '').toLowerCase()) &&
            props.categories.some((c) => c.slug === 'shilajit-wellness')
            ? 'shilajit-wellness'
            : p.category_slug;
        counts[key] = (counts[key] || 0) + 1;
    }
    return counts;
});

const displayCategories = computed(() => {
    const hasWellness = props.categories.some((c) => c.slug === 'shilajit-wellness');
    const seenNames = new Set();

    return props.categories
        .filter((cat) => {
            if (hasWellness && cat.slug !== 'shilajit-wellness' && SHILAJIT_ALIASES.includes((cat.slug || '').toLowerCase())) {
                return false;
            }
            const normName = (cat.name || '').trim().toLowerCase();
            if (seenNames.has(normName)) return false;
            const count = categoryCounts.value[cat.slug] || 0;
            if (count === 0 && selectedCategory.value !== cat.slug) return false;
            seenNames.add(normName);
            return true;
        })
        .map((cat) => ({
            ...cat,
            liveCount: categoryCounts.value[cat.slug] || 0,
        }));
});

const activeCategoryObj = computed(() => {
    if (selectedCategory.value === 'all') return null;
    return displayCategories.value.find((c) => c.slug === selectedCategory.value) || null;
});

const filteredProducts = computed(() => {
    let list = props.products.slice();
    if (selectedCategory.value !== 'all') {
        list = list.filter((p) => matchesCategory(p.category_slug, selectedCategory.value));
    }
    const q = query.value.trim().toLowerCase();
    if (q) {
        list = list.filter(
            (p) =>
                p.name.toLowerCase().includes(q) ||
                (p.local_name && p.local_name.toLowerCase().includes(q)) ||
                (p.category_name && p.category_name.toLowerCase().includes(q)) ||
                (p.origin && p.origin.toLowerCase().includes(q)) ||
                (p.tasting_notes && p.tasting_notes.toLowerCase().includes(q))
        );
    }
    if (quickFilter.value === 'under-2000') {
        list = list.filter((p) => p.starting_price > 0 && p.starting_price <= 2000);
    } else if (quickFilter.value === 'featured') {
        list = list.filter((p) => Boolean(p.is_featured));
    } else if (quickFilter.value === 'in-stock') {
        list = list.filter((p) => (p.variants || []).some((v) => v.in_stock));
    }
    if (sortBy.value === 'featured') {
        list.sort((a, b) => Number(Boolean(b.is_featured)) - Number(Boolean(a.is_featured)));
    } else if (sortBy.value === 'price-asc') {
        list.sort((a, b) => a.starting_price - b.starting_price);
    } else if (sortBy.value === 'price-desc') {
        list.sort((a, b) => b.starting_price - a.starting_price);
    } else if (sortBy.value === 'name') {
        list.sort((a, b) => a.name.localeCompare(b.name));
    } else if (sortBy.value === 'newest') {
        list.sort((a, b) => (b.id || 0) - (a.id || 0));
    }
    return list;
});

const visibleProducts = computed(() => filteredProducts.value.slice(0, visibleCount.value));
const hasMore = computed(() => visibleCount.value < filteredProducts.value.length);
const remainingCount = computed(() => Math.max(0, filteredProducts.value.length - visibleCount.value));

function syncUrlQuery() {
    if (typeof window === 'undefined') return;
    const params = new URLSearchParams();
    if (selectedCategory.value && selectedCategory.value !== 'all') {
        params.set('cat', selectedCategory.value);
    }
    if (query.value.trim()) {
        params.set('q', query.value.trim());
    }
    if (sortBy.value && sortBy.value !== 'featured') {
        params.set('sort', sortBy.value);
    }
    if (quickFilter.value) {
        params.set('quick', quickFilter.value);
    }
    const qs = params.toString();
    const nextUrl = `${window.location.pathname}${qs ? '?' + qs : ''}`;
    if (nextUrl !== `${window.location.pathname}${window.location.search}`) {
        window.history.replaceState(window.history.state, '', nextUrl);
    }
}

watch([selectedCategory, query, sortBy, quickFilter], () => {
    visibleCount.value = PAGE_SIZE;
    syncUrlQuery();
});

function toggleQuickFilter(key) {
    quickFilter.value = quickFilter.value === key ? '' : key;
}

function selectCategory(slug) {
    selectedCategory.value = slug;
}

function showMore() {
    visibleCount.value = Math.min(filteredProducts.value.length, visibleCount.value + PAGE_SIZE);
}

function showAll() {
    visibleCount.value = filteredProducts.value.length;
}

function resetFilters() {
    selectedCategory.value = 'all';
    query.value = '';
    sortBy.value = 'featured';
    quickFilter.value = '';
    visibleCount.value = PAGE_SIZE;
}
</script>

<template>
    <Head title="Shop All Harvests">
        <meta head-key="description" name="description" content="Explore all SKARDU ORCHARDS Baltistan harvests: sun-dried apricots, mountain walnuts, Himalayan Shilajit, Chalghoza pine nuts, figs, cold-pressed oils, raw honey, teas, Kilawo & curated linen gift boxes." />
    </Head>

    <section class="page-hero page-hero--shop">
        <div class="container">
            <nav class="breadcrumb breadcrumb--compact" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span><span>Shop All Harvests</span>
            </nav>

            <div class="shop-hero__grid">
                <div>
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>Current Seasonal Archive · Skardu Valley</span></span>
                    <h1 class="shop-hero__title">The Complete <em>Harvest</em> Ledger</h1>
                </div>

                <div class="shop-hero__aside">
                    <p class="shop-hero__lead">
                        Sourced directly from partner family orchards across Skardu, Shigar, Kharmang, Kachura, Satpara, and Khaplu—naturally sun-dried without sulfur, refined sugar, or glazing oils.
                    </p>
                    <div class="shop-hero__pills" aria-label="Catalog standards">
                        <span class="shop-hero__pill tabular-nums">{{ products.length }} Harvest Lots</span>
                        <span class="shop-hero__sep" aria-hidden="true">·</span>
                        <span class="shop-hero__pill tabular-nums">{{ displayCategories.length }} Collections</span>
                        <span class="shop-hero__sep" aria-hidden="true">·</span>
                        <span class="shop-hero__pill">Zero Sulfur or Glaze</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="shop-catalog-section">
        <div class="container">
            <!-- Mobile / Tablet Single-Row Scrollable Collection Ribbon -->
            <div class="shop-mobile-pills" role="group" aria-label="Filter by harvest collection">
                <button
                    type="button"
                    class="shop-pill"
                    :class="{ 'is-active': selectedCategory === 'all' }"
                    @click="selectCategory('all')"
                >
                    <span>All Harvests</span>
                    <span class="shop-pill__count tabular-nums">{{ products.length }}</span>
                </button>
                <button
                    v-for="cat in displayCategories"
                    :key="cat.id"
                    type="button"
                    class="shop-pill"
                    :class="{ 'is-active': selectedCategory === cat.slug }"
                    @click="selectCategory(cat.slug)"
                >
                    <span>{{ cat.name }}</span>
                    <span class="shop-pill__count tabular-nums">{{ cat.liveCount }}</span>
                </button>
            </div>

            <div class="shop-boutique-layout">
                <!-- Desktop Sticky Left Collection Ledger -->
                <aside class="shop-sidebar" aria-label="Harvest collections">
                    <div class="shop-sidebar__sticky">
                        <div class="shop-sidebar__head">
                            <span class="shop-sidebar__heading">Collections</span>
                            <button
                                v-if="selectedCategory !== 'all' || query || quickFilter"
                                type="button"
                                class="shop-sidebar__reset"
                                @click="resetFilters"
                            >
                                Reset
                            </button>
                        </div>

                        <nav class="shop-collection-list" aria-label="Filter catalog by category">
                            <button
                                type="button"
                                class="shop-collection-btn"
                                :class="{ 'is-active': selectedCategory === 'all' }"
                                @click="selectCategory('all')"
                            >
                                <span class="shop-collection-btn__name">All Harvests</span>
                                <span class="shop-collection-btn__count tabular-nums">{{ products.length }}</span>
                            </button>

                            <button
                                v-for="cat in displayCategories"
                                :key="cat.id"
                                type="button"
                                class="shop-collection-btn"
                                :class="{ 'is-active': selectedCategory === cat.slug }"
                                @click="selectCategory(cat.slug)"
                            >
                                <span class="shop-collection-btn__name">{{ cat.name }}</span>
                                <span class="shop-collection-btn__count tabular-nums">{{ cat.liveCount }}</span>
                            </button>
                        </nav>

                        <div class="shop-atelier-card">
                            <span class="shop-atelier-card__eyebrow">Bespoke Gifting</span>
                            <p class="shop-atelier-card__title">Compose Your Own Linen Harvest Box</p>
                            <p class="shop-atelier-card__copy">Select 4 or 6 Baltistan lots with a printed ribbon gift card.</p>
                            <Link href="/build-a-box" class="shop-atelier-card__link">Open Gift Atelier →</Link>
                        </div>
                    </div>
                </aside>

                <!-- Main Product Column -->
                <div class="shop-main">
                    <!-- Single-Row Unified Command Bar -->
                    <div class="shop-command-bar">
                        <div class="shop-command-bar__primary">
                            <div class="shop-search-box">
                                <svg class="shop-search-box__icon" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.65" aria-hidden="true">
                                    <circle cx="11" cy="11" r="7.5" />
                                    <path d="M20 20L16.65 16.65" />
                                </svg>
                                <label for="shop-search-input" class="sr-only">Filter harvests by keyword</label>
                                <input
                                    id="shop-search-input"
                                    v-model="query"
                                    type="search"
                                    class="shop-search-box__input"
                                    placeholder="Search variety or valley..."
                                />
                                <button
                                    v-if="query"
                                    type="button"
                                    class="shop-search-box__clear"
                                    aria-label="Clear search"
                                    @click="query = ''"
                                >
                                    ✕
                                </button>
                            </div>

                            <label for="shop-sort-select" class="sr-only">Sort harvests</label>
                            <select id="shop-sort-select" v-model="sortBy" class="shop-select shop-select--mobile-pair">
                                <option value="featured">Sort: Curated</option>
                                <option value="price-asc">Price: Low–High</option>
                                <option value="price-desc">Price: High–Low</option>
                                <option value="name">Name: A–Z</option>
                                <option value="newest">Newest Lots</option>
                            </select>
                        </div>

                        <div class="shop-command-bar__meta">
                            <span class="shop-result-summary tabular-nums">
                                <template v-if="filteredProducts.length > visibleProducts.length">
                                    Showing {{ visibleProducts.length }} of {{ filteredProducts.length }} lots
                                </template>
                                <template v-else>
                                    {{ filteredProducts.length }} {{ filteredProducts.length === 1 ? 'harvest lot' : 'harvest lots' }}
                                </template>
                            </span>

                            <!-- Desktop 3/4 Column Toggle -->
                            <div class="shop-density-toggle" role="group" aria-label="Desktop grid columns">
                                <button
                                    type="button"
                                    class="shop-density-btn"
                                    :class="{ 'is-active': gridCols === 3 }"
                                    title="3-column gallery view"
                                    aria-label="3 columns"
                                    @click="gridCols = 3"
                                >
                                    <svg width="14" height="14" viewBox="0 0 15 14" fill="currentColor" aria-hidden="true">
                                        <rect x="0" y="1" width="3.8" height="12" />
                                        <rect x="5.6" y="1" width="3.8" height="12" />
                                        <rect x="11.2" y="1" width="3.8" height="12" />
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    class="shop-density-btn"
                                    :class="{ 'is-active': gridCols === 4 }"
                                    title="4-column compact view"
                                    aria-label="4 columns"
                                    @click="gridCols = 4"
                                >
                                    <svg width="15" height="14" viewBox="0 0 17 14" fill="currentColor" aria-hidden="true">
                                        <rect x="0" y="1" width="3.1" height="12" />
                                        <rect x="4.6" y="1" width="3.1" height="12" />
                                        <rect x="9.2" y="1" width="3.1" height="12" />
                                        <rect x="13.8" y="1" width="3.1" height="12" />
                                    </svg>
                                </button>
                            </div>

                            <!-- Mobile 2/1 Column Toggle -->
                            <div class="shop-mobile-density" role="group" aria-label="Mobile grid columns">
                                <button
                                    type="button"
                                    class="shop-density-btn"
                                    :class="{ 'is-active': mobileCols === 2 }"
                                    aria-label="2 columns"
                                    @click="mobileCols = 2"
                                >
                                    <svg width="13" height="13" viewBox="0 0 13 13" fill="currentColor" aria-hidden="true">
                                        <rect x="0.5" y="1" width="5" height="11" />
                                        <rect x="7.5" y="1" width="5" height="11" />
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    class="shop-density-btn"
                                    :class="{ 'is-active': mobileCols === 1 }"
                                    aria-label="1 column"
                                    @click="mobileCols = 1"
                                >
                                    <svg width="13" height="13" viewBox="0 0 13 13" fill="currentColor" aria-hidden="true">
                                        <rect x="1.5" y="1" width="10" height="11" />
                                    </svg>
                                </button>
                            </div>

                            <label for="shop-sort-select-desktop" class="sr-only">Sort harvests</label>
                            <select id="shop-sort-select-desktop" v-model="sortBy" class="shop-select shop-select--desktop-only">
                                <option value="featured">Sort: Curated Order</option>
                                <option value="price-asc">Price: Low to High</option>
                                <option value="price-desc">Price: High to Low</option>
                                <option value="name">Alphabetical (A–Z)</option>
                                <option value="newest">Newest Arrivals</option>
                            </select>
                        </div>
                    </div>

                    <!-- Honest Quick Facet Chips & Active Context -->
                    <div class="shop-quick-bar">
                        <div class="shop-quick-chips" role="group" aria-label="Quick filters">
                            <button
                                v-for="opt in quickFilterOptions"
                                :key="opt.key"
                                type="button"
                                class="shop-quick-chip"
                                :class="{ 'is-active': quickFilter === opt.key }"
                                :aria-pressed="quickFilter === opt.key"
                                @click="toggleQuickFilter(opt.key)"
                            >
                                {{ opt.label }}
                            </button>

                            <button
                                v-if="activeCategoryObj"
                                type="button"
                                class="shop-active-chip"
                                @click="selectedCategory = 'all'"
                            >
                                <span>{{ activeCategoryObj.name }}</span>
                                <span aria-hidden="true">✕</span>
                            </button>
                            <button
                                v-if="query"
                                type="button"
                                class="shop-active-chip"
                                @click="query = ''"
                            >
                                <span>“{{ query }}”</span>
                                <span aria-hidden="true">✕</span>
                            </button>
                        </div>

                        <Link
                            v-if="activeCategoryObj && !query"
                            :href="activeCategoryObj.slug === 'gift-collections' ? '/gifts' : `/collections/${activeCategoryObj.slug}`"
                            class="shop-collection-story-link"
                        >
                            Read {{ activeCategoryObj.name }} Monograph →
                        </Link>
                    </div>

                    <!-- Product Grid -->
                    <div
                        v-if="visibleProducts.length"
                        class="shop-grid-3"
                        :class="{ 'shop-grid--4': gridCols === 4, 'shop-grid--mobile-1': mobileCols === 1 }"
                        aria-live="polite"
                    >
                        <ProductCard v-for="product in visibleProducts" :key="product.id" :product="product" />
                    </div>

                    <!-- Empty State -->
                    <div v-else class="shop-empty-state">
                        <h2 class="shop-empty-state__title">No harvests match your selection.</h2>
                        <p class="shop-empty-state__copy">Try clearing your search keyword or exploring all Baltistan collections.</p>
                        <button type="button" class="btn btn--outline" @click="resetFilters">Reset All Filters</button>
                    </div>

                    <!-- Progressive Pagination Footer -->
                    <div v-if="hasMore" class="shop-pagination">
                        <p class="shop-pagination__meta tabular-nums">
                            Viewing {{ visibleProducts.length }} of {{ filteredProducts.length }} Baltistan harvest lots
                        </p>
                        <div class="shop-pagination__bar" aria-hidden="true">
                            <span
                                class="shop-pagination__fill"
                                :style="{ width: `${Math.round((visibleProducts.length / filteredProducts.length) * 100)}%` }"
                            ></span>
                        </div>
                        <div class="shop-pagination__actions">
                            <button type="button" class="btn btn--outline" @click="showMore">
                                Show {{ Math.min(PAGE_SIZE, remainingCount) }} More Harvests
                            </button>
                            <button v-if="remainingCount > PAGE_SIZE" type="button" class="shop-pagination__all" @click="showAll">
                                View All {{ filteredProducts.length }} Lots
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
