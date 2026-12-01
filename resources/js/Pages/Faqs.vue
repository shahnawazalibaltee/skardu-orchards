<script setup>
import { ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });

const openKey = ref('q1');
function toggle(key) {
    openKey.value = openKey.value === key ? null : key;
}

const sections = [
    {
        eyebrow: '01 / Harvest & Quality',
        items: [
            {
                key: 'q1',
                q: 'Why are SKARDU ORCHARDS dried apricots warm golden-russet rather than bright neon orange?',
                a: 'Bright neon orange dried apricots owe their colour to sulfur dioxide gas treatment. Truly sun-dried, unsulfured Baltistan apricots naturally caramelise in alpine sunlight into deep amber, honey, and russet tones—delivering cleaner, richer natural sweetness with zero chemical aftertaste.',
            },
            {
                key: 'q2',
                q: 'Are your dried cherries and white mulberries sweetened or oil-coated?',
                a: 'No. Both our dried sour/sweet cherries and white mulberries contain 100% pure fruit with zero added sugar syrups, zero sunflower oil glazes, and zero preservatives.',
            },
            {
                key: 'q3',
                q: 'How should I store dried fruits and cracked walnuts during Pakistan’s summer?',
                a: 'Keep pouches tightly sealed in a cool, dark cabinet. In hot or humid months (especially in Karachi, Lahore, and southern cities), refrigerating opened pouches or storing cracked walnut halves in an airtight jar in the fridge protects natural oils and keeps apricots tender.',
            },
        ],
    },
    {
        eyebrow: '02 / Ordering, Payments & Delivery',
        items: [
            {
                key: 'q4',
                q: 'Which payment methods are currently accepted in Pakistan?',
                a: 'We currently support nationwide Cash on Delivery (COD) and Direct Bank Transfer / IBFT / Raast. For gift boxes sent directly to another recipient, we recommend Direct Bank Transfer so no payment is collected at the recipient’s door.',
            },
            {
                key: 'q5',
                q: 'How long does nationwide Pakistan delivery take?',
                a: 'Orders typically arrive within 2–4 working days inside Gilgit-Baltistan, 3–5 working days in Islamabad, Rawalpindi, Lahore, and Karachi, and 4–7 working days for other Pakistani cities. Delivery is complimentary on orders over PKR 6,000.',
            },
            {
                key: 'q6',
                q: 'Do you ship internationally?',
                a: 'Direct retail checkout currently serves addresses across Pakistan. For international wholesale, gifting, or export allocations to the GCC, UK, Europe, or North America, please reach our trade desk via the Wholesale & Partnerships page.',
            },
        ],
    },
];
</script>

<template>
    <Head title="Frequently Asked Questions" />

    <section class="page-hero page-hero--cream">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>FAQs</span></nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow">Customer Guidance</span>
                    <h1 class="page-hero__title">Frequently Asked <em>Questions</em></h1>
                </div>
                <p class="page-hero__lead">Plain answers regarding natural unsulfured colour, storage in warm climates, Pakistani payment options, delivery timelines, and curated gifting.</p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container container--narrow">
            <div v-for="sec in sections" :key="sec.eyebrow" style="margin-bottom: 3.25rem;">
                <span class="eyebrow">{{ sec.eyebrow }}</span>
                <div class="pdp-accordion" style="margin-top: 1rem;">
                    <div v-for="item in sec.items" :key="item.key" class="accordion-item" :class="{ 'is-open': openKey === item.key }">
                        <button type="button" class="accordion-trigger" :aria-expanded="openKey === item.key" @click="toggle(item.key)">
                            <span>{{ item.q }}</span>
                            <span class="accordion-trigger__icon">{{ openKey === item.key ? '−' : '+' }}</span>
                        </button>
                        <div class="accordion-panel"><p>{{ item.a }}</p></div>
                    </div>
                </div>
            </div>

            <div style="padding-top: 1.5rem; border-top: 1px solid var(--border-hairline); display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 1rem;">
                <span style="color: var(--color-charcoal-secondary);">Still have a question for our team?</span>
                <Link href="/contact" class="btn btn--outline">Write to Customer Care →</Link>
            </div>
        </div>
    </section>
</template>
