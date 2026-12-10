<script setup>
import { computed, inject, onMounted, onUnmounted, ref, watch } from 'vue';
import { Head, Link, router, useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import ProductCard from '../Components/ProductCard.vue';
import { formatPKR } from '../composables/useCurrency';
import { buildWhatsAppUrl } from '../composables/useWhatsApp';
import { getVariantSavings } from '../composables/usePricing';

defineOptions({ layout: MainLayout });

const props = defineProps({
    product: { type: Object, required: true },
    relatedProducts: { type: Array, default: () => [] },
});

const page = usePage();
const site = computed(() => page.props.site || {});
const authUser = computed(() => page.props.auth?.user || null);
const openCartDrawer = inject('openCartDrawer', null);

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
const activeSavings = computed(() => getVariantSavings(activeVariant.value, props.product.variants));
const lineTotal = computed(() => (activeVariant.value?.price || 0) * qty.value);

function variantSavingBadge(variant) {
    return getVariantSavings(variant, props.product.variants);
}

const whatsappInquiryUrl = computed(() => {
    const number = site.value.whatsapp || site.value.whatsappNumber || site.value.phone;
    const text = `Assalam-o-Alaikum, I would like to inquire or order ${props.product.name} (${activeVariant.value?.weight || 'Harvest Lot'} — ${formatPKR(activeVariant.value?.price)}).`;
    return buildWhatsAppUrl(number, text);
});

/* Back-in-Stock Waitlist Form */
const stockAlertSubmitted = ref(false);
const stockAlertForm = useForm({
    product_variant_id: null,
    email: authUser.value?.email || '',
    phone: authUser.value?.phone || '',
});

function submitStockAlert() {
    if (!activeVariant.value) return;
    stockAlertForm.product_variant_id = activeVariant.value.id;
    stockAlertSubmitted.value = false;
    stockAlertForm.post('/stock-alerts', {
        preserveScroll: true,
        onSuccess: () => {
            stockAlertSubmitted.value = true;
        },
    });
}

/* Verified Customer Review Form */
const showReviewForm = ref(false);
const reviewSubmitted = ref(false);
const reviewForm = useForm({
    reviewer_name: authUser.value?.name || '',
    reviewer_city: '',
    reviewer_email: authUser.value?.email || '',
    rating: 5,
    title: '',
    body: '',
});

function submitReview() {
    reviewSubmitted.value = false;
    reviewForm.post(`/products/${props.product.slug}/reviews`, {
        preserveScroll: true,
        onSuccess: () => {
            reviewSubmitted.value = true;
            reviewForm.reset('title', 'body');
            reviewForm.rating = 5;
        },
    });
}

function starsString(count) {
    const n = Math.max(0, Math.min(5, Math.round(Number(count) || 0)));
    return '★'.repeat(n) + '☆'.repeat(5 - n);
}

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
    if (cat === 'shilajit-wellness') {
        return [
            { label: 'Mineral Potency', pct: 96, note: 'High-Altitude' },
            { label: 'Purification Clarity', pct: 98, note: 'Spring-Filtered' },
            { label: 'Additive Purity', pct: 100, note: 'Zero Fillers' },
        ];
    }
    if (cat === 'mountain-nuts-seeds') {
        return [
            { label: 'Natural Oil Richness', pct: 90, note: 'Buttery' },
            { label: 'Crisp Snap', pct: 88, note: 'Fresh Lot' },
            { label: 'Roast / Raw Purity', pct: 96, note: 'Small Batch' },
        ];
    }
    if (cat === 'dried-fruits-berries') {
        return [
            { label: 'Natural Sweetness', pct: 86, note: 'Sun-Cured' },
            { label: 'Fruit Intensity', pct: 88, note: 'Vibrant' },
            { label: 'Supple Texture', pct: 84, note: 'Tender' },
        ];
    }
    if (cat === 'oils-honey-preserves') {
        return [
            { label: 'Botanical Purity', pct: 98, note: 'Unrefined' },
            { label: 'Aromatic Depth', pct: 90, note: 'Small Batch' },
            { label: 'Freshness Seal', pct: 96, note: 'Glass Packed' },
        ];
    }
    if (cat === 'teas-spices-botanicals') {
        return [
            { label: 'Essential Oil Aroma', pct: 95, note: 'Wild Alpine' },
            { label: 'Infusion Clarity', pct: 90, note: 'Fragrant' },
            { label: 'Botanical Purity', pct: 100, note: 'Whole Harvest' },
        ];
    }
    if (cat === 'artisan-bars-confections') {
        return [
            { label: 'Fruit & Nut Density', pct: 90, note: 'Generous' },
            { label: 'Natural Sweetness', pct: 82, note: 'Balanced' },
            { label: 'Craft Texture', pct: 88, note: 'Handcrafted' },
        ];
    }
    return [
        { label: 'Harvest Variety', pct: 96, note: 'Multi-Valley' },
        { label: 'Presentation Craft', pct: 100, note: 'Linen & Ribbon' },
        { label: 'Additive Purity', pct: 100, note: 'Zero Sulfur' },
    ];
});

