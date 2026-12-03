<script setup>
import { computed, nextTick, onMounted, onUnmounted, provide, ref, watch } from 'vue';
import { Link, router, useForm, usePage } from '@inertiajs/vue3';
import { formatPKR } from '../composables/useCurrency';

const page = usePage();
const site = computed(() => page.props.site || {});
const cart = computed(() => page.props.cart || { items: [], count: 0, subtotal: 0, free_shipping_threshold: 6000 });
const searchCatalog = computed(() => page.props.searchCatalog || []);
const flash = computed(() => page.props.flash || {});
const authUser = computed(() => page.props.auth?.user || null);

const isScrolled = ref(false);
const searchOpen = ref(false);
const searchQuery = ref('');
const searchInputRef = ref(null);
const activeDrawer = ref(null); // 'cart' | 'mobile' | null
const toastMessage = ref('');
const bagPulse = ref(false);
let toastTimer = null;

function showToast(msg) {
    if (!msg) return;
    toastMessage.value = msg;
    if (toastTimer) window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(() => {
        toastMessage.value = '';
    }, 3400);
}

watch(
    () => [flash.value?.id, flash.value?.success, flash.value?.error],
    ([, success, error]) => {
        if (success) showToast(success);
        else if (error) showToast(error);
    }
);

watch(
    () => cart.value.count,
    (newVal, oldVal) => {
        if (oldVal !== undefined && newVal > oldVal) {
            bagPulse.value = true;
            window.setTimeout(() => { bagPulse.value = false; }, 550);
        }
    }
);

function toggleSearch() {
    searchOpen.value = !searchOpen.value;
    if (searchOpen.value) {
        nextTick(() => {
            if (searchInputRef.value) searchInputRef.value.focus();
        });
    }
}

function openDrawer(name) {
    activeDrawer.value = name;
    document.body.style.overflow = 'hidden';
}

function closeDrawers() {
    activeDrawer.value = null;
    document.body.style.overflow = '';
}

provide('openCartDrawer', () => openDrawer('cart'));
provide('showToast', showToast);

const currentPath = computed(() => page.url.split('?')[0]);

watch(currentPath, () => {
    closeDrawers();
    searchOpen.value = false;
});

function isActive(prefixes) {
    return prefixes.some((p) => (p === '/' ? currentPath.value === '/' : currentPath.value.startsWith(p)));
}

const searchResults = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    return searchCatalog.value
        .filter((p) => {
            if (!q) return true;
            return (
                p.name.toLowerCase().includes(q) ||
                (p.local_name && p.local_name.toLowerCase().includes(q)) ||
                p.origin.toLowerCase().includes(q) ||
                p.tasting_notes.toLowerCase().includes(q) ||
                p.category_slug.toLowerCase().includes(q)
            );
        })
        .slice(0, 4);
});

const remainingFreeShipping = computed(() => {
    const threshold = cart.value.free_shipping_threshold || 6000;
    return Math.max(0, threshold - (cart.value.subtotal || 0));
});

function updateQty(variantId, newQty) {
    router.patch(`/cart/items/${variantId}`, { quantity: newQty }, { preserveScroll: true });
}

function removeItem(variantId) {
    router.delete(`/cart/items/${variantId}`, { preserveScroll: true });
}

const newsletterForm = useForm({ email: '' });
const newsletterSuccess = ref('');

function submitNewsletter() {
    newsletterSuccess.value = '';
    newsletterForm.post('/newsletter', {
        preserveScroll: true,
        onSuccess: () => {
            newsletterSuccess.value = `Thank you — ${newsletterForm.email} has been added to our Skardu harvest ledger.`;
            newsletterForm.reset();
        },
    });
}

function handleScroll() {
    isScrolled.value = window.scrollY > 32;
}

function handleKeydown(e) {
    if (e.key === 'Escape') {
        closeDrawers();
        searchOpen.value = false;
    }
}

