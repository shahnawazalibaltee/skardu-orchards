<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    posts: { type: Array, default: () => [] },
});

const leadPost = computed(() => props.posts[0] || null);
const archivePosts = computed(() => props.posts.slice(1));
</script>

<template>
    <Head title="Orchard Journal">
        <meta head-key="description" name="description" content="Editorial notes from Skardu, Shigar, Kharmang, and Khaplu orchards: unsulfured sun-drying craft, mountain walnut terroir, and thoughtful gifting." />
    </Head>

    <section class="page-hero page-hero--burgundy">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span><span>Orchard Journal</span>
            </nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow eyebrow--on-dark">Dispatches from Baltistan</span>
                    <h1 class="page-hero__title">The Orchard <em>Journal</em></h1>
                </div>
                <p class="page-hero__lead">
                    Field notes on high-altitude terroir, unsulfured sun-curing craft, valley storage traditions, and the quiet art of seasonal gifting from Skardu, Gilgit-Baltistan.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div v-if="!posts.length" style="text-align: center; padding: 3rem 0; color: var(--color-walnut);">
                New seasonal dispatches from our Skardu orchards are being edited and will publish shortly.
            </div>

            <template v-else>
                <!-- Featured Lead Story -->
                <article v-if="leadPost" class="journal-lead">
                    <Link :href="`/journal/${leadPost.slug}`" class="journal-lead__media">
                        <img :src="leadPost.cover_image" :alt="leadPost.cover_alt" />
                    </Link>
                    <div class="journal-lead__body">
                        <div class="journal-meta">
                            <span class="eyebrow">{{ leadPost.category }}</span>
                            <span>{{ leadPost.published_label }} · {{ leadPost.read_time_minutes }} min read</span>
                        </div>
                        <Link :href="`/journal/${leadPost.slug}`">
                            <h2 class="journal-lead__title">{{ leadPost.title }}</h2>
                        </Link>
                        <p class="journal-lead__excerpt">{{ leadPost.excerpt }}</p>
                        <Link :href="`/journal/${leadPost.slug}`" class="btn btn--outline" style="margin-top: 1.5rem;">
                            Read Dispatch →
                        </Link>
                    </div>
                </article>

                <!-- Editorial Archive Grid -->
                <div v-if="archivePosts.length" class="journal-grid">
                    <article v-for="post in archivePosts" :key="post.slug" class="journal-card">
                        <Link :href="`/journal/${post.slug}`" class="journal-card__media">
                            <img :src="post.cover_image" :alt="post.cover_alt" loading="lazy" />
                        </Link>
                        <div class="journal-card__body">
                            <div class="journal-meta">
                                <span class="eyebrow">{{ post.category }}</span>
                                <span>{{ post.read_time_minutes }} min read</span>
                            </div>
                            <Link :href="`/journal/${post.slug}`">
                                <h3 class="journal-card__title">{{ post.title }}</h3>
                            </Link>
                            <p class="journal-card__excerpt">{{ post.excerpt }}</p>
                            <Link :href="`/journal/${post.slug}`" class="journal-card__link">Read Article →</Link>
                        </div>
                    </article>
                </div>
            </template>
        </div>
    </section>

    <section class="editorial-band editorial-band--soft">
        <div class="container" style="text-align: center; max-width: 660px;">
            <span class="eyebrow">Taste the Provenance</span>
            <h2 class="display-heading" style="margin-top: 0.75rem;">From the Drying Roof to Your <em>Table</em></h2>
            <p style="color: var(--color-charcoal-secondary); margin: 1rem 0 1.75rem; line-height: 1.75;">
                Every harvest explored in our journal is packed fresh in small runs and couriered directly across Pakistan.
            </p>
            <div style="display: flex; flex-wrap: wrap; justify-content: center; gap: 0.85rem;">
                <Link href="/shop" class="btn btn--primary">Shop All Harvests</Link>
                <Link href="/build-a-box" class="btn btn--outline">Build Your Own Gift Box</Link>
            </div>
        </div>
    </section>
</template>