const passportCraft = computed(() => {
    const cat = props.product.category_slug;
    if (cat === 'shilajit-wellness') {
        return { method: 'High-Rock Spring Purification', guarantee: '100% Pure · Zero Fillers' };
    }
    if (cat === 'oils-honey-preserves') {
        return { method: 'Cold-Pressed / Small-Batch Craft', guarantee: 'Pure Unrefined · Glass Sealed' };
    }
    if (cat === 'teas-spices-botanicals') {
        return { method: 'Shade-Dried Alpine Harvest', guarantee: '100% Whole Botanicals' };
    }
    if (cat === 'artisan-bars-confections') {
        return { method: 'Handcrafted Small-Batch Balti', guarantee: 'Fresh Weekly Packing' };
    }
    return { method: 'High-Altitude Sun & Air', guarantee: 'Zero Sulfur · Zero Glaze' };
});

const purityGuide = computed(() => {
    const cat = props.product.category_slug;
    if (cat === 'shilajit-wellness' || cat === 'shilajit') {
        return {
            title: 'Authenticity & Home Purity Verification',
            intro: 'Genuine high-altitude Karakoram Shilajit exhibits natural mineral traits you can verify at home:',
            checks: [
                {
                    label: 'Warm Water Dissolution',
                    detail: 'Stir a pea-sized portion into lukewarm water or warm milk — authentic purified Shilajit dissolves cleanly into a golden-brown amber infusion with zero gritty sand or insoluble residue.',
                },
                {
                    label: 'Temperature & Pliability',
                    detail: 'True mineral resin softens smoothly between warm fingertips and firms up to a crisp, glass-like texture when chilled.',
                },
                {
                    label: 'Pure Mineral Composition',
                    detail: 'Spring-water filtered in small batches across Baltistan without heavy-metal fillers, synthetic fragrances, or corn-syrup extenders.',
                },
            ],
        };
    }
    if (cat === 'oils-honey-preserves') {
        return {
            title: 'Raw Purity & Cold-Pressed Assurance',
            intro: 'Unrefined mountain honey and cold-pressed kernel oils behave naturally across seasons:',
            checks: [
                {
                    label: 'Natural Winter Crystallization (Raw Honey)',
                    detail: 'Pure unheated high-altitude honey naturally thickens or crystallizes in cool weather — a hallmark of raw pollen and enzymes. Place the glass jar in warm (never boiling) water to restore liquid pour.',
                },
                {
                    label: 'Cold-Pressed Botanical Oils',
                    detail: 'Mechanically pressed at low temperature from Baltistan apricot kernels, walnuts, and sea buckthorn berries with zero hexane solvents or mineral-oil dilution.',
                },
            ],
        };
    }
    if (cat === 'teas-spices-botanicals') {
        return {
            title: 'Authenticity & Botanical Infusion Guide',
            intro: 'How to recognize pure alpine saffron, Tumburuk mountain tea, and whole Karakoram spices:',
            checks: [
                {
                    label: 'Genuine Saffron (Zafran) Water Test',
                    detail: 'Soak 3–4 crimson threads in warm water or milk: pure saffron releases a luminous golden-yellow hue gradually over 10–15 minutes while the threads retain their deep red colour rather than bleaching white.',
                },
                {
                    label: 'Shade-Dried Alpine Aroma',
                    detail: 'Mountain thyme (Tumburuk), lavender, and wild black cumin are cured out of harsh heat to preserve natural volatile oils.',
                },
            ],
        };
    }
    return null;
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
                    if (typeof openCartDrawer === 'function') {
                        openCartDrawer();
                    }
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

                    <a v-if="product.reviews_count > 0" href="#tasting-reviews" class="pdp-rating-link">
                        <span class="review-stars" aria-hidden="true">{{ starsString(product.rating_avg) }}</span>
                        <span class="tabular-nums">{{ product.rating_avg }} · {{ product.reviews_count }} {{ product.reviews_count === 1 ? 'tasting review' : 'tasting reviews' }}</span>
                    </a>

                    <div class="pdp-price-row">
                        <div class="pdp-price-stack">
                            <div class="pdp-price tabular-nums">{{ formatPKR(activeVariant?.price) }}</div>
                            <span v-if="activeSavings?.compareAt" class="pdp-compare-price tabular-nums">
                                {{ formatPKR(activeSavings.compareAt) }}
                            </span>
                            <span v-if="activeSavings" class="pdp-saving-pill tabular-nums">
                                {{ activeSavings.detail }}
                            </span>
                        </div>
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
                                <span>{{ v.weight }} · {{ formatPKR(v.price) }}</span>
                                <span v-if="variantSavingBadge(v)" class="variant-btn__save">
                                    Save {{ variantSavingBadge(v).savePct }}%
                                </span>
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
                            v-if="activeVariant?.in_stock"
                            type="button"
                            class="btn btn--outline"
                            style="width: 100%; margin-top: 0.75rem;"
                            :disabled="submitting"
                            @click="addToBag(true)"
                        >
                            Proceed Directly to Checkout
                        </button>

                        <!-- Automated Back-in-Stock Waitlist Form (Shown Automatically When Variant Is Sold Out) -->
                        <div v-if="!activeVariant?.in_stock" class="stock-alert-box">
                            <div class="eyebrow" style="margin-bottom: 0.45rem;">Seasonal Harvest Waitlist</div>
                            <p class="stock-alert-box__desc">
                                The {{ activeVariant?.weight }} lot is currently sold out. Enter your email to receive an automatic notice the instant our Skardu warehouse restocks it.
                            </p>
                            <form class="stock-alert-box__form" @submit.prevent="submitStockAlert">
                                <input
                                    v-model="stockAlertForm.email"
                                    type="email"
                                    class="form-input"
                                    placeholder="Your email address *"
                                    required
                                />
                                <input
                                    v-model="stockAlertForm.phone"
                                    type="tel"
                                    class="form-input"
                                    placeholder="WhatsApp # (optional)"
                                />
                                <button type="submit" class="btn btn--primary" :disabled="stockAlertForm.processing">
                                    {{ stockAlertForm.processing ? 'Saving...' : 'Notify Me When Back in Stock' }}
                                </button>
                            </form>
                            <p v-if="stockAlertSubmitted" class="stock-alert-box__ok" role="status">
                                ✓ You’re on the harvest waitlist — we’ll email you first when this lot returns.
                            </p>
                        </div>

                        <div v-if="whatsappInquiryUrl" style="margin-top: 0.9rem; text-align: center;">
                            <a :href="whatsappInquiryUrl" target="_blank" rel="noopener" class="pdp-whatsapp-link">
                                Questions about harvest dates or bulk gifting? Message our WhatsApp Concierge →
                            </a>
                        </div>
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
                            <dt class="passport-cell__label">Preparation</dt>
                            <dd class="passport-cell__val">{{ passportCraft.method }}</dd>
                        </div>
                        <div>
                            <dt class="passport-cell__label">Purity Guarantee</dt>
                            <dd class="passport-cell__val">{{ passportCraft.guarantee }}</dd>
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
                        <div v-if="purityGuide" class="accordion-item" :class="{ 'is-open': openAccordion === 'purity' }">
                            <button type="button" class="accordion-trigger" @click="toggleAcc('purity')">
                                <span>{{ purityGuide.title }}</span>
                                <span class="accordion-trigger__icon">{{ openAccordion === 'purity' ? '−' : '+' }}</span>
                            </button>
                            <div class="accordion-panel">
                                <p style="margin-bottom: 0.75rem;">{{ purityGuide.intro }}</p>
                                <ul class="purity-check-list">
                                    <li v-for="chk in purityGuide.checks" :key="chk.label">
                                        <strong>{{ chk.label }}:</strong> {{ chk.detail }}
                                    </li>
                                </ul>
                            </div>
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

    <!-- VERIFIED CUSTOMER TASTING REVIEWS SECTION -->
    <section class="editorial-band" id="tasting-reviews" aria-labelledby="reviews-heading">
        <div class="container" style="max-width: 1080px;">
            <div class="reviews-header">
                <div>
                    <span class="eyebrow">Customer Ledger</span>
                    <h2 class="display-heading" id="reviews-heading" style="margin-top: 0.5rem;">
                        Tasting <em>Reviews</em>
                    </h2>
                    <p v-if="product.reviews_count > 0" class="reviews-header__summary">
                        <span class="review-stars">{{ starsString(product.rating_avg) }}</span>
                        <strong class="tabular-nums">{{ product.rating_avg }} / 5</strong>
                        <span>across {{ product.reviews_count }} verified {{ product.reviews_count === 1 ? 'review' : 'reviews' }}</span>
                    </p>
                    <p v-else class="reviews-header__summary">
                        Have you tasted this Baltistan harvest? Share an honest note for fellow patrons.
                    </p>
                </div>
                <button type="button" class="btn btn--outline" @click="showReviewForm = !showReviewForm">
                    {{ showReviewForm ? 'Close Review Form' : 'Write a Tasting Review' }}
                </button>
            </div>

            <!-- Collapsible Write a Review Form -->
            <div v-if="showReviewForm" class="review-form-card">
                <form class="form-grid" @submit.prevent="submitReview">
                    <div class="form-field form-field--full">
                        <span class="form-label">Your Rating *</span>
                        <div class="star-picker" role="radiogroup" aria-label="Select star rating">
                            <button
                                v-for="star in 5"
                                :key="star"
                                type="button"
                                class="star-picker__btn"
                                :class="{ 'is-lit': star <= reviewForm.rating }"
                                :aria-label="`${star} out of 5 stars`"
                                @click="reviewForm.rating = star"
                            >
                                ★
                            </button>
                            <span class="star-picker__label">{{ reviewForm.rating }} / 5</span>
                        </div>
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="rev-name">Full Name *</label>
                        <input id="rev-name" v-model="reviewForm.reviewer_name" type="text" class="form-input" required />
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="rev-city">City (Optional)</label>
                        <input id="rev-city" v-model="reviewForm.reviewer_city" type="text" class="form-input" placeholder="Islamabad, Lahore, Karachi..." />
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="rev-email">Email Address * (Used to verify orders; never shown publicly)</label>
                        <input id="rev-email" v-model="reviewForm.reviewer_email" type="email" class="form-input" required />
                    </div>
                    <div class="form-field">
                        <label class="form-label" for="rev-title">Headline (Optional)</label>
                        <input id="rev-title" v-model="reviewForm.title" type="text" class="form-input" placeholder="e.g., Pure honey sweetness, zero sulfur taste" />
                    </div>
                    <div class="form-field form-field--full">
                        <label class="form-label" for="rev-body">Your Tasting Notes *</label>
                        <textarea id="rev-body" v-model="reviewForm.body" class="form-textarea" rows="4" required minlength="12" placeholder="Tell us about the freshness, texture, packaging, and flavour..."></textarea>
                        <p v-if="reviewForm.errors.body" class="field-error">{{ reviewForm.errors.body }}</p>
                    </div>
                    <div class="form-field form-field--full">
                        <button type="submit" class="btn btn--primary" :disabled="reviewForm.processing">
                            {{ reviewForm.processing ? 'Submitting...' : 'Submit Review for Approval' }}
                        </button>
                    </div>
                </form>
                <div v-if="reviewSubmitted" class="form-notice is-visible" role="status">
                    Thank you! Your tasting note has been received and will appear once approved by our Skardu Orchards team.
                </div>
            </div>

            <!-- Approved Reviews Grid -->
            <div v-if="product.reviews && product.reviews.length" class="reviews-grid">
                <article v-for="rev in product.reviews" :key="rev.id" class="review-card">
                    <div class="review-card__top">
                        <span class="review-stars" :aria-label="`${rev.rating} out of 5 stars`">{{ starsString(rev.rating) }}</span>
                        <span v-if="rev.is_verified_purchase || rev.is_verified" class="review-verified-pill">✓ Verified Buyer</span>
                    </div>
                    <h3 v-if="rev.title" class="review-card__title">{{ rev.title }}</h3>
                    <p class="review-card__body">“{{ rev.body }}”</p>
                    <div class="review-card__meta">
                        <strong>{{ rev.reviewer_name }}</strong>
                        <span v-if="rev.reviewer_city"> · {{ rev.reviewer_city }}</span>
                        <span> · {{ rev.date }}</span>
                    </div>
                </article>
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
