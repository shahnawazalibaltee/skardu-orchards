<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import ProductCard from '../Components/ProductCard.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    post: { type: Object, required: true },
    relatedPosts: { type: Array, default: () => [] },
    recommendedProducts: { type: Array, default: () => [] },
    recommendedCollection: { type: Object, default: null },
});

/**
 * Safely parses inline **bold** segments into plain Vue text/strong tokens (zero v-html / zero XSS).
 */
function parseInlineBold(text) {
    const str = String(text || '');
    const segments = [];
    const regex = /\*\*(.+?)\*\*/g;
    let lastIndex = 0;
    let match;

    while ((match = regex.exec(str)) !== null) {
        if (match.index > lastIndex) {
            segments.push({ text: str.slice(lastIndex, match.index), bold: false });
        }
        segments.push({ text: match[1], bold: true });
        lastIndex = regex.lastIndex;
    }

    if (lastIndex < str.length) {
        segments.push({ text: str.slice(lastIndex), bold: false });
    }

    return segments.length ? segments : [{ text: str, bold: false }];
}

const bodyBlocks = computed(() => {
    const raw = (props.post?.body || '').replace(/\r\n/g, '\n').trim();
    if (!raw) return [];

    return raw.split(/\n{2,}/).map((chunk) => {
        const trimmed = chunk.trim();
        if (trimmed.startsWith('## ')) {
            return { type: 'heading', text: trimmed.slice(3).trim() };
        }
        const lines = trimmed.split('\n').map((l) => l.trim()).filter(Boolean);
        if (lines.length > 0 && lines.every((l) => l.startsWith('- '))) {
            return {
                type: 'list',
                items: lines.map((l) => parseInlineBold(l.slice(2).trim())),
            };
        }
        if (lines.length > 0 && lines.every((l) => /^\d+\.\s+/.test(l))) {
            return {
                type: 'ordered',
                items: lines.map((l) => parseInlineBold(l.replace(/^\d+\.\s+/, '').trim())),
            };
        }
        return { type: 'paragraph', segments: parseInlineBold(trimmed) };
    });
});
</script>

