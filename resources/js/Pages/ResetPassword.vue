<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import MainLayout from '../Layouts/MainLayout.vue';

defineOptions({ layout: MainLayout });

const props = defineProps({
    token: { type: String, required: true },
    email: { type: String, default: '' },
});

const form = useForm({
    token: props.token,
    email: props.email || '',
    password: '',
    password_confirmation: '',
});

function submitReset() {
    form.post('/reset-password');
}
</script>

<template>
    <Head title="Reset Password" />

    <section class="page-hero page-hero--cream">
        <div class="container" style="max-width: 680px;">
            <nav class="breadcrumb" aria-label="Breadcrumb">
                <Link href="/">Home</Link><span>/</span>
                <Link href="/account">Account</Link><span>/</span>
                <span>Reset Password</span>
            </nav>
            <span class="eyebrow"><span class="eyebrow__dot"></span><span>Member Security</span></span>
            <h1 class="page-hero__title">Set a New <em>Password</em></h1>
        </div>
    </section>

    <section class="editorial-band">
        <div class="container" style="max-width: 560px;">
            <div style="background: var(--color-ivory-pure); border: 1px solid var(--border-hairline); padding: clamp(1.5rem, 3vw, 2.5rem);">
                <form class="form-grid" @submit.prevent="submitReset">
                    <div class="form-field form-field--full">
                        <label class="form-label" for="rst-email">Email Address *</label>
                        <input id="rst-email" v-model="form.email" class="form-input" type="email" autocomplete="email" required />
                        <span v-if="form.errors.email" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ form.errors.email }}</span>
                    </div>
                    <div class="form-field form-field--full">
                        <label class="form-label" for="rst-password">New Password (min 8 characters) *</label>
                        <input id="rst-password" v-model="form.password" class="form-input" type="password" autocomplete="new-password" required />
                        <span v-if="form.errors.password" style="color: var(--color-burgundy); font-size: 0.8rem;">{{ form.errors.password }}</span>
                    </div>
                    <div class="form-field form-field--full">
                        <label class="form-label" for="rst-password2">Confirm New Password *</label>
                        <input id="rst-password2" v-model="form.password_confirmation" class="form-input" type="password" autocomplete="new-password" required />
                    </div>
                    <div class="form-field form-field--full">
                        <button type="submit" class="btn btn--primary" style="width: 100%;" :disabled="form.processing">
                            {{ form.processing ? 'Updating Password...' : 'Save New Password & Sign In' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
</template>
