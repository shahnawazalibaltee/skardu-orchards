<script setup>
import { computed, ref } from 'vue';
import { Link, router } from '@inertiajs/vue3';
import { formatPKR } from '../composables/useCurrency';
import { getVariantSavings } from '../composables/usePricing';

const props = defineProps({
    product: {
        type: Object,
        required: true,
    },
});

const selectedIndex = ref(0);
const adding = ref(false);
const justAdded = ref(false);
let addedTimer = null;

const activeVariant = computed(() => props.product.variants[selectedIndex.value] || props.product.variants[0]);
const activeSavings = computed(() => getVariantSavings(activeVariant.value, props.product.variants));

const hoverImage = computed(() => {
    const gallery = props.product.gallery || [];
    const altImg = gallery.find((src) => src && src !== props.product.image);
    return altImg || null;
});

function addToBag() {
    if (!activeVariant.value || !activeVariant.value.in_stock || adding.value) return;
    adding.value = true;
    router.post(
        '/cart/items',
        { variant_id: activeVariant.value.id, quantity: 1 },
        {
            preserveScroll: true,
            onSuccess: () => {
                justAdded.value = true;
                if (addedTimer) window.clearTimeout(addedTimer);
                addedTimer = window.setTimeout(() => {
                    justAdded.value = false;
                }, 1800);
            },
            onFinish: () => {
                adding.value = false;
            },
        }
    );
}
</script>

<template>
    <article class="product-card">
        <Link :href="`/products/${product.slug}`" class="product-card__frame" :aria-label="`View ${product.name}`">
            <img
                class="product-card__img product-card__img--primary"
                :src="product.image"
                :alt="product.alt"
                loading="lazy"
                width="600"
                height="800"
            />
            <img
                v-if="hoverImage"
                class="product-card__img--hover"
                :src="hoverImage"
                :alt="`${product.name} alternate view`"
                loading="lazy"
                width="600"
                height="800"
                aria-hidden="true"
            />
            <span v-if="product.badge" class="product-card__tag">{{ product.badge }}</span>
            <span v-if="activeSavings" class="product-card__saving-pill tabular-nums">{{ activeSavings.label }}</span>
        </Link>

        <div class="product-card__body">
            <span class="product-card__origin">{{ product.origin || product.category_name || 'Skardu Valley · Baltistan' }}</span>
            <h3 class="product-card__title">
                <Link :href="`/products/${product.slug}`">{{ product.name }}</Link>
            </h3>
            <p v-if="product.tasting_notes" class="product-card__notes">{{ product.tasting_notes }}</p>

            <div class="product-card__controls">
                <div class="variant-group" role="group" :aria-label="`Select pack size for ${product.name}`">
                    <button
                        v-for="(v, idx) in product.variants"
                        :key="v.id"
                        type="button"
                        class="variant-btn"
                        :class="{ 'is-selected': idx === selectedIndex }"
                        :aria-pressed="idx === selectedIndex"
                        @click="selectedIndex = idx"
                    >
                        {{ v.weight }}
                    </button>
                </div>

                <button
                    type="button"
                    class="product-card__buy"
                    :class="{ 'is-added': justAdded }"
                    :disabled="!activeVariant || !activeVariant.in_stock || adding"
                    @click="addToBag"
                >
                    <span>
                        <template v-if="!activeVariant?.in_stock">Sold Out</template>
                        <template v-else-if="adding">Adding...</template>
                        <template v-else-if="justAdded">✓ Added</template>
                        <template v-else>
                            <span class="product-card__buy-full">Add to Bag</span>
                            <span class="product-card__buy-short">Add</span>
                        </template>
                    </span>
                    <span v-if="activeVariant" class="tabular-nums">{{ formatPKR(activeVariant.price) }}</span>
                </button>
            </div>
        </div>
    </article>
</template>
