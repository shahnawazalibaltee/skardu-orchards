<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import { formatPKR } from '../composables/useCurrency';

defineOptions({ layout: MainLayout });

const props = defineProps({
    boxProduct: { type: Object, default: null },
    harvestOptions: { type: Array, default: () => [] },
});

const variants = computed(() => props.boxProduct?.variants || []);
const selectedVariantIndex = ref(0);
const activeVariant = computed(() => variants.value[selectedVariantIndex.value] || variants.value[0] || null);

const slotCount = computed(() => {
    if (!activeVariant.value) return 4;
    return activeVariant.value.sku === 'SO-BOX-6C' || activeVariant.value.weight.includes('6') ? 6 : 4;
});

const selectedLots = ref([]);
const filterCat = ref('all');
const cardTo = ref('');
const cardMessage = ref('');
const cardFrom = ref('');
const submitting = ref(false);

const categoryFilters = [
    { key: 'all', label: 'All Harvests' },
    { key: 'dried-apricots', label: 'Apricots' },
    { key: 'walnuts', label: 'Mountain Walnuts' },
    { key: 'dried-mulberries', label: 'Mulberries' },
    { key: 'dried-cherries', label: 'Cherries' },
    { key: 'mountain-nuts-seeds', label: 'Nuts & Seeds' },
    { key: 'dried-fruits-berries', label: 'Figs & Berries' },
];

const filteredHarvests = computed(() => {
    if (filterCat.value === 'all') return props.harvestOptions;
    return props.harvestOptions.filter((p) => p.category_slug === filterCat.value);
});

const isComplete = computed(() => selectedLots.value.length === slotCount.value);
const remainingSlots = computed(() => Math.max(0, slotCount.value - selectedLots.value.length));

function chooseSize(idx) {
    selectedVariantIndex.value = idx;
    const maxSlots = variants.value[idx]?.sku === 'SO-BOX-6C' || variants.value[idx]?.weight?.includes('6') ? 6 : 4;
    if (selectedLots.value.length > maxSlots) {
        selectedLots.value = selectedLots.value.slice(0, maxSlots);
    }
}

function addLot(product) {
    if (selectedLots.value.length >= slotCount.value) return;
    selectedLots.value.push({
        id: product.id,
        name: product.name,
        origin: product.origin,
        image: product.image,
    });
}

function removeSlot(index) {
    selectedLots.value.splice(index, 1);
}

function clearSlots() {
    selectedLots.value = [];
}

function fillSignatureSelection() {
    const preferredSlugs = [
        'whole-sun-dried-halman-apricots',
        'skardu-mountain-walnut-halves',
        'sun-dried-white-mulberries',
        'sun-dried-skardu-sour-cherries',
        'marghulam-apricot-halves',
        'sweet-baltistan-apricot-kernels',
    ];
    const picked = [];
    for (const slug of preferredSlugs) {
        const found = props.harvestOptions.find((p) => p.slug === slug);
        if (found) {
            picked.push({ id: found.id, name: found.name, origin: found.origin, image: found.image });
        }
        if (picked.length >= slotCount.value) break;
    }
    while (picked.length < slotCount.value && props.harvestOptions.length) {
        const fallback = props.harvestOptions[picked.length % props.harvestOptions.length];
        picked.push({ id: fallback.id, name: fallback.name, origin: fallback.origin, image: fallback.image });
    }
    selectedLots.value = picked;
}

function countInBox(productId) {
    return selectedLots.value.filter((item) => item.id === productId).length;
}

function submitCustomBox(goToCheckout = false) {
    if (!activeVariant.value || !isComplete.value || submitting.value) return;
    submitting.value = true;

    const noteParts = [
        cardTo.value.trim() ? `For ${cardTo.value.trim()}:` : '',
        cardMessage.value.trim(),
        cardFrom.value.trim() ? `— ${cardFrom.value.trim()}` : '',
    ].filter(Boolean);

    router.post(
        '/cart/custom-box',
        {
            variant_id: activeVariant.value.id,
            selections: selectedLots.value.map((s) => s.name),
            gift_note: noteParts.join(' ').slice(0, 240) || null,
            redirect_to_checkout: goToCheckout,
        },
        {
            onFinish: () => {
                submitting.value = false;
            },
        }
    );
}
</script>

