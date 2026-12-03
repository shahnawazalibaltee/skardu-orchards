<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';
import ProductCard from '../Components/ProductCard.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    giftProducts: { type: Array, default: () => [] },
});

const curatedGiftProducts = computed(() =>
    props.giftProducts.filter((p) => p.slug !== 'custom-baltistan-gift-box')
);

/* Live Linen Stationery Card Studio */
const cardTo = ref('');
const cardMessage = ref('Wishing your home warmth, abundance, and quiet joy — with seasonal harvests gathered from the high valleys of Skardu.');
const cardFrom = ref('');
const noteSaved = ref(false);

const presetMessages = [
    {
        label: 'Eid Mubarak',
        text: 'Eid Mubarak to you and your family. May your table always be blessed with sweetness, warmth, and togetherness.',
    },
    {
        label: 'Warm Gratitude',
        text: 'With heartfelt appreciation — a small taste of autumn from the generational orchards of Skardu, Gilgit-Baltistan.',
    },
    {
        label: 'Executive Note',
        text: 'Thank you for your valued partnership. Presented with our warmest regards and finest single-valley harvests.',
    },
];

function saveCardToBag() {
    const formatted = [
        cardTo.value ? `For ${cardTo.value}:` : '',
        cardMessage.value.trim(),
        cardFrom.value ? `— ${cardFrom.value}` : '',
    ]
        .filter(Boolean)
        .join(' ');

    router.patch(
        '/cart/gift-note',
        { gift_note: formatted.slice(0, 240) },
        {
            preserveScroll: true,
            onSuccess: () => {
                noteSaved.value = true;
                window.setTimeout(() => { noteSaved.value = false; }, 2600);
            },
        }
    );
}

/* Corporate Gifting Inquiry Form */
const submitted = ref(false);
const form = useForm({
    type: 'corporate_gift',
    name: '',
    organization: '',
    email: '',
    estimated_quantity: 25,
    message: '',
});

function submitCorporate() {
    submitted.value = false;
    form.post('/inquiries', {
        preserveScroll: true,
        onSuccess: () => {
            submitted.value = true;
            form.reset('name', 'organization', 'email', 'message');
        },
    });
}
</script>