<template>
    <Head :title="post.title">
        <meta head-key="description" name="description" :content="post.excerpt" />
    </Head>

    <article class="journal-article">
        <header class="journal-article__header">
            <div class="container" style="max-width: 820px;">
                <nav class="breadcrumb breadcrumb--dark" aria-label="Breadcrumb" style="margin-bottom: 1.5rem;">
                    <Link href="/">Home</Link><span>/</span><Link href="/journal">Orchard Journal</Link><span>/</span><span>{{ post.category }}</span>
                </nav>
                <div class="journal-meta" style="margin-bottom: 0.9rem;">
                    <span class="eyebrow">{{ post.category }}</span>
                    <span>{{ post.published_label }} · {{ post.read_time_minutes }} min read</span>
                </div>
                <h1 class="journal-article__title">{{ post.title }}</h1>
                <p v-if="post.subtitle" class="journal-article__subtitle">{{ post.subtitle }}</p>
                <div class="journal-article__byline">By {{ post.author_name || 'Skardu Orchards Editorial' }} · Skardu, Gilgit-Baltistan</div>
            </div>
        </header>

        <div class="container" style="max-width: 980px;">
            <figure class="journal-article__cover">
                <img :src="post.cover_image" :alt="post.cover_alt" fetchpriority="high" />
            </figure>
        </div>

        <div class="container" style="max-width: 720px;">
            <div class="journal-article__prose">
                <template v-for="(block, idx) in bodyBlocks" :key="idx">
                    <h2 v-if="block.type === 'heading'" class="journal-article__h2">{{ block.text }}</h2>

                    <ul v-else-if="block.type === 'list'" class="journal-article__list">
                        <li v-for="(segments, i) in block.items" :key="i">
                            <template v-for="(seg, sIdx) in segments" :key="sIdx">
                                <strong v-if="seg.bold">{{ seg.text }}</strong>
                                <template v-else>{{ seg.text }}</template>
                            </template>
                        </li>
                    </ul>

                    <ol v-else-if="block.type === 'ordered'" class="journal-article__list journal-article__list--ordered">
                        <li v-for="(segments, i) in block.items" :key="i">
                            <template v-for="(seg, sIdx) in segments" :key="sIdx">
                                <strong v-if="seg.bold">{{ seg.text }}</strong>
                                <template v-else>{{ seg.text }}</template>
                            </template>
                        </li>
                    </ol>

                    <p v-else>
                        <template v-for="(seg, sIdx) in block.segments" :key="sIdx">
                            <strong v-if="seg.bold">{{ seg.text }}</strong>
                            <template v-else>{{ seg.text }}</template>
                        </template>
                    </p>
                </template>
            </div>

            <div class="journal-article__cta">
                <div>
                    <span class="eyebrow">Direct from Baltistan</span>
                    <h3 style="font-family: var(--font-serif); font-size: 1.55rem; margin: 0.4rem 0 0.5rem;">Taste This Season’s Harvest</h3>
                    <p style="font-size: 0.92rem; color: var(--color-charcoal-secondary); line-height: 1.65;">
                        Explore unsulfured Halman apricots, Himalayan Shilajit, hand-cracked mountain walnuts, and custom linen gift chests couriered across Pakistan.
                    </p>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.7rem;">
                    <Link :href="recommendedCollection ? recommendedCollection.href : '/shop'" class="btn btn--primary">
                        {{ recommendedCollection ? `Shop ${recommendedCollection.name}` : 'Shop Harvests' }}
                    </Link>
                    <Link href="/build-a-box" class="btn btn--outline">Build a Gift Box</Link>
                </div>
            </div>
        </div>
    </article>

    <!-- Shoppable Harvests Referenced in This Dispatch -->
    <section v-if="recommendedProducts && recommendedProducts.length" class="editorial-band" aria-labelledby="journal-shop-heading">
        <div class="container">
            <div class="shop-meta-bar">
                <div>
                    <span class="eyebrow">Featured In This Dispatch</span>
                    <h2 class="display-heading" id="journal-shop-heading" style="margin-top: 0.4rem;">
                        Shop <em>{{ recommendedCollection ? recommendedCollection.name : 'Current Harvests' }}</em>
                    </h2>
                </div>
                <Link :href="recommendedCollection ? recommendedCollection.href : '/shop'" class="btn--ghost-link">
                    View Full Collection →
                </Link>
            </div>
            <div class="shop-grid-3">
                <ProductCard v-for="prod in recommendedProducts" :key="prod.id" :product="prod" />
            </div>
        </div>
    </section>

    <section v-if="relatedPosts.length" class="editorial-band editorial-band--soft">
        <div class="container" style="max-width: 980px;">
            <div class="shop-meta-bar">
                <span class="eyebrow">Continue Reading</span>
                <Link href="/journal" style="color: var(--color-burgundy); text-decoration: underline; font-size: 0.85rem;">All Dispatches →</Link>
            </div>
            <div class="journal-grid journal-grid--2">
                <article v-for="rel in relatedPosts" :key="rel.slug" class="journal-card">
                    <Link :href="`/journal/${rel.slug}`" class="journal-card__media">
                        <img :src="rel.cover_image" :alt="rel.title" loading="lazy" />
                    </Link>
                    <div class="journal-card__body">
                        <div class="journal-meta">
                            <span class="eyebrow">{{ rel.category }}</span>
                            <span>{{ rel.read_time_minutes }} min read</span>
                        </div>
                        <Link :href="`/journal/${rel.slug}`">
                            <h3 class="journal-card__title">{{ rel.title }}</h3>
                        </Link>
                        <p class="journal-card__excerpt">{{ rel.excerpt }}</p>
                    </div>
                </article>
            </div>
        </div>
    </section>
</template>
