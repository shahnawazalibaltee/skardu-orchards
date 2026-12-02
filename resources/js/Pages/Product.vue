<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import ProductCard from '../Components/ProductCard.vue';
import { formatPKR } from '../composables/useCurrency';

defineOptions({ layout: MainLayout });

const props = defineProps({
    product: { type: Object, required: true },
    relatedProducts: { type: Array, default: () => [] },
});

const galleryImages = computed(() => {
    if (props.product.gallery && props.product.gallery.length) {
        return props.product.gallery;
    }
    return [props.product.image];
});

const activeIndex = ref(0);
const activeImage = computed(() => galleryImages.value[activeIndex.value] || props.product.image);
const swipeTrackRef = ref(null);
const purchaseBoxRef = ref(null);
const selectedIndex = ref(0);
const qty = ref(1);
const openAccordion = ref('ingredients');
const submitting = ref(false);
const justAdded = ref(false);
const showMobileSticky = ref(false);

watch(() => props.product.id, () => {
    activeIndex.value = 0;
    selectedIndex.value = 0;
    qty.value = 1;
    if (swipeTrackRef.value) {
        swipeTrackRef.value.scrollTo({ left: 0, behavior: 'auto' });
    }
});

function selectGalleryImage(idx) {
    activeIndex.value = idx;
    if (swipeTrackRef.value && swipeTrackRef.value.clientWidth > 0) {
        swipeTrackRef.value.scrollTo({
            left: idx * swipeTrackRef.value.clientWidth,
            behavior: 'smooth',
        });
    }
}

function onSwipeScroll() {
    const el = swipeTrackRef.value;
    if (!el || !el.clientWidth) return;
    const idx = Math.round(el.scrollLeft / el.clientWidth);
    if (idx >= 0 && idx < galleryImages.value.length && idx !== activeIndex.value) {
        activeIndex.value = idx;
    }
}

const activeVariant = computed(() => props.product.variants[selectedIndex.value] || props.product.variants[0]);
const lineTotal = computed(() => (activeVariant.value?.price || 0) * qty.value);

/* Authentic Sensory Profile Meter calibrated by Baltistan harvest category */
const sensoryProfile = computed(() => {
    const cat = props.product.category_slug;
    if (cat === 'dried-apricots') {
        return [
            { label: 'Natural Sweetness', pct: 84, note: 'Honeyed' },
            { label: 'Orchard Brightness', pct: 58, note: 'Balanced' },
            { label: 'Tender Chew', pct: 88, note: 'Supple' },
        ];
    }
    if (cat === 'walnuts') {
        return [
            { label: 'Creamy Richness', pct: 92, note: 'Buttery' },
            { label: 'Crispness', pct: 86, note: 'Clean Snap' },
            { label: 'Bitterness', pct: 12, note: 'Virtually None' },
        ];
    }
    if (cat === 'dried-mulberries') {
        return [
            { label: 'Natural Sweetness', pct: 90, note: 'Caramelized' },
            { label: 'Crisp-Tender Bite', pct: 76, note: 'Delicate' },
            { label: 'Acidity', pct: 22, note: 'Soft' },
        ];
    }
    if (cat === 'dried-cherries') {
        return [
            { label: 'Tart Complexity', pct: 88, note: 'Wine-Dark' },
            { label: 'Natural Sweetness', pct: 64, note: 'Fruit-Pure' },
            { label: 'Supple Body', pct: 82, note: 'Plump' },
        ];
    }
    return [
        { label: 'Harvest Variety', pct: 96, note: 'Multi-Valley' },
        { label: 'Presentation Craft', pct: 100, note: 'Linen & Ribbon' },
        { label: 'Additive Purity', pct: 100, note: 'Zero Sulfur' },
    ];
});