<template>
    <Head title="Gift Collections">
        <meta head-key="description" name="description" content="Curated warm-ivory linen presentation gift boxes from SKARDU ORCHARDS featuring Baltistan dried apricots, mountain walnuts, mulberries, and sour cherries." />
    </Head>

    <section class="page-hero page-hero--burgundy">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span><span>Gift Collections</span>
            </nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow eyebrow--on-dark">Curated Presentation Boxes</span>
                    <h1 class="page-hero__title">Gifts Rooted in <em>Origin</em> &amp; Restraint</h1>
                </div>
                <p class="page-hero__lead">
                    Wrapped in matte warm-ivory linen bookcloth and finished with deep-burgundy grosgrain ribbon—each presentation box holds pure seasonal harvests alongside a printed Baltistan provenance ledger.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <!-- Bespoke Build-Your-Own Gift Chest Studio Feature Card -->
            <div class="bespoke-banner">
                <div class="bespoke-banner__body">
                    <span class="eyebrow">Bespoke Gifting Studio · New</span>
                    <h2 class="display-heading" style="margin-top: 0.65rem;">Build Your Own <em>Baltistan</em> Gift Chest</h2>
                    <p style="color: var(--color-charcoal-secondary); margin: 0.9rem 0 1.45rem; line-height: 1.72; max-width: 54ch;">
                        Select a 4-compartment classic box (1kg) or 6-compartment grand linen chest (1.5kg), fill every compartment with your preferred single-valley harvests, and include a complimentary printed stationery card.
                    </p>
                    <Link href="/build-a-box" class="btn btn--primary">Open Build-a-Box Studio →</Link>
                </div>
                <div class="bespoke-banner__media">
                    <img src="/assets/images/prod-tasting-chest.jpg" alt="Bespoke warm-ivory linen Skardu Orchards gift chest" />
                </div>
            </div>

            <div class="shop-meta-bar" style="margin-top: 3rem;">
                <span class="eyebrow">Signature Presentation Sets</span>
                <span>Complimentary printed cotton stationery card included with every box</span>
            </div>
            <div class="shop-grid-3">
                <ProductCard v-for="product in curatedGiftProducts" :key="product.id" :product="product" />
            </div>
        </div>
    </section>

    <!-- BATEEL-GRADE INTERACTIVE STATIONERY CARD STUDIO -->
    <section class="editorial-band editorial-band--soft" id="stationery-studio">
        <div class="container">
            <div class="stationery-studio">
                <div class="stationery-stage">
                    <div class="stationery-card" aria-label="Live gift card preview">
                        <img
                            src="/assets/brand/logo-emblem.png"
                            alt="SKARDU ORCHARDS Emblem"
                            class="stationery-card__emblem"
                            width="44"
                            height="44"
                        />
                        <div class="stationery-card__to">{{ cardTo ? `For ${cardTo}` : 'For a Cherished Table' }}</div>
                        <div class="stationery-card__msg">“{{ cardMessage || 'Your personal note will appear here...' }}”</div>
                        <div class="stationery-card__from">{{ cardFrom ? `With warmth, ${cardFrom}` : 'With warm regards' }}</div>
                        <div class="stationery-card__footer">Skardu Orchards · From the High Valleys of Baltistan</div>
                    </div>
                </div>

                <div>
                    <span class="eyebrow">Complimentary Gift Stationery</span>
                    <h2 class="display-heading" style="margin-top: 0.75rem;">Compose Your <em>Personal</em> Note</h2>
                    <p style="color: var(--color-charcoal-secondary); margin: 1rem 0 1.45rem; line-height: 1.7;">
                        Every SKARDU ORCHARDS gift box includes a heavy matte cotton-linen card tucked beneath the burgundy ribbon. Preview your message live and attach it directly to your shopping bag.
                    </p>

                    <div class="stationery-chips" role="group" aria-label="Sample seasonal messages">
                        <button
                            v-for="preset in presetMessages"
                            :key="preset.label"
                            type="button"
                            class="stationery-chip"
                            @click="cardMessage = preset.text"
                        >
                            {{ preset.label }}
                        </button>
                    </div>

                    <div class="form-grid">
                        <div class="form-field">
                            <label class="form-label" for="card-to">Recipient Name</label>
                            <input id="card-to" v-model="cardTo" class="form-input" type="text" placeholder="e.g., Amna & Salman" />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="card-from">Signed From</label>
                            <input id="card-from" v-model="cardFrom" class="form-input" type="text" placeholder="e.g., Shahnawaz" />
                        </div>
                        <div class="form-field form-field--full">
                            <label class="form-label" for="card-msg">Personal Message (Max 220 characters)</label>
                            <textarea id="card-msg" v-model="cardMessage" class="form-textarea" maxlength="220" style="min-height: 96px;"></textarea>
                        </div>
                        <div class="form-field form-field--full">
                            <button type="button" class="btn btn--primary" @click="saveCardToBag">
                                {{ noteSaved ? '✓ Stationery Note Attached to Your Bag' : 'Attach Stationery Note to My Bag' }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="editorial-band editorial-band--cream" id="corporate-gifting">
        <div class="container">
            <div class="two-col-editorial">
                <div>
                    <span class="eyebrow">Corporate, Eid &amp; Diplomatic Gifting</span>
                    <h2 class="display-heading" style="margin-top: 0.85rem;">Bespoke Editions for <em>Discerning</em> Hosts</h2>
                    <div class="editorial-prose" style="margin-top: 1.35rem;">
                        <p>Whether preparing Eid gifts for executive partners, welcoming guests at boutique properties, or marking family milestones, our gifting desk prepares custom-numbered batches with tailored message cards and multi-address dispatch across Pakistan.</p>
                        <p>For orders of 15 boxes or more, we offer dedicated tasting samples, optional custom ribbon or belly-band sleeves, and coordinated scheduled delivery.</p>
                    </div>
                </div>

                <div style="background: var(--color-ivory-pure); border: 1px solid var(--border-hairline); padding: clamp(1.5rem, 3vw, 2.5rem);">
                    <h3 style="font-family: var(--font-serif); font-size: 1.65rem; margin-bottom: 1.25rem;">Request a Corporate Gifting Proposal</h3>
                    <form class="form-grid" @submit.prevent="submitCorporate">
                        <div class="form-field">
                            <label class="form-label" for="cg-name">Full Name *</label>
                            <input id="cg-name" v-model="form.name" class="form-input" type="text" required />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="cg-org">Company / Organization</label>
                            <input id="cg-org" v-model="form.organization" class="form-input" type="text" />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="cg-email">Work Email *</label>
                            <input id="cg-email" v-model="form.email" class="form-input" type="email" inputmode="email" autocomplete="email" required />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="cg-boxes">Estimated Quantity *</label>
                            <input id="cg-boxes" v-model.number="form.estimated_quantity" class="form-input" type="number" inputmode="numeric" min="10" required />
                        </div>
                        <div class="form-field form-field--full">
                            <label class="form-label" for="cg-notes">Occasion, Delivery City &amp; Timeline *</label>
                            <textarea id="cg-notes" v-model="form.message" class="form-textarea" required placeholder="e.g., Eid gifting, 40 Harvest Boxes delivered to Islamabad & Lahore..."></textarea>
                        </div>
                        <div class="form-field form-field--full">
                            <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="form.processing">
                                {{ form.processing ? 'Submitting...' : 'Submit Gifting Inquiry' }}
                            </button>
                        </div>
                    </form>
                    <div class="form-notice" :class="{ 'is-visible': submitted }" role="status">
                        Thank you — your bespoke gifting inquiry has been logged in our desk. We respond within one working day.
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
