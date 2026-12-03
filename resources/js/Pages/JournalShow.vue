<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    post: { type: Object, required: true },
    relatedPosts: { type: Array, default: () => [] },
});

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
            return { type: 'list', items: lines.map((l) => l.slice(2).trim()) };
        }
        return { type: 'paragraph', text: trimmed };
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
                <img :src="post.cover_image" :alt="post.cover_alt" />
            </figure>
        </div>

        <div class="container" style="max-width: 720px;">
            <div class="journal-article__prose">
                <template v-for="(block, idx) in bodyBlocks" :key="idx">
                    <h2 v-if="block.type === 'heading'" class="journal-article__h2">{{ block.text }}</h2>
                    <ul v-else-if="block.type === 'list'" class="journal-article__list">
                        <li v-for="(item, i) in block.items" :key="i">{{ item }}</li>
                    </ul>
                    <p v-else>{{ block.text }}</p>
                </template>
            </div>

            <div class="journal-article__cta">
                <div>
                    <span class="eyebrow">Direct from Baltistan</span>
                    <h3 style="font-family: var(--font-serif); font-size: 1.55rem; margin: 0.4rem 0 0.5rem;">Taste This Season’s Harvest</h3>
                    <p style="font-size: 0.92rem; color: var(--color-charcoal-secondary); line-height: 1.65;">
                        Explore unsulfured Halman apricots, hand-cracked mountain walnuts, and custom linen gift chests couriered across Pakistan.
                    </p>
                </div>
                <div style="display: flex; flex-wrap: wrap; gap: 0.7rem;">
                    <Link href="/shop" class="btn btn--primary">Shop Harvests</Link>
                    <Link href="/build-a-box" class="btn btn--outline">Build a Gift Box</Link>
                </div>
            </div>
        </div>
    </article>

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