function addToBag(goToCheckout = false) {
    if (!activeVariant.value || !activeVariant.value.in_stock || submitting.value) return;
    submitting.value = true;
    router.post(
        '/cart/items',
        {
            variant_id: activeVariant.value.id,
            quantity: qty.value,
            redirect_to_checkout: goToCheckout,
        },
        {
            preserveScroll: !goToCheckout,
            onSuccess: () => {
                if (!goToCheckout) {
                    justAdded.value = true;
                    window.setTimeout(() => { justAdded.value = false; }, 1800);
                }
            },
            onFinish: () => {
                submitting.value = false;
            },
        }
    );
}

function toggleAcc(key) {
    openAccordion.value = openAccordion.value === key ? null : key;
}

let purchaseObserver = null;

onMounted(() => {
    if (typeof IntersectionObserver !== 'undefined' && purchaseBoxRef.value) {
        purchaseObserver = new IntersectionObserver(
            ([entry]) => {
                showMobileSticky.value = !entry.isIntersecting;
            },
            { threshold: 0.15 }
        );
        purchaseObserver.observe(purchaseBoxRef.value);
    } else {
        showMobileSticky.value = true;
    }
});

onUnmounted(() => {
    if (purchaseObserver) purchaseObserver.disconnect();
});
</script>

