<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });

const page = usePage();
const site = computed(() => page.props.site || {});

const submitted = ref(false);
const form = useForm({
    type: 'wholesale',
    name: '',
    organization: '',
    email: '',
    topic: 'Specialty Retail / Concept Store',
    location: '',
    message: '',
});

function submitWholesale() {
    submitted.value = false;
    form.post('/inquiries', {
        preserveScroll: true,
        onSuccess: () => {
            submitted.value = true;
            form.reset('name', 'organization', 'email', 'location', 'message');
        },
    });
}
</script>

<template>
    <Head title="Wholesale & Partnerships" />

    <section class="page-hero page-hero--cream">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>Wholesale &amp; Partnerships</span></nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>Hospitality, Retail &amp; Export Desk</span></span>
                    <h1 class="page-hero__title">Single-Valley Harvests for <em>Trade</em> Partners</h1>
                </div>
                <p class="page-hero__lead">
                    We supply chefs, boutique grocers, luxury hotels, specialty tea houses, corporate gifting desks, and international buyers seeking traceable, unsulfured dried fruits and mountain walnuts from Gilgit-Baltistan.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div class="standards-grid" style="margin-top: 0;">
                <div class="standard-block">
                    <span class="eyebrow">01 / Fine Dining &amp; Pastry</span>
                    <h2 class="standard-block__title" style="margin-top: 0.65rem;">Chef &amp; Bakery Lots</h2>
                    <p class="standard-block__body">Unsulfured Halman &amp; Marghulam apricots, bright pitted sour cherries, and freshly hand-cracked mountain walnuts available in 2kg and 5kg vacuum-protected culinary cases.</p>
                </div>
                <div class="standard-block">
                    <span class="eyebrow">02 / Curated Retail</span>
                    <h2 class="standard-block__title" style="margin-top: 0.65rem;">Specialty Grocers &amp; Hotels</h2>
                    <p class="standard-block__body">Shelf-ready SKARDU ORCHARDS retail pouches and warm-ivory linen presentation boxes with seasonal origin storytelling cards.</p>
                </div>
                <div class="standard-block">
                    <span class="eyebrow">03 / Export Ready</span>
                    <h2 class="standard-block__title" style="margin-top: 0.65rem;">International Partnerships</h2>
                    <p class="standard-block__body">Direct harvest allocations reserved ahead of the June–October Baltistan season for GCC, UK, European, and North American specialty food distributors.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="editorial-band editorial-band--soft">
        <div class="container">
            <div class="two-col-editorial" style="align-items: start;">
                <div>
                    <span class="eyebrow">Request Trade Samples &amp; Pricing</span>
                    <h2 class="display-heading" style="margin-top: 0.8rem;">Open a <em>Partnership</em> Conversation</h2>
                    <div class="editorial-prose" style="margin-top: 1.25rem;">
                        <p>Because our harvests follow natural alpine seasons rather than continuous factory production, early seasonal inquiry lets us reserve dedicated lots directly from partner orchards in Skardu.</p>
                        <p>
                            <strong>Trade Desk Email:</strong> <a :href="`mailto:${site.tradeEmail || 'trade@skarduorchards.com'}`" style="color: var(--color-burgundy); text-decoration: underline;">{{ site.tradeEmail || 'trade@skarduorchards.com' }}</a>
                            <template v-if="site.phone"><br /><strong>Direct Phone / WhatsApp:</strong> <a :href="`tel:${site.phone.replace(/[^+\d]/g, '')}`" style="color: var(--color-burgundy); text-decoration: underline;">{{ site.phone }}</a></template>
                        </p>
                    </div>
                </div>

                <div style="background: var(--color-ivory-pure); border: 1px solid var(--border-hairline); padding: clamp(1.5rem, 3vw, 2.5rem);">
                    <form class="form-grid" @submit.prevent="submitWholesale">
                        <div class="form-field">
                            <label class="form-label" for="ws-name">Contact Name *</label>
                            <input id="ws-name" v-model="form.name" class="form-input" type="text" required />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="ws-business">Business / Hospitality Name *</label>
                            <input id="ws-business" v-model="form.organization" class="form-input" type="text" required />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="ws-email">Business Email *</label>
                            <input id="ws-email" v-model="form.email" class="form-input" type="email" inputmode="email" autocomplete="email" required />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="ws-type">Partnership Category *</label>
                            <select id="ws-type" v-model="form.topic" class="form-select">
                                <option>Specialty Retail / Concept Store</option>
                                <option>Hotel / Fine Dining / Pastry</option>
                                <option>Corporate &amp; Diplomatic Gifting</option>
                                <option>International Importer / Distributor</option>
                            </select>
                        </div>
                        <div class="form-field form-field--full">
                            <label class="form-label" for="ws-city">City &amp; Country *</label>
                            <input id="ws-city" v-model="form.location" class="form-input" type="text" required placeholder="e.g., Islamabad, Pakistan / Dubai, UAE / London, UK" />
                        </div>
                        <div class="form-field form-field--full">
                            <label class="form-label" for="ws-notes">Products of Interest &amp; Estimated Volume *</label>
                            <textarea id="ws-notes" v-model="form.message" class="form-textarea" required></textarea>
                        </div>
                        <div class="form-field form-field--full">
                            <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="form.processing">
                                {{ form.processing ? 'Submitting...' : 'Submit Trade Inquiry' }}
                            </button>
                        </div>
                    </form>
                    <div class="form-notice" :class="{ 'is-visible': submitted }" role="status">
                        Thank you — our trade &amp; export desk has recorded your inquiry and will respond within two working days.
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
