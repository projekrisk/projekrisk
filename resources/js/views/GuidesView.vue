<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import SiteHeader from '../components/SiteHeader.vue';
import {
    addCartItem,
    isInCart,
    removeCartItem,
    shopStore,
    toggleWishlistItem,
} from '../stores/shop';

const brandName = ref('Projekrisk');
const whatsappNumber = ref('6281234567890');
const acceptCustomOrders = ref(true);

const guides = ref([]);
const filterProducts = ref([]);
const allProducts = ref([]);
const selectedProductSlug = ref('');
const searchQuery = ref('');
const loading = ref(true);

const showCartModal = ref(false);
const showWishlistModal = ref(false);
const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;
let searchDebounce = null;

const currentYear = new Date().getFullYear();
const wishlistItems = computed(() =>
    allProducts.value.filter((p) => shopStore.wishlistCodes.includes(p.code))
);

function showToast(msg) {
    toastMessage.value = msg;
    toastVisible.value = true;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 2500);
}

function onAddToCart(item) {
    const added = addCartItem(item);
    showToast(added ? `${item.name} ditambahkan ke keranjang` : `${item.name} sudah ada di keranjang`);
}

function onToggleWishlist(item) {
    const added = toggleWishlistItem(item);
    showToast(added ? `${item.name} ditambahkan ke wishlist` : `${item.name} dihapus dari wishlist`);
}

function checkoutCart() {
    if (shopStore.cart.length === 0) return;
    const listText = shopStore.cart.map((i, n) => `${n + 1}. ${i.name} (${i.price} x${i.qty})`).join('\n');
    showCartModal.value = false;
    showToast('Membuka WhatsApp...');
    setTimeout(() => {
        window.open(
            `https://wa.me/${whatsappNumber.value}?text=${encodeURIComponent(`Halo tim ${brandName.value}, saya ingin memesan:\n${listText}`)}`,
            '_blank'
        );
    }, 250);
}

async function loadMeta() {
    try {
        const res = await fetch('/api/home');
        if (!res.ok) return;
        const data = await res.json();
        allProducts.value = data.products || [];
        if (data.settings) {
            brandName.value = data.settings.brandName || 'Projekrisk';
            whatsappNumber.value = data.settings.whatsappNumber || '6281234567890';
            acceptCustomOrders.value = data.settings.acceptCustomOrders ?? true;
        }
    } catch {

    }
}

async function fetchGuides() {
    loading.value = true;
    try {
        const params = new URLSearchParams();
        if (selectedProductSlug.value) params.set('produk', selectedProductSlug.value);
        if (searchQuery.value.trim()) params.set('q', searchQuery.value.trim());

        const res = await fetch(`/api/guides?${params.toString()}`);
        if (!res.ok) return;
        const data = await res.json();
        guides.value = data.guides || [];
        filterProducts.value = data.products || [];
    } catch {

    } finally {
        loading.value = false;
    }
}

watch(selectedProductSlug, () => {
    fetchGuides();
});

watch(searchQuery, () => {
    if (searchDebounce) clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        fetchGuides();
    }, 220);
});

onMounted(() => {
    loadMeta();
    fetchGuides();
});
</script>

