<script setup>
import { computed, ref } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });

const page = usePage();
const site = computed(() => page.props.site || {});

const submitted = ref(false);
const form = useForm({
    type: 'contact',
    name: '',
    email: '',
    phone: '',
    topic: 'Order Assistance',
    message: '',
});

function submitContact() {
    submitted.value = false;
    form.post('/inquiries', {
        preserveScroll: true,
        onSuccess: () => {
            submitted.value = true;
            form.reset('name', 'email', 'phone', 'message');
        },
    });
}
</script>

<template>
    <Head title="Contact" />

    <section class="page-hero">
        <div class="container">
            <nav class="breadcrumb" aria-label="Breadcrumb"><Link href="/">Home</Link><span>/</span><span>Contact</span></nav>
            <div class="page-hero__grid">
                <div>
                    <span class="eyebrow"><span class="eyebrow__dot"></span><span>Customer Care &amp; Enquiries</span></span>
                    <h1 class="page-hero__title">Write to <em>Skardu</em> Orchards</h1>
                </div>
                <p class="page-hero__lead">
                    Questions about an active order, seasonal apricot arrivals, storage advice, or curated gift boxes—our team replies personally Monday through Saturday.
                </p>
            </div>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container">
            <div class="two-col-editorial" style="align-items: start;">
                <div>
                    <div class="standard-block" style="margin-bottom: 2rem;">
                        <span class="eyebrow">Direct Correspondence</span>
                        <h2 class="standard-block__title" style="margin-top: 0.65rem;">Customer Care</h2>
                        <p class="standard-block__body">
                            Email: <a :href="`mailto:${site.contactEmail || 'hello@skarduorchards.com'}`" style="color: var(--color-burgundy); text-decoration: underline;">{{ site.contactEmail || 'hello@skarduorchards.com' }}</a><br />
                            <template v-if="site.phone">
                                Phone / WhatsApp: <a :href="`tel:${site.phone.replace(/[^+\d]/g, '')}`" style="color: var(--color-burgundy); text-decoration: underline;">{{ site.phone }}</a><br />
                            </template>
                            Hours: {{ site.hours || 'Monday – Saturday · 9:00 AM – 6:00 PM PKT' }}
                        </p>
                    </div>
                    <div class="standard-block" style="margin-bottom: 2rem;">
                        <span class="eyebrow">Origin &amp; Sourcing</span>
                        <h2 class="standard-block__title" style="margin-top: 0.65rem;">Skardu Valley, Gilgit-Baltistan</h2>
                        <p class="standard-block__body">{{ site.origin || 'Skardu, Gilgit-Baltistan, Pakistan' }}<br />{{ site.coordinates || '35°17′N 75°38′E · 2,228m' }}</p>
                    </div>
                    <div class="standard-block">
                        <span class="eyebrow">Wholesale &amp; Gifting</span>
                        <h2 class="standard-block__title" style="margin-top: 0.65rem;">Trade Partnerships</h2>
                        <p class="standard-block__body">
                            For restaurants, stockists, and corporate Eid orders, visit our <Link href="/wholesale" style="color: var(--color-burgundy); text-decoration: underline;">Wholesale page</Link>.
                        </p>
                    </div>
                </div>

                <div style="background: var(--color-cream-soft); border: 1px solid var(--border-hairline); padding: clamp(1.5rem, 3vw, 2.5rem);">
                    <h2 style="font-family: var(--font-serif); font-size: 1.75rem; margin-bottom: 1.25rem;">Send a Message</h2>
                    <form class="form-grid" @submit.prevent="submitContact">
                        <div class="form-field">
                            <label class="form-label" for="ct-name">Full Name *</label>
                            <input id="ct-name" v-model="form.name" class="form-input" type="text" required />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="ct-email">Email Address *</label>
                            <input id="ct-email" v-model="form.email" class="form-input" type="email" inputmode="email" autocomplete="email" required />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="ct-phone">Phone / WhatsApp</label>
                            <input id="ct-phone" v-model="form.phone" class="form-input" type="tel" inputmode="tel" autocomplete="tel" placeholder="+92 3XX XXXXXXX" />
                        </div>
                        <div class="form-field">
                            <label class="form-label" for="ct-topic">Subject</label>
                            <select id="ct-topic" v-model="form.topic" class="form-select">
                                <option>Order Assistance</option>
                                <option>Product &amp; Harvest Question</option>
                                <option>Gift Box Inquiry</option>
                                <option>Wholesale / Press</option>
                            </select>
                        </div>
                        <div class="form-field form-field--full">
                            <label class="form-label" for="ct-message">Message *</label>
                            <textarea id="ct-message" v-model="form.message" class="form-textarea" required></textarea>
                        </div>
                        <div class="form-field form-field--full">
                            <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="form.processing">
                                {{ form.processing ? 'Sending...' : 'Send Message' }}
                            </button>
                        </div>
                    </form>
                    <div class="form-notice" :class="{ 'is-visible': submitted }" role="status">
                        Thank you — your message has been logged with our customer care desk.
                    </div>
                </div>
            </div>
        </div>
    </section>
</template>