<template>
    <Head title="Build Your Own Baltistan Gift Box">
        <meta head-key="description" name="description" content="Compose a bespoke 4- or 6-compartment warm-ivory linen gift chest filled with your choice of Skardu dried apricots, mountain walnuts, mulberries, and sour cherries." />
    </Head>

    <section class="page-hero page-hero--burgundy">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span><Link href="/gifts">Gifts</Link><span>/</span><span>Build Your Own Box</span>
            </nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow eyebrow--on-dark">Bespoke Gifting Studio</span>
                    <h1 class="page-hero__title">Compose Your Own <em>Baltistan</em> Chest</h1>
                </div>
                <p class="page-hero__lead">
                    Select a four- or six-compartment warm-ivory linen bookcloth chest, fill every compartment with your preferred single-valley harvests, and include a complimentary printed stationery note.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div v-if="!boxProduct || !variants.length" style="text-align: center; padding: 3rem 0;">
                <p style="color: var(--color-walnut);">Our bespoke gift chest studio is currently being prepared. Explore our curated <Link href="/gifts" style="color: var(--color-burgundy); text-decoration: underline;">Gift Collections</Link>.</p>
            </div>

            <div v-else class="box-studio">
                <!-- Left Column: Step 1 Size + Step 2 Harvest Picker -->
                <div class="box-studio__builder">
                    <!-- Step 1: Chest Size -->
                    <div class="box-step">
                        <div class="box-step__header">
                            <span class="eyebrow">Step 01 · Choose Your Presentation Chest</span>
                        </div>
                        <div class="box-size-grid">
                            <button
                                v-for="(variant, idx) in variants"
                                :key="variant.id"
                                type="button"
                                class="box-size-card"
                                :class="{ 'is-selected': idx === selectedVariantIndex }"
                                @click="chooseSize(idx)"
                            >
                                <div class="box-size-card__top">
                                    <span class="box-size-card__title">{{ variant.weight }}</span>
                                    <span class="box-size-card__price tabular-nums">{{ formatPKR(variant.price) }}</span>
                                </div>
                                <div class="box-size-card__desc">
                                    {{ variant.sku === 'SO-BOX-6C' ? 'Six tailored 250g harvest compartments · Ideal for grand Eid & executive tables' : 'Four tailored 250g harvest compartments · Tied with burgundy grosgrain ribbon' }}
                                </div>
                            </button>
                        </div>
                    </div>

                    <!-- Step 2: Pick Harvests -->
                    <div class="box-step">
                        <div class="box-step__header">
                            <div>
                                <span class="eyebrow">Step 02 · Select {{ slotCount }} Harvest Compartments</span>
                                <h2 class="box-step__title">Choose from Current-Season Baltistan Lots</h2>
                            </div>
                            <button type="button" class="text-link-btn" @click="fillSignatureSelection">
                                Auto-Fill Signature Selection →
                            </button>
                        </div>

                        <div class="box-filter-pills" role="tablist" aria-label="Filter harvests by category">
                            <button
                                v-for="cat in categoryFilters"
                                :key="cat.key"
                                type="button"
                                class="stationery-chip"
                                :class="{ 'is-active': filterCat === cat.key }"
                                @click="filterCat = cat.key"
                            >
                                {{ cat.label }}
                            </button>
                        </div>

                        <div class="box-harvest-grid">
                            <article v-for="item in filteredHarvests" :key="item.id" class="box-harvest-card">
                                <div class="box-harvest-card__media">
                                    <img :src="item.image" :alt="item.alt" loading="lazy" />
                                    <span v-if="countInBox(item.id) > 0" class="box-harvest-card__badge tabular-nums">
                                        {{ countInBox(item.id) }} in box
                                    </span>
                                </div>
                                <div class="box-harvest-card__body">
                                    <div class="box-harvest-card__origin">{{ item.origin }}</div>
                                    <h3 class="box-harvest-card__name">{{ item.name }}</h3>
                                    <p class="box-harvest-card__notes">{{ item.tasting_notes }}</p>
                                    <button
                                        type="button"
                                        class="btn btn--outline box-harvest-card__btn"
                                        :disabled="isComplete"
                                        @click="addLot(item)"
                                    >
                                        {{ isComplete ? 'All Slots Filled' : '+ Add to Compartment' }}
                                    </button>
                                </div>
                            </article>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Sticky Interactive Linen Tray & Stationery Card -->
                <aside class="box-studio__tray">
                    <div class="linen-tray">
                        <div class="linen-tray__head">
                            <div>
                                <span class="eyebrow">Your Linen Chest</span>
                                <h2 class="linen-tray__title">{{ activeVariant.weight }}</h2>
                            </div>
                            <button v-if="selectedLots.length" type="button" class="cart-item__remove" @click="clearSlots">Reset</button>
                        </div>

                        <div class="linen-tray__progress">
                            <div class="linen-tray__progress-text">
                                <span v-if="remainingSlots > 0">Select {{ remainingSlots }} more {{ remainingSlots === 1 ? 'harvest' : 'harvests' }} to complete your chest</span>
                                <span v-else style="color: #2f5b3a; font-weight: 500;">✓ All {{ slotCount }} compartments composed</span>
                                <span class="tabular-nums">{{ selectedLots.length }} / {{ slotCount }}</span>
                            </div>
                            <div class="shipping-progress__track">
                                <div class="shipping-progress__fill" :style="{ width: `${Math.round((selectedLots.length / slotCount) * 100)}%` }"></div>
                            </div>
                        </div>

                        <!-- Interactive Compartment Slots -->
                        <div class="linen-slots" :class="slotCount === 6 ? 'linen-slots--6' : 'linen-slots--4'">
                            <div
                                v-for="slotIdx in slotCount"
                                :key="slotIdx"
                                class="linen-slot"
                                :class="{ 'is-filled': Boolean(selectedLots[slotIdx - 1]) }"
                            >
                                <template v-if="selectedLots[slotIdx - 1]">
                                    <img :src="selectedLots[slotIdx - 1].image" :alt="selectedLots[slotIdx - 1].name" class="linen-slot__img" />
                                    <div class="linen-slot__name">{{ selectedLots[slotIdx - 1].name }}</div>
                                    <button
                                        type="button"
                                        class="linen-slot__remove"
                                        :aria-label="`Remove ${selectedLots[slotIdx - 1].name}`"
                                        @click="removeSlot(slotIdx - 1)"
                                    >
                                        ✕
                                    </button>
                                </template>
                                <template v-else>
                                    <span class="linen-slot__num tabular-nums">0{{ slotIdx }}</span>
                                    <span class="linen-slot__empty">Empty Compartment</span>
                                </template>
                            </div>
                        </div>

                        <!-- Optional Gift Note -->
                        <div class="linen-tray__note">
                            <div class="eyebrow" style="margin-bottom: 0.65rem;">Step 03 · Complimentary Stationery Note (Optional)</div>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.55rem; margin-bottom: 0.55rem;">
                                <input v-model="cardTo" type="text" class="form-input" placeholder="For (Recipient)" style="padding: 0.55rem 0.7rem; font-size: 0.85rem;" />
                                <input v-model="cardFrom" type="text" class="form-input" placeholder="From (Your Name)" style="padding: 0.55rem 0.7rem; font-size: 0.85rem;" />
                            </div>
                            <textarea
                                v-model="cardMessage"
                                class="form-textarea"
                                maxlength="180"
                                placeholder="Write a brief message to print on our warm-ivory cotton card..."
                                style="min-height: 68px; padding: 0.6rem 0.75rem; font-size: 0.85rem;"
                            ></textarea>
                        </div>

                        <!-- Pricing & Submit -->
                        <div class="linen-tray__footer">
                            <div class="cart-summary__row" style="margin-bottom: 0.35rem;">
                                <span class="cart-summary__label">Presentation Chest Total</span>
                                <span class="cart-summary__total tabular-nums">{{ formatPKR(activeVariant.price) }}</span>
                            </div>
                            <p style="font-size: 0.78rem; color: var(--color-walnut); margin-bottom: 1rem;">
                                Includes rigid ivory bookcloth box, burgundy grosgrain ribbon, provenance card &amp; complimentary Pakistan delivery.
                            </p>
                            <div style="display: grid; gap: 0.6rem;">
                                <button
                                    type="button"
                                    class="btn btn--primary"
                                    style="width: 100%;"
                                    :disabled="!isComplete || submitting"
                                    @click="submitCustomBox(false)"
                                >
                                    {{ submitting ? 'Composing Chest...' : isComplete ? 'Add Bespoke Chest to Bag' : `Choose ${remainingSlots} More to Add` }}
                                </button>
                                <button
                                    v-if="isComplete"
                                    type="button"
                                    class="btn btn--outline"
                                    style="width: 100%;"
                                    :disabled="submitting"
                                    @click="submitCustomBox(true)"
                                >
                                    Order Immediately →
                                </button>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
    </section>
</template>