onMounted(() => {
    window.addEventListener('scroll', handleScroll, { passive: true });
    document.addEventListener('keydown', handleKeydown);
    handleScroll();
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
    document.removeEventListener('keydown', handleKeydown);
    document.body.style.overflow = '';
});
</script>

<template>
    <div class="skardu-shell">
        <a class="skip-link" href="#main-content">Skip to main content</a>

        <!-- Top Utility Ledger -->
        <div class="announcement-bar" role="region" aria-label="Harvest and shipping notice">
            <p class="announcement-bar__text">
                <span>{{ site.announcementPrimary || 'Direct from Skardu, Gilgit-Baltistan' }}</span>
                <span v-if="site.announcementSecondary" class="announcement-bar__sep" aria-hidden="true">·</span>
                <span v-if="site.announcementSecondary" class="announcement-bar__secondary">{{ site.announcementSecondary }}</span>
                <span class="announcement-bar__sep" aria-hidden="true">·</span>
                <span class="announcement-bar__extra">
                    Complimentary Pakistan Delivery Over {{ formatPKR(site.freeShippingThreshold || 6000) }}
                </span>
            </p>
        </div>

        <!-- Primary Navigation Header (Preserving Exact Original Brand Logo) -->
        <header class="site-header" :class="{ 'is-scrolled': isScrolled }">
            <div class="container site-header__inner">
                <nav class="site-nav" aria-label="Primary shop and origin navigation">
                    <Link href="/shop" class="site-nav__link" :class="{ 'is-current': isActive(['/shop', '/collections', '/products']) }">Shop All</Link>
                    <Link href="/gifts" class="site-nav__link" :class="{ 'is-current': isActive(['/gifts']) }">Gifts</Link>
                    <Link href="/our-origin" class="site-nav__link" :class="{ 'is-current': isActive(['/our-origin']) }">Our Origin</Link>
                    <Link href="/our-process" class="site-nav__link" :class="{ 'is-current': isActive(['/our-process', '/quality-sourcing']) }">Process</Link>
                </nav>

                <button type="button" class="mobile-menu-btn" @click="openDrawer('mobile')" aria-label="Open navigation menu">
                    <svg width="20" height="14" viewBox="0 0 20 14" fill="none" aria-hidden="true">
                        <path d="M0 1H20M0 7H20M0 13H14" stroke="currentColor" stroke-width="1.25" />
                    </svg>
                    <span class="mobile-menu-btn__label">Menu</span>
                </button>

                <Link href="/" class="site-brand" aria-label="SKARDU ORCHARDS — From the High Valleys of Baltistan">
                    <img
                        src="/assets/brand/logo-primary.png"
                        alt="SKARDU ORCHARDS — From the High Valleys of Baltistan"
                        class="site-brand__logo"
                        width="330"
                        height="171"
                    />
                </Link>

                <div class="site-nav--right header-actions">
                    <nav class="site-nav" aria-label="Brand story and account navigation">
                        <Link href="/our-story" class="site-nav__link" :class="{ 'is-current': isActive(['/our-story']) }">Our Story</Link>
                        <Link href="/wholesale" class="site-nav__link" :class="{ 'is-current': isActive(['/wholesale']) }">Wholesale</Link>
                        <Link href="/account" class="site-nav__link" :class="{ 'is-current': isActive(['/account']) }">
                            {{ authUser ? authUser.name.split(' ')[0] : 'Account' }}
                        </Link>
                    </nav>

                    <button
                        type="button"
                        class="header-icon-btn"
                        :aria-expanded="searchOpen"
                        aria-controls="search-bar-panel"
                        aria-label="Search harvests"
                        @click="toggleSearch"
                    >
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                            <circle cx="11" cy="11" r="7.5" />
                            <path d="M20 20L16.65 16.65" />
                        </svg>
                        <span class="header-actions__search-label">Search</span>
                    </button>

                    <button type="button" class="header-icon-btn" @click="openDrawer('cart')" aria-label="Open shopping bag">
                        <span class="header-actions__bag-label">Bag</span>
                        <span class="bag-count tabular-nums" :class="{ 'has-items': cart.count > 0, 'is-pulsing': bagPulse }">{{ cart.count }}</span>
                    </button>
                </div>
            </div>

            <!-- Live Search Drawer Panel -->
            <div class="search-bar-panel" :class="{ 'is-open': searchOpen }" id="search-bar-panel">
                <div class="container search-bar-panel__inner">
                    <form class="search-bar__form" role="search" @submit.prevent>
                        <label for="site-search-input" class="sr-only">Search Skardu Orchards harvests</label>
                        <input
                            id="site-search-input"
                            ref="searchInputRef"
                            v-model="searchQuery"
                            type="search"
                            class="search-bar__input"
                            placeholder="Search apricots, walnuts, mulberries, gifts..."
                            autocomplete="off"
                        />
                        <button type="button" class="drawer__close" style="white-space: nowrap; flex-shrink: 0;" @click="searchOpen = false" aria-label="Close search">Close ✕</button>
                    </form>
                    <div class="search-bar__results">
                        <template v-if="searchResults.length">
                            <Link
                                v-for="p in searchResults"
                                :key="p.id"
                                :href="`/products/${p.slug}`"
                                class="search-result-item"
                                @click="searchOpen = false"
                            >
                                <img class="search-result-item__img" :src="p.image" :alt="p.name" />
                                <div>
                                    <div class="search-result-item__name">{{ p.name }}</div>
                                    <div class="search-result-item__meta tabular-nums">From {{ formatPKR(p.starting_price) }}</div>
                                </div>
                            </Link>
                        </template>
                        <p v-else style="font-size: 0.88rem; color: var(--color-walnut);">
                            No harvest lots match "{{ searchQuery }}". Explore
                            <Link href="/shop" style="text-decoration: underline; color: var(--color-burgundy);" @click="searchOpen = false">all harvests</Link>.
                        </p>
                    </div>
                </div>
            </div>
        </header>

        <main id="main-content">
            <slot />
        </main>

        <!-- Refined Editorial Footer -->
        <footer class="site-footer" id="footer">
            <div class="container">
                <div class="footer-newsletter">
                    <div>
                        <span class="eyebrow eyebrow--on-dark">Letters from the Orchards</span>
                        <h2 class="footer-newsletter__heading">Seasonal harvest releases &amp; dispatches from Skardu.</h2>
                        <p class="footer-newsletter__copy">
                            Receive quiet notes when fresh single-valley lots—early white mulberries, sun-cured Halman apricots, and autumn walnuts—are ready to ship.
                        </p>
                    </div>

                    <div>
                        <form class="footer-newsletter__form" @submit.prevent="submitNewsletter" novalidate>
                            <label for="newsletter-email" class="sr-only">Email address</label>
                            <input
                                id="newsletter-email"
                                v-model="newsletterForm.email"
                                type="email"
                                inputmode="email"
                                autocomplete="email"
                                class="footer-newsletter__input"
                                placeholder="Enter your email address"
                                required
                            />
                            <button type="submit" class="footer-newsletter__submit" :disabled="newsletterForm.processing">
                                {{ newsletterForm.processing ? 'Saving...' : 'Subscribe' }}
                            </button>
                        </form>
                        <p class="footer-newsletter__status" aria-live="polite">
                            {{ newsletterForm.errors.email || newsletterSuccess }}
                        </p>
                    </div>
                </div>

                <div class="footer-main">
                    <div>
                        <Link href="/" aria-label="SKARDU ORCHARDS Home">
                            <img
                                src="/assets/brand/logo-primary-ivory.png"
                                alt="SKARDU ORCHARDS — From the High Valleys of Baltistan"
                                class="footer-brand__logo"
                                width="330"
                                height="171"
                            />
                        </Link>
                        <p class="footer-brand__desc">
                            Premium origin-led dried fruits and mountain nuts cultivated in the high valleys of Skardu, Gilgit-Baltistan, Pakistan.
                        </p>
                        <div class="footer-brand__contact">
                            <span>{{ site.origin }}</span>
                            <a v-if="site.contactEmail" :href="`mailto:${site.contactEmail}`">{{ site.contactEmail }}</a>
                            <a v-if="site.phone" :href="`tel:${site.phone.replace(/[^+\d]/g, '')}`">{{ site.phone }}</a>
                        </div>
                    </div>

                    <div>
                        <h3 class="footer-col__heading">Shop</h3>
                        <ul class="footer-col__list">
                            <li><Link href="/shop" class="footer-col__link">Shop All Harvests</Link></li>
                            <li><Link href="/collections/dried-apricots" class="footer-col__link">Dried Apricots</Link></li>
                            <li><Link href="/collections/walnuts" class="footer-col__link">Mountain Walnuts</Link></li>
                            <li><Link href="/collections/dried-mulberries" class="footer-col__link">Dried Mulberries</Link></li>
                            <li><Link href="/collections/dried-cherries" class="footer-col__link">Dried Cherries</Link></li>
                            <li><Link href="/gifts" class="footer-col__link">Gift Collections</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="footer-col__heading">The House</h3>
                        <ul class="footer-col__list">
                            <li><Link href="/our-story" class="footer-col__link">Our Story</Link></li>
                            <li><Link href="/our-origin" class="footer-col__link">Our Origin</Link></li>
                            <li><Link href="/our-process" class="footer-col__link">Our Process</Link></li>
                            <li><Link href="/quality-sourcing" class="footer-col__link">Quality &amp; Sourcing</Link></li>
                            <li><Link href="/wholesale" class="footer-col__link">Wholesale &amp; Partnerships</Link></li>
                        </ul>
                    </div>

                    <div>
                        <h3 class="footer-col__heading">Customer Care</h3>
                        <ul class="footer-col__list">
                            <li><Link href="/contact" class="footer-col__link">Contact Us</Link></li>
                            <li><Link href="/faqs" class="footer-col__link">Frequently Asked Questions</Link></li>
                            <li><Link href="/shipping-returns" class="footer-col__link">Shipping &amp; Returns</Link></li>
                            <li><Link href="/account" class="footer-col__link">Customer Account</Link></li>
                            <li><Link href="/cart" class="footer-col__link">Shopping Bag</Link></li>
                            <li><Link href="/privacy-policy" class="footer-col__link">Privacy Policy</Link></li>
                            <li><Link href="/terms" class="footer-col__link">Terms &amp; Conditions</Link></li>
                        </ul>
                    </div>
                </div>

                <div class="footer-bottom">
                    <span>© 2026 SKARDU ORCHARDS. All rights reserved. From the High Valleys of Baltistan.</span>
                    <div class="footer-social">
                        <a v-if="site.instagramUrl" :href="site.instagramUrl" target="_blank" rel="noopener">Instagram</a>
                        <a v-if="site.facebookUrl" :href="site.facebookUrl" target="_blank" rel="noopener">Facebook</a>
                        <a href="/admin">Admin Portal</a>
                        <Link href="/contact">Contact</Link>
                        <Link href="/wholesale">Wholesale Desk</Link>
                    </div>
                </div>
            </div>
        </footer>

        <!-- Backdrop -->
        <div class="drawer-backdrop" :class="{ 'is-open': activeDrawer !== null }" @click="closeDrawers"></div>

        <!-- Slide-Over Shopping Bag Drawer -->
        <aside
            class="drawer drawer--right"
            :class="{ 'is-open': activeDrawer === 'cart' }"
            role="dialog"
            aria-modal="true"
            aria-labelledby="cart-drawer-title"
            :aria-hidden="activeDrawer !== 'cart'"
        >
            <div class="drawer__header">
                <h2 class="drawer__title" id="cart-drawer-title">Your Bag</h2>
                <button type="button" class="drawer__close" @click="closeDrawers" aria-label="Close shopping bag">Close ✕</button>
            </div>
            <div class="drawer__body">
                <div v-if="!cart.items.length" class="cart-empty">
                    <h3 class="cart-empty__title">Your bag is currently empty.</h3>
                    <p class="cart-empty__text">
                        Explore seasonal sun-dried apricots, mountain walnuts, mulberries, sour cherries, and linen gift boxes from Skardu.
                    </p>
                    <Link href="/shop" class="btn btn--outline" @click="closeDrawers">Shop All Harvests</Link>
                </div>

                <div v-else>
                    <div v-for="item in cart.items" :key="item.variant_id" class="cart-item">
                        <Link :href="`/products/${item.slug}`" @click="closeDrawers">
                            <img class="cart-item__img" :src="item.image" :alt="item.name" />
                        </Link>
                        <div>
                            <div class="cart-item__top">
                                <div>
                                    <Link :href="`/products/${item.slug}`" class="cart-item__name" @click="closeDrawers">{{ item.name }}</Link>
                                    <div class="cart-item__variant">{{ item.weight }} · {{ item.origin }}</div>
                                </div>
                                <button type="button" class="cart-item__remove" @click="removeItem(item.variant_id)">Remove</button>
                            </div>
                            <div class="cart-item__bottom">
                                <div class="qty-control">
                                    <button type="button" class="qty-control__btn" @click="updateQty(item.variant_id, item.quantity - 1)" aria-label="Decrease quantity">−</button>
                                    <span class="qty-control__val tabular-nums">{{ item.quantity }}</span>
                                    <button type="button" class="qty-control__btn" @click="updateQty(item.variant_id, item.quantity + 1)" aria-label="Increase quantity">+</button>
                                </div>
                                <span class="cart-item__price tabular-nums">{{ formatPKR(item.line_total) }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div v-if="cart.items.length" class="drawer__footer">
                <div class="cart-summary__row">
                    <span class="cart-summary__label">Subtotal</span>
                    <span class="cart-summary__total tabular-nums">{{ formatPKR(cart.subtotal) }}</span>
                </div>
                <p class="cart-summary__note">
                    <template v-if="remainingFreeShipping > 0">
                        Add {{ formatPKR(remainingFreeShipping) }} more for complimentary Pakistan delivery. COD &amp; Bank Transfer / IBFT available at checkout.
                    </template>
                    <template v-else>
                        Your order qualifies for complimentary nationwide Pakistan delivery.
                    </template>
                </p>
                <div style="display: grid; gap: 0.65rem;">
                    <Link href="/checkout" class="btn btn--primary cart-summary__cta" @click="closeDrawers">Proceed to Checkout</Link>
                    <Link href="/cart" class="btn btn--outline cart-summary__cta" @click="closeDrawers">View Full Bag</Link>
                </div>
            </div>
        </aside>

        <!-- Mobile Navigation Drawer -->
        <aside
            class="drawer drawer--left"
            :class="{ 'is-open': activeDrawer === 'mobile' }"
            role="dialog"
            aria-modal="true"
            aria-labelledby="mobile-nav-title"
            :aria-hidden="activeDrawer !== 'mobile'"
        >
            <div class="drawer__header">
                <h2 class="drawer__title" id="mobile-nav-title">Menu</h2>
                <button type="button" class="drawer__close" @click="closeDrawers" aria-label="Close navigation menu">Close ✕</button>
            </div>
            <div class="drawer__body">
                <nav aria-label="Mobile menu">
                    <div class="mobile-nav-group-label">Harvest Shop</div>
                    <ul class="mobile-nav-list">
                        <li><Link href="/shop" class="mobile-nav-list__link" @click="closeDrawers"><span>Shop All Harvests</span><span>→</span></Link></li>
                        <li><Link href="/collections/dried-apricots" class="mobile-nav-list__link" @click="closeDrawers"><span>Dried Apricots</span><span>→</span></Link></li>
                        <li><Link href="/collections/walnuts" class="mobile-nav-list__link" @click="closeDrawers"><span>Mountain Walnuts</span><span>→</span></Link></li>
                        <li><Link href="/collections/dried-mulberries" class="mobile-nav-list__link" @click="closeDrawers"><span>Dried Mulberries</span><span>→</span></Link></li>
                        <li><Link href="/collections/dried-cherries" class="mobile-nav-list__link" @click="closeDrawers"><span>Dried Cherries</span><span>→</span></Link></li>
                        <li><Link href="/gifts" class="mobile-nav-list__link" @click="closeDrawers"><span>Gift Collections</span><span>→</span></Link></li>
                    </ul>

                    <div class="mobile-nav-group-label" style="margin-top: 1.5rem;">The House &amp; Care</div>
                    <ul class="mobile-nav-list">
                        <li><Link href="/our-origin" class="mobile-nav-list__link" @click="closeDrawers"><span>Our Origin · Skardu</span><span>→</span></Link></li>
                        <li><Link href="/our-process" class="mobile-nav-list__link" @click="closeDrawers"><span>Our Process</span><span>→</span></Link></li>
                        <li><Link href="/our-story" class="mobile-nav-list__link" @click="closeDrawers"><span>Our Story</span><span>→</span></Link></li>
                        <li><Link href="/quality-sourcing" class="mobile-nav-list__link" @click="closeDrawers"><span>Quality &amp; Sourcing</span><span>→</span></Link></li>
                        <li><Link href="/wholesale" class="mobile-nav-list__link" @click="closeDrawers"><span>Wholesale &amp; Trade</span><span>→</span></Link></li>
                        <li><Link href="/faqs" class="mobile-nav-list__link" @click="closeDrawers"><span>Frequently Asked Questions</span><span>→</span></Link></li>
                        <li><Link href="/shipping-returns" class="mobile-nav-list__link" @click="closeDrawers"><span>Shipping &amp; Returns</span><span>→</span></Link></li>
                        <li><Link href="/contact" class="mobile-nav-list__link" @click="closeDrawers"><span>Contact Us</span><span>→</span></Link></li>
                    </ul>
                </nav>
            </div>
            <div class="drawer__footer" style="display: grid; grid-template-columns: 1fr 1fr; gap: 0.65rem;">
                <Link href="/account" class="btn btn--outline" style="width: 100%; padding-inline: 0.75rem;" @click="closeDrawers">
                    {{ authUser ? 'My Account' : 'Sign In' }}
                </Link>
                <button type="button" class="btn btn--primary" style="width: 100%; padding-inline: 0.75rem;" @click="openDrawer('cart')">
                    Bag ({{ cart.count }})
                </button>
            </div>
        </aside>

        <!-- Toast Feedback (Non-intrusive with optional View Bag button) -->
        <div
            class="toast-notice"
            :class="{ 'is-visible': Boolean(toastMessage) }"
            role="status"
            aria-live="polite"
            style="display: inline-flex; align-items: center; gap: 1.15rem;"
        >
            <span>{{ toastMessage }}</span>
            <button
                v-if="cart.count > 0 && toastMessage.toLowerCase().includes('bag')"
                type="button"
                style="color: var(--color-cream); border-bottom: 1px solid rgba(247,245,240,0.65); padding-bottom: 1px; font-size: 0.7rem; letter-spacing: 0.14em; text-transform: uppercase; white-space: nowrap; flex-shrink: 0;"
                @click="toastMessage = ''; openDrawer('cart')"
            >
                View Bag ({{ cart.count }}) →
            </button>
        </div>
    </div>
</template>