<template>
    <div class="pb-20 md:pb-0 min-h-screen bg-canvas dark:bg-forestDeep text-pine dark:text-gray-100 flex flex-col transition-colors duration-200">
        <SiteHeader
            v-model:search-query="searchQuery"
            :brand-name="brandName"
            :accept-custom-orders="acceptCustomOrders"
            @open-cart="showCartModal = true"
            @open-wishlist="showWishlistModal = true"
        />

        <section class="w-full bg-forest text-white border-b border-white/10">
            <div class="max-w-[1000px] mx-auto px-5 sm:px-8 py-10 sm:py-12">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-white/60 mb-3">
                    <router-link to="/" class="hover:text-amberAccent transition">Beranda</router-link>
                    <span>/</span>
                    <span class="text-white">Panduan</span>
                </nav>
                <h1 class="font-serif text-3xl sm:text-5xl text-white leading-tight mb-2">
                    Panduan Penggunaan
                </h1>
                <p class="text-sm sm:text-base text-white/70 max-w-xl leading-relaxed">
                    Dokumentasi dan langkah praktis penggunaan untuk setiap aplikasi {{ brandName }}.
                </p>
            </div>
        </section>

        <main class="flex-1 max-w-[1000px] w-full mx-auto px-5 sm:px-8 py-10 sm:py-12 space-y-6">

            <div v-if="filterProducts.length > 0" class="flex flex-wrap gap-2">
                <button
                    type="button"
                    @click="selectedProductSlug = ''"
                    :class="[
                        'px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition',
                        selectedProductSlug === ''
                            ? 'bg-forest dark:bg-amberAccent text-white'
                            : 'bg-soft dark:bg-forest border border-line dark:border-white/15 text-muted dark:text-white/75 hover:border-amberAccent'
                    ]"
                >
                    Semua Produk
                </button>
                <button
                    v-for="prod in filterProducts"
                    :key="prod.id"
                    type="button"
                    @click="selectedProductSlug = prod.slug"
                    :class="[
                        'px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition',
                        selectedProductSlug === prod.slug
                            ? 'bg-forest dark:bg-amberAccent text-white'
                            : 'bg-soft dark:bg-forest border border-line dark:border-white/15 text-muted dark:text-white/75 hover:border-amberAccent'
                    ]"
                >
                    {{ prod.name }}
                </button>
            </div>

            <div v-if="loading" class="py-16 text-center text-sm text-muted dark:text-white/60">
                Memuat panduan...
            </div>

            <div v-else-if="guides.length === 0" class="py-16 text-center text-sm text-muted dark:text-white/60">
                Belum ada panduan yang tersedia untuk pilihan ini.
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4 sm:gap-5">
                <article
                    v-for="g in guides"
                    :key="g.id"
                    class="bg-soft/70 dark:bg-forest border border-line dark:border-white/10 rounded-lg p-5 sm:p-6 flex flex-col justify-between gap-4 hover:border-amberAccent/60 transition"
                >
                    <div class="space-y-3">
                        <router-link
                            :to="`/produk/${g.product.slug}`"
                            class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full bg-white dark:bg-white/10 border border-line dark:border-white/15 text-xs font-medium text-pine dark:text-white hover:border-amberAccent transition"
                        >
                            <img :src="g.product.thumbnail" :alt="g.product.name" class="w-4 h-4 rounded-full object-cover" />
                            <span>{{ g.product.name }}</span>
                        </router-link>

                        <router-link :to="`/panduan/${g.slug}`" class="block group">
                            <h2 class="font-serif text-xl text-pine dark:text-white group-hover:text-amberAccent transition leading-snug">
                                {{ g.title }}
                            </h2>
                        </router-link>

                        <p v-if="g.summary" class="text-xs sm:text-sm text-muted dark:text-white/70 leading-relaxed">
                            {{ g.summary }}
                        </p>
                    </div>

                    <div class="pt-3 border-t border-line dark:border-white/10 flex items-center justify-between text-xs sm:text-sm">
                        <router-link :to="`/panduan/${g.slug}`" class="font-semibold text-amberAccent hover:underline">
                            Baca Panduan &rarr;
                        </router-link>
                        <router-link :to="`/produk/${g.product.slug}`" class="text-muted dark:text-white/60 hover:text-pine dark:hover:text-white transition">
                            Lihat Produk
                        </router-link>
                    </div>
                </article>
            </div>
        </main>

        <footer class="border-t border-line dark:border-white/10 py-8 bg-white dark:bg-forest">
            <div class="max-w-[1000px] mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-muted dark:text-white/60">
                <div class="flex items-center gap-3">
                    <span class="font-serif text-lg text-pine dark:text-white">{{ brandName }}<span class="text-amberAccent">.</span></span>
                    <span>&copy; {{ currentYear }}</span>
                </div>
                <nav class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">
                    <router-link to="/layanan" class="hover:text-amberAccent transition">Layanan</router-link>
                    <router-link to="/panduan" class="hover:text-amberAccent transition">Panduan</router-link>
                    <router-link to="/kontak" class="hover:text-amberAccent transition">Kontak</router-link>
                    <router-link to="/privasi" class="hover:text-amberAccent transition">Privasi</router-link>
                    <router-link to="/ketentuan" class="hover:text-amberAccent transition">Ketentuan</router-link>
                </nav>
            </div>
        </footer>

        <div v-if="showCartModal" @click.self="showCartModal = false" class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full max-w-md max-h-[90vh] flex flex-col p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden shrink-0"></div>
                <button type="button" @click="showCartModal = false" aria-label="Tutup keranjang" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Keranjang Belanja</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-4">Daftar aplikasi yang ingin Anda pesan.</p>
                <div class="flex-1 overflow-y-auto divide-y divide-line dark:divide-white/10 border-y border-line dark:border-white/10 py-1 mb-4">
                    <p v-if="shopStore.cart.length === 0" class="py-8 text-center text-sm text-muted dark:text-white/60">Keranjang Anda masih kosong.</p>
                    <div v-for="(item, idx) in shopStore.cart" :key="item.code" class="py-3 flex items-center gap-3">
                        <img :src="item.thumbnail" :alt="item.name" class="w-12 h-12 rounded-lg object-cover border border-line dark:border-white/10 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-pine dark:text-white truncate">{{ item.name }}</p>
                            <p class="text-xs text-muted dark:text-white/60">{{ item.price }} &times; {{ item.qty }}</p>
                        </div>
                        <button type="button" @click="removeCartItem(idx)" title="Hapus dari keranjang" aria-label="Hapus dari keranjang" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                        </button>
                    </div>
                </div>
                <button type="button" :disabled="shopStore.cart.length === 0" @click="checkoutCart" class="w-full py-3 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition disabled:opacity-50">
                    Pesan Semua via WhatsApp &rarr;
                </button>
            </div>
        </div>

        <div v-if="showWishlistModal" @click.self="showWishlistModal = false" class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full max-w-md max-h-[90vh] flex flex-col p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden shrink-0"></div>
                <button type="button" @click="showWishlistModal = false" aria-label="Tutup wishlist" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Wishlist Produk</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-4">Produk yang Anda tandai dengan ikon hati.</p>
                <div class="flex-1 overflow-y-auto divide-y divide-line dark:divide-white/10 border-y border-line dark:border-white/10 py-1">
                    <p v-if="wishlistItems.length === 0" class="py-8 text-center text-sm text-muted dark:text-white/60">Belum ada produk di wishlist.</p>
                    <div v-for="item in wishlistItems" :key="item.code" class="py-3 flex items-center gap-3">
                        <img :src="item.thumbnail" :alt="item.name" class="w-12 h-12 rounded-lg object-cover border border-line dark:border-white/10 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <router-link :to="`/produk/${item.slug}`" @click="showWishlistModal = false" class="font-serif text-sm text-pine dark:text-white hover:text-amberAccent truncate block">{{ item.name }}</router-link>
                            <p class="text-xs font-semibold text-muted dark:text-white/60">{{ item.price }}</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button v-if="item.price !== 'Tanya Harga'" type="button" :disabled="isInCart(item.code)" @click="onAddToCart(item)" :class="['px-2.5 py-1 rounded-lg text-xs font-medium transition', isInCart(item.code) ? 'bg-preorderGreen/20 text-preorderGreen cursor-not-allowed' : 'bg-amberAccent text-white hover:bg-amber-600']">
                                {{ isInCart(item.code) ? 'Di Keranjang' : '+ Keranjang' }}
                            </button>
                            <button type="button" @click="onToggleWishlist(item)" title="Hapus dari wishlist" aria-label="Hapus dari wishlist" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div id="toast" :class="['fixed bottom-20 md:bottom-6 right-5 z-50 bg-pine dark:bg-amberAccent text-white px-4 py-2.5 rounded-lg text-sm font-medium shadow-lg', toastVisible ? '' : 'hidden']">
            <span>{{ toastMessage }}</span>
        </div>
    </div>
</template>