<template>
    <Head :title="product.meta_title || product.name">
        <meta head-key="description" name="description" :content="product.meta_description || product.short_description" />
    </Head>

    <section class="pdp-section">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span>
                <Link href="/shop">Shop All</Link><span>/</span>
                <Link :href="product.category_slug === 'gift-collections' ? '/gifts' : `/collections/${product.category_slug}`">
                    {{ product.category_name }}
                </Link><span>/</span>
                <span>{{ product.name }}</span>
            </nav>

            <div class="pdp-grid">
                <div>
                    <!-- Desktop Static Museum Frame -->
                    <div class="pdp-gallery__main">
                        <img :src="activeImage" :alt="product.alt" />
                    </div>

                    <!-- Mobile Native Touch-Swipe Carousel -->
                    <div class="pdp-gallery__swipe-wrap">
                        <div
                            ref="swipeTrackRef"
                            class="pdp-gallery__swipe"
                            role="region"
                            :aria-label="`${product.name} photo gallery`"
                            @scroll.passive="onSwipeScroll"
                        >
                            <div v-for="(src, idx) in galleryImages" :key="idx" class="pdp-gallery__slide">
                                <img :src="src" :alt="idx === 0 ? product.alt : `${product.name} view ${idx + 1}`" />
                            </div>
                        </div>

                        <div v-if="galleryImages.length > 1" class="pdp-gallery__dots" aria-label="Gallery slide indicators">
                            <button
                                v-for="(_, idx) in galleryImages"
                                :key="idx"
                                type="button"
                                class="pdp-gallery__dot"
                                :class="{ 'is-active': idx === activeIndex }"
                                :aria-label="`Show photograph ${idx + 1}`"
                                :aria-current="idx === activeIndex ? 'true' : undefined"
                                @click="selectGalleryImage(idx)"
                            ></button>
                        </div>
                    </div>

                    <div v-if="galleryImages.length > 1" class="pdp-gallery__thumbs">
                        <button
                            v-for="(src, idx) in galleryImages"
                            :key="idx"
                            type="button"
                            class="pdp-thumb"
                            :class="{ 'is-active': idx === activeIndex }"
                            :aria-label="`View product photograph ${idx + 1}`"
                            @click="selectGalleryImage(idx)"
                        >
                            <img :src="src" :alt="`${product.name} view ${idx + 1}`" />
                        </button>
                    </div>
                </div>

                <div class="pdp-info">
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>{{ product.origin }} · {{ product.harvest_season }}</span></span>
                    <h1 class="pdp-title">{{ product.name }}</h1>
                    <div v-if="product.local_name" class="pdp-local">{{ product.local_name }}</div>

                    <div class="pdp-price-row">
                        <div class="pdp-price tabular-nums">{{ formatPKR(activeVariant?.price) }}</div>
                        <span class="pdp-availability" :style="activeVariant?.in_stock ? '' : 'color:var(--color-burgundy);'">
                            <template v-if="!activeVariant?.in_stock">Currently Sold Out</template>
                            <template v-else-if="activeVariant?.low_stock">Limited Stock ({{ activeVariant.stock }} Left)</template>
                            <template v-else>In Season · Ready to Dispatch</template>
                        </span>
                    </div>

                    <div class="pdp-notes-box">
                        <div class="pdp-notes-box__label">Tasting Profile</div>
                        <div class="pdp-notes-box__val">{{ product.tasting_notes }}</div>
                    </div>

                    <p class="pdp-desc">{{ product.short_description }}</p>

                    <!-- Above-the-Fold Pack Weight & Purchase Block -->
                    <div ref="purchaseBoxRef" class="pdp-purchase-box" style="margin-top: 1.5rem; padding-top: 1.25rem;">
                        <span class="pdp-purchase-label">Select Pack Weight</span>
                        <div class="variant-group">
                            <button
                                v-for="(v, idx) in product.variants"
                                :key="v.id"
                                type="button"
                                class="variant-btn"
                                :class="{ 'is-selected': idx === selectedIndex }"
                                @click="selectedIndex = idx"
                            >
                                {{ v.weight }} · {{ formatPKR(v.price) }}
                            </button>
                        </div>

                        <div class="pdp-buy-row">
                            <div class="pdp-qty" aria-label="Quantity selector">
                                <button type="button" @click="qty = Math.max(1, qty - 1)" aria-label="Decrease quantity">−</button>
                                <span class="tabular-nums">{{ qty }}</span>
                                <button type="button" @click="qty = Math.min(activeVariant?.stock || 20, qty + 1)" aria-label="Increase quantity">+</button>
                            </div>
                            <button
                                type="button"
                                class="btn btn--primary"
                                :disabled="!activeVariant?.in_stock || submitting"
                                @click="addToBag(false)"
                            >
                                {{ !activeVariant?.in_stock ? 'Out of Stock' : submitting ? 'Adding...' : justAdded ? '✓ Added to Bag' : `Add to Bag — ${formatPKR(lineTotal)}` }}
                            </button>
                        </div>

                        <button
                            type="button"
                            class="btn btn--outline"
                            style="width: 100%; margin-top: 0.75rem;"
                            :disabled="!activeVariant?.in_stock || submitting"
                            @click="addToBag(true)"
                        >
                            Proceed Directly to Checkout
                        </button>
                    </div>

                    <p class="pdp-desc" style="margin-top: 1.65rem;">{{ product.full_description }}</p>

                    <!-- Single-Valley Provenance Passport -->
                    <dl class="provenance-passport" aria-label="Harvest provenance passport">
                        <div>
                            <dt class="passport-cell__label">Origin Terrace</dt>
                            <dd class="passport-cell__val">{{ product.origin }}</dd>
                        </div>
                        <div>
                            <dt class="passport-cell__label">Harvest Window</dt>
                            <dd class="passport-cell__val">{{ product.harvest_season || 'Seasonal Lot' }}</dd>
                        </div>
                        <div>
                            <dt class="passport-cell__label">Curing Method</dt>
                            <dd class="passport-cell__val">High-Altitude Sun &amp; Air</dd>
                        </div>
                        <div>
                            <dt class="passport-cell__label">Purity Guarantee</dt>
                            <dd class="passport-cell__val">Zero Sulfur · Zero Glaze</dd>
                        </div>
                    </dl>

                    <!-- Architectural Sensory Ledger -->
                    <div class="sensory-ledger">
                        <div class="sensory-ledger__heading">Sensory Characteristics</div>
                        <div v-for="row in sensoryProfile" :key="row.label" class="sensory-row">
                            <span>{{ row.label }}</span>
                            <div class="sensory-track"><span class="sensory-fill" :style="{ width: row.pct + '%' }"></span></div>
                            <span class="sensory-row__val">{{ row.note }}</span>
                        </div>
                    </div>

                    <div v-if="product.attributes?.length" class="pdp-attributes">
                        <span v-for="attr in product.attributes" :key="attr" class="pdp-attr-pill">{{ attr }}</span>
                    </div>

                    <div class="pdp-accordion">
                        <div class="accordion-item" :class="{ 'is-open': openAccordion === 'ingredients' }">
                            <button type="button" class="accordion-trigger" @click="toggleAcc('ingredients')">
                                <span>Ingredients &amp; Purity</span>
                                <span class="accordion-trigger__icon">{{ openAccordion === 'ingredients' ? '−' : '+' }}</span>
                            </button>
                            <div class="accordion-panel"><p>{{ product.ingredients }}</p></div>
                        </div>
                        <div class="accordion-item" :class="{ 'is-open': openAccordion === 'pairing' }">
                            <button type="button" class="accordion-trigger" @click="toggleAcc('pairing')">
                                <span>Culinary Pairing Notes</span>
                                <span class="accordion-trigger__icon">{{ openAccordion === 'pairing' ? '−' : '+' }}</span>
                            </button>
                            <div class="accordion-panel"><p>{{ product.pairing }}</p></div>
                        </div>
                        <div class="accordion-item" :class="{ 'is-open': openAccordion === 'storage' }">
                            <button type="button" class="accordion-trigger" @click="toggleAcc('storage')">
                                <span>Storage &amp; Freshness Care</span>
                                <span class="accordion-trigger__icon">{{ openAccordion === 'storage' ? '−' : '+' }}</span>
                            </button>
                            <div class="accordion-panel"><p>{{ product.storage }}</p></div>
                        </div>
                        <div class="accordion-item" :class="{ 'is-open': openAccordion === 'shipping' }">
                            <button type="button" class="accordion-trigger" @click="toggleAcc('shipping')">
                                <span>Pakistan Dispatch &amp; Payment</span>
                                <span class="accordion-trigger__icon">{{ openAccordion === 'shipping' ? '−' : '+' }}</span>
                            </button>
                            <div class="accordion-panel">
                                <p>Packed in small batches and dispatched nationwide across Pakistan (3–5 working days to major cities). Cash on Delivery (COD) and Direct Bank Transfer / IBFT supported. Complimentary delivery on orders over PKR 6,000.</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="editorial-band editorial-band--soft" aria-labelledby="related-heading">
        <div class="container">
            <div class="featured-topbar" style="border-bottom: none; margin-bottom: 2rem; padding-bottom: 0;">
                <div>
                    <span class="eyebrow">Pair Alongside</span>
                    <h2 class="display-heading" id="related-heading" style="margin-top: 0.65rem;">From Neighbouring Valleys</h2>
                </div>
                <Link href="/shop" class="btn--ghost-link">View Complete Catalog →</Link>
            </div>
            <div class="product-grid">
                <ProductCard v-for="rel in relatedProducts" :key="rel.id" :product="rel" />
            </div>
        </div>
    </section>

    <!-- Refined Sticky Mobile Purchase Bar (IntersectionObserver-aware) -->
    <div class="pdp-mobile-sticky" :class="{ 'is-visible': showMobileSticky }">
        <div class="pdp-mobile-sticky__info">
            <div class="pdp-mobile-sticky__title">{{ product.name }}</div>
            <div class="pdp-mobile-sticky__meta tabular-nums">{{ activeVariant?.weight }} · {{ formatPKR(lineTotal) }}</div>
        </div>
        <button
            type="button"
            class="btn btn--primary"
            style="min-height: 44px; padding: 0.65rem 1.2rem; flex-shrink: 0;"
            :disabled="!activeVariant?.in_stock || submitting"
            @click="addToBag(false)"
        >
            {{ !activeVariant?.in_stock ? 'Sold Out' : submitting ? 'Adding...' : justAdded ? '✓ Added' : 'Add to Bag' }}
        </button>
    </div>
</template>
