<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import SiteHeader from '../components/SiteHeader.vue';
import { createDashboardOrder } from '../stores/orderCheckout';
import {
    addCartItem,
    isInCart,
    isInWishlist,
    removeCartItem,
    shopStore,
    toggleWishlistItem,
    totalCartCount,
    totalWishlistCount,
} from '../stores/shop';

const route = useRoute();
const router = useRouter();

const whatsappNumber = ref('6281234567890');
const brandName = ref('Projekrisk');
const acceptCustomOrders = ref(true);

const onlineServices = ref([]);
const products = ref([]);
const reviews = ref([]);
const faqs = ref([]);
const dataVersion = ref('1');

let channel = null;
let pollTimer = null;

const searchQuery = ref('');
const cart = computed(() => shopStore.cart);

const showCartModal = ref(false);
const showWishlistModal = ref(false);
const showOrderModal = ref(false);
const showPreviewModal = ref(false);

const openFaqIndex = ref(null);

const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;

const orderModalForm = reactive({
    produk: '',
    nama: '',
});

const consultForm = reactive({
    nama: '',
    instansi: '',
    wa: '',
    produkPilihan: '',
    detail: '',
});

const previewState = reactive({
    title: 'Preview Produk',
    subtitle: 'Tampilan antarmuka aplikasi',
    slides: [],
    index: 0,
});

const currentYear = new Date().getFullYear();

const filteredProducts = computed(() => {
    const q = searchQuery.value.trim().toLowerCase();
    if (!q) return products.value;
    return products.value.filter(
        (p) => p.name.toLowerCase().includes(q) || p.tagline.toLowerCase().includes(q)
    );
});

const totalCart = totalCartCount;
const totalWishlist = totalWishlistCount;
const wishlistItems = computed(() => products.value.filter((p) => shopStore.wishlistCodes.includes(p.code)));

const modalTemplateText = computed(() => {
    const nama = orderModalForm.nama.trim() || '[Nama Anda]';
    return `Halo tim ${brandName.value}, saya ${nama}. Saya tertarik untuk menggunakan ${orderModalForm.produk}. Mohon informasi detailnya. Terima kasih.`;
});

function onFaqEnter(el) {
    el.style.height = '0';
    el.style.opacity = '0';
    el.style.overflow = 'hidden';
    el.style.transition = 'height 0.28s cubic-bezier(0.25, 0.8, 0.25, 1), opacity 0.22s ease';
    requestAnimationFrame(() => {
        el.style.height = `${el.scrollHeight}px`;
        el.style.opacity = '1';
    });
}

function onFaqAfterEnter(el) {
    el.style.height = '';
    el.style.overflow = '';
    el.style.transition = '';
}

function onFaqLeave(el) {
    el.style.height = `${el.scrollHeight}px`;
    el.style.opacity = '1';
    el.style.overflow = 'hidden';
    el.style.transition = 'height 0.24s cubic-bezier(0.25, 0.8, 0.25, 1), opacity 0.18s ease';
    requestAnimationFrame(() => {
        el.style.height = '0';
        el.style.opacity = '0';
    });
}

function showToast(msg) {
    toastMessage.value = msg;
    toastVisible.value = true;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 2500);
}

function toggleTheme() {
    document.documentElement.classList.toggle('dark');
    isDark.value = document.documentElement.classList.contains('dark');
}

function toggleWishlist(product) {
    const added = toggleWishlistItem(product);
    showToast(added ? `${product.name} ditambahkan ke wishlist` : `${product.name} dihapus dari wishlist`);
}

function addToCart(product) {
    const added = addCartItem(product);
    if (added) {
        showToast(`${product.name} ditambahkan ke keranjang`);
    } else {
        showToast(`${product.name} sudah ada di keranjang`);
    }
}

function removeFromCart(index) {
    removeCartItem(index);
}

async function recordPublicOrder(client, product, price = 'Konsultasi', notes = '') {
    try {
        await fetch('/api/orders', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ client, product, price, notes }),
        });
        if (channel) {
            channel.postMessage({ type: 'order-created', at: Date.now() });
        }
    } catch {

    }
}

async function checkoutCart() {
    if (cart.value.length === 0) return;
    const listText = cart.value.map((i, n) => `${n + 1}. ${i.name} (${i.price} x${i.qty})`).join('\n');
    const summaryProduct = cart.value.map((i) => `${i.name} x${i.qty}`).join(', ');
    showCartModal.value = false;
    await createDashboardOrder({
        router,
        showToast,
        product: summaryProduct,
        price: cart.value[0]?.price || 'Konsultasi',
        notes: listText,
        clearCart: true,
    });
}

function openOrderModal(name) {
    orderModalForm.produk = name;
    orderModalForm.nama = '';
    showOrderModal.value = true;
}

async function submitOrderModal() {
    const msg = modalTemplateText.value;
    showOrderModal.value = false;
    await createDashboardOrder({
        router,
        showToast,
        product: orderModalForm.produk,
        price: 'Berlangganan',
        notes: msg,
        clientOverride: orderModalForm.nama.trim(),
    });
}

async function submitConsultForm() {
    const clientLabel = consultForm.instansi ? `${consultForm.nama} (${consultForm.instansi})` : consultForm.nama;
    await createDashboardOrder({
        router,
        showToast,
        product: consultForm.produkPilihan || 'Aplikasi Kustom',
        price: 'Konsultasi',
        notes: `WA: ${consultForm.wa}\n${consultForm.detail}`,
        clientOverride: clientLabel,
    });
}

function openPreviewModal(p) {
    previewState.slides = Array.isArray(p.preview) && p.preview.length > 0 ? p.preview : [p.thumbnail];
    previewState.index = 0;
    previewState.title = p.name;
    previewState.subtitle = p.tagline;
    showPreviewModal.value = true;
}

function prevSlide() {
    if (previewState.slides.length <= 1) return;
    previewState.index = (previewState.index - 1 + previewState.slides.length) % previewState.slides.length;
}

function nextSlide() {
    if (previewState.slides.length <= 1) return;
    previewState.index = (previewState.index + 1) % previewState.slides.length;
}

function resetSearch() {
    searchQuery.value = '';
}

function toggleFaq(idx) {
    openFaqIndex.value = openFaqIndex.value === idx ? null : idx;
}

function onThumbnailError(e, name) {
    e.target.src = `https://placehold.co/500x500/F5F5F4/111827?text=${encodeURIComponent(name)}`;
}

function onPreviewError(e) {
    e.target.src = 'https://placehold.co/960x540/F5F5F4/111827?text=Preview+Produk';
}

async function loadHomeData() {
    try {
        const res = await fetch('/api/home');
        if (!res.ok) return;
        const data = await res.json();
        dataVersion.value = data.version || '1';
        products.value = data.products || [];
        onlineServices.value = data.onlineServices || [];
        reviews.value = data.reviews || [];
        faqs.value = data.faqs || [];
        if (data.settings) {
            brandName.value = data.settings.brandName || 'Projekrisk';
            whatsappNumber.value = data.settings.whatsappNumber || '6281234567890';
            acceptCustomOrders.value = data.settings.acceptCustomOrders ?? true;
        }
    } catch {

    }
}

async function checkSyncVersion() {
    try {
        const res = await fetch('/api/sync-version');
        if (!res.ok) return;
        const data = await res.json();
        if (data.version && data.version !== dataVersion.value) {
            await loadHomeData();
        }
    } catch {

    }
}

function onVisibilityChange() {
    if (document.visibilityState === 'visible') {
        checkSyncVersion();
    }
}

onMounted(() => {
    if (typeof route.query.q === 'string') {
        searchQuery.value = route.query.q;
    }
    document.addEventListener('visibilitychange', onVisibilityChange);
    loadHomeData();

    if (typeof BroadcastChannel !== 'undefined') {
        channel = new BroadcastChannel('projekrisk-realtime');
        channel.onmessage = () => {
            loadHomeData();
        };
    }

    pollTimer = setInterval(checkSyncVersion, 2500);
});

onUnmounted(() => {
    document.removeEventListener('visibilitychange', onVisibilityChange);
    if (channel) channel.close();
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <div class="pb-20 md:pb-0 min-h-screen bg-canvas dark:bg-forestDeep text-pine dark:text-gray-100 transition-colors duration-200">
        <SiteHeader
            v-model:search-query="searchQuery"
            :brand-name="brandName"
            :accept-custom-orders="acceptCustomOrders"
            @open-cart="showCartModal = true"
            @open-wishlist="showWishlistModal = true"
        />

        <section class="w-full bg-forest text-white border-b border-white/10">
            <div class="max-w-[1000px] mx-auto px-5 sm:px-8 pt-12 pb-12 sm:pt-16 sm:pb-16">
                <div class="max-w-3xl">
                    <h1 class="font-serif text-4xl sm:text-6xl leading-[1.08] tracking-tight text-white mb-5">
                        Sistem kerja yang rapi, mengikuti cara tim Anda bekerja.
                    </h1>
                    <p class="text-base text-white/70 leading-relaxed max-w-xl mb-7">
                        Aplikasi siap pakai maupun kustom lintas perangkat—jelas perannya, nyaman dipakai sehari-hari, tanpa fitur berlebihan.
                    </p>
                    <div class="flex flex-wrap items-center gap-4 text-sm font-semibold">
                        <a href="#produk" class="px-6 py-3 rounded-lg bg-amberAccent hover:bg-amber-600 text-white transition">
                            Lihat Katalog
                        </a>
                        <router-link v-if="acceptCustomOrders" to="/kontak" class="px-6 py-3 rounded-lg border border-white/25 text-white hover:border-amberAccent hover:text-amberAccent transition">
                            Pesan Kustom &rarr;
                        </router-link>
                    </div>
                </div>
            </div>
        </section>

        <section id="produk" class="max-w-[1000px] mx-auto px-5 sm:px-8 py-10 sm:py-12 border-t border-line dark:border-white/10">
            <div class="flex items-start justify-between gap-4 mb-7">
                <div>
                    <h2 class="font-serif text-3xl sm:text-4xl text-pine dark:text-white">Katalog Produk</h2>
                    <p class="text-sm text-muted dark:text-white/70 mt-1.5">
                        Pilih aplikasi siap pakai atau sesuaikan dengan alur kerja tim Anda.
                    </p>
                </div>
                <router-link to="/produk" class="shrink-0 text-sm font-semibold text-amberAccent hover:underline mt-2 whitespace-nowrap">
                    Semua Produk &rarr;
                </router-link>
            </div>

            <div id="product-list" class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <div
                    v-if="filteredProducts.length === 0"
                    class="col-span-full py-12 text-center text-sm text-muted dark:text-white/60"
                >
                    Tidak ada produk yang cocok dengan pencarian "{{ searchQuery }}".
                </div>

                <article v-for="p in filteredProducts" :key="p.code" class="group flex flex-col">
                    <div class="relative aspect-square w-full overflow-hidden rounded-lg border border-line dark:border-white/10 bg-soft dark:bg-white/5 mb-3">
                        <router-link :to="`/produk/${p.slug}`" class="w-full h-full block focus:outline-none">
                            <img
                                :src="p.thumbnail"
                                :alt="p.name"
                                loading="lazy"
                                decoding="async"
                                @error="onThumbnailError($event, p.name)"
                                class="w-full h-full object-cover group-hover:scale-105 transition duration-300"
                            />
                        </router-link>

                        <span
                            v-if="p.badge"
                            :class="[
                                'absolute top-2.5 left-2.5 px-2.5 py-1 rounded-full text-[10px] font-bold tracking-wide uppercase text-white',
                                p.badge === 'PRE-ORDER' ? 'bg-preorderGreen' : 'bg-latestBrown'
                            ]"
                        >
                            {{ p.badge }}
                        </span>

                        <button
                            type="button"
                            @click.stop="toggleWishlist(p)"
                            aria-label="Favorit"
                            :class="[
                                'absolute top-2.5 right-2.5 w-8 h-8 rounded-full bg-white shadow-sm flex items-center justify-center transition hover:scale-105',
                                isInWishlist(p.code) ? 'text-rose-500' : 'text-pine'
                            ]"
                        >
                            <svg class="w-4 h-4" :fill="isInWishlist(p.code) ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                            </svg>
                        </button>
                    </div>

                    <router-link :to="`/produk/${p.slug}`" class="text-left focus:outline-none mb-2 block">
                        <h3 class="font-serif font-normal text-base sm:text-[17px] text-pine dark:text-white group-hover:text-amberAccent transition leading-snug line-clamp-2">
                            {{ p.name }}
                        </h3>
                    </router-link>

                    <div class="mt-auto flex items-end justify-between gap-2 pt-0.5">
                        <div class="min-w-0">
                            <p v-if="p.originalPrice" class="text-[11px] sm:text-xs text-muted dark:text-white/50 line-through leading-tight">
                                {{ p.originalPrice }}
                            </p>
                            <p
                                :class="[
                                    'text-sm sm:text-[15px] font-bold leading-tight',
                                    p.price === 'Tanya Harga' ? 'text-latestBrown dark:text-amberAccent' : 'text-pine dark:text-white'
                                ]"
                            >
                                {{ p.price }}
                                <span v-if="p.durationLabel" class="text-[11px] font-normal text-muted dark:text-white/60">
                                    / {{ p.durationLabel }}
                                </span>
                            </p>
                        </div>

                        <button
                            v-if="p.price !== 'Tanya Harga'"
                            type="button"
                            :disabled="isInCart(p.code)"
                            @click.stop="addToCart(p)"
                            :title="isInCart(p.code) ? 'Sudah di keranjang' : `Tambah ${p.name} ke keranjang`"
                            :aria-label="isInCart(p.code) ? 'Sudah di keranjang' : `Tambah ${p.name} ke keranjang`"
                            :class="[
                                'relative w-10 h-10 rounded-full border flex items-center justify-center shrink-0 transition',
                                isInCart(p.code)
                                    ? 'border-preorderGreen/50 bg-preorderGreen/15 text-preorderGreen cursor-not-allowed'
                                    : 'border-line dark:border-white/15 bg-white dark:bg-white/5 text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent'
                            ]"
                        >
                            <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6 8h12l1 11H5L6 8z" />
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 8a3 3 0 0 1 6 0" />
                            </svg>
                            <span
                                :class="[
                                    'absolute -top-0.5 -right-0.5 w-4 h-4 rounded-full text-white border-2 border-white dark:border-forest flex items-center justify-center',
                                    isInCart(p.code) ? 'bg-preorderGreen' : 'bg-latestBrown'
                                ]"
                            >
                                <svg v-if="isInCart(p.code)" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                </svg>
                                <svg v-else class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                                </svg>
                            </span>
                        </button>
                    </div>
                </article>
            </div>
        </section>

        <section id="layanan" class="max-w-[1000px] mx-auto px-5 sm:px-8 py-12 sm:py-16 border-t border-line dark:border-white/10">
            <div class="flex items-start justify-between gap-4 mb-7">
                <div>
                    <h2 class="font-serif text-3xl sm:text-4xl text-pine dark:text-white">Layanan Online</h2>
                    <p class="text-sm text-muted dark:text-white/70 mt-1.5">
                        Alat dan aplikasi berbasis web yang bisa langsung digunakan, tersedia versi gratis maupun berlangganan.
                    </p>
                </div>
                <router-link to="/layanan" class="shrink-0 text-sm font-semibold text-amberAccent hover:underline mt-2 whitespace-nowrap">
                    Semua Layanan &rarr;
                </router-link>
            </div>

            <div id="online-services" class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div
                    v-for="s in onlineServices"
                    :key="s.id || s.name"
                    class="bg-soft dark:bg-forest border border-line dark:border-white/10 rounded-lg p-4 sm:p-5 flex flex-col justify-between gap-4"
                >
                    <div class="space-y-2">
                        <div class="flex flex-col items-start gap-1.5">
                            <h3 class="font-serif text-lg sm:text-xl text-pine dark:text-white leading-tight">{{ s.name }}</h3>
                            <span
                                :class="[
                                    'px-2.5 py-0.5 rounded-full text-[12px] leading-tight font-medium',
                                    s.type === 'Gratis'
                                        ? 'bg-white dark:bg-white/10 text-pine dark:text-white border border-line dark:border-white/15'
                                        : 'bg-amberAccent text-white'
                                ]"
                            >
                                {{ s.type }}
                            </span>
                        </div>
                        <p class="text-xs sm:text-sm text-muted dark:text-white/70 leading-relaxed">{{ s.tagline }}</p>
                    </div>
                    <div class="pt-3 border-t border-line dark:border-white/10">
                        <a
                            v-if="s.type === 'Gratis'"
                            :href="s.url || '#'"
                            class="block w-full text-center px-3 py-2 rounded-lg border border-pine dark:border-white/25 text-pine dark:text-white hover:bg-pine hover:text-white dark:hover:bg-white dark:hover:text-pine text-xs sm:text-sm font-medium transition"
                        >
                            {{ s.actionLabel || 'Coba Sekarang' }} &rarr;
                        </a>
                        <button
                            v-else
                            type="button"
                            @click="openOrderModal(`${s.name} (Langganan Online)`)"
                            class="block w-full text-center px-3 py-2 rounded-lg bg-pine dark:bg-amberAccent hover:bg-amberAccent dark:hover:bg-amber-600 text-white text-xs sm:text-sm font-medium transition"
                        >
                            {{ s.actionLabel || 'Coba Sekarang' }} &rarr;
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <section id="ulasan" class="max-w-[1000px] mx-auto px-5 sm:px-8 py-14 sm:py-18 border-t border-line dark:border-white/10">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mb-8">
                <div>
                    <h2 class="font-serif text-3xl sm:text-4xl text-pine dark:text-white">Ulasan Pelanggan</h2>
                    <p class="text-sm text-muted dark:text-white/70 mt-1.5">
                        Cerita singkat dari tim dan instansi yang telah menggunakan solusi kami.
                    </p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 sm:gap-5">
                <article
                    v-for="r in reviews"
                    :key="r.id || r.author_name"
                    class="bg-soft/70 dark:bg-forest border border-line dark:border-white/10 rounded-lg p-5 sm:p-6 flex flex-col justify-between gap-5"
                >
                    <div>
                        <div class="flex items-center gap-1 text-amberAccent mb-3" :aria-label="`Rating ${r.rating} dari 5`">
                            <svg v-for="n in r.rating" :key="n" class="w-4 h-4 fill-current" viewBox="0 0 20 20">
                                <path d="M10 15l-5.878 3.09 1.123-6.545L.49 6.91l6.572-.955L10 0l2.938 5.955 6.572.955-4.755 4.635 1.123 6.545z" />
                            </svg>
                        </div>
                        <p class="text-sm text-pine dark:text-white/85 leading-relaxed">
                            &ldquo;{{ r.content }}&rdquo;
                        </p>
                    </div>
                    <div class="pt-4 border-t border-line dark:border-white/10">
                        <p class="text-sm font-semibold text-pine dark:text-white">{{ r.author_name }}</p>
                        <p class="text-xs text-muted dark:text-white/60">{{ r.author_role }}</p>
                        <router-link
                            v-if="r.productName && r.productSlug"
                            :to="`/produk/${r.productSlug}`"
                            class="inline-block mt-1 text-[11px] font-medium text-amberAccent hover:underline"
                        >
                            {{ r.productName }}
                        </router-link>
                    </div>
                </article>
            </div>
        </section>

        <section id="faq" class="bg-soft/60 dark:bg-forest/35 border-t border-line dark:border-white/10 py-14 sm:py-18">
            <div class="max-w-[1000px] mx-auto px-5 sm:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12">
                    <div class="lg:col-span-4">
                        <h2 class="font-serif text-3xl sm:text-4xl text-pine dark:text-white mb-3">Pertanyaan Umum</h2>
                        <p class="text-sm text-muted dark:text-white/70 leading-relaxed">
                            Jawaban singkat seputar pemesanan, kustomisasi, dan penggunaan layanan online kami.
                        </p>
                    </div>

                    <div id="faq-list" class="lg:col-span-8 bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg divide-y divide-line dark:divide-white/10 overflow-hidden">
                        <div
                            v-for="(f, idx) in faqs"
                            :key="f.id || idx"
                        >
                            <button
                                type="button"
                                @click="toggleFaq(idx)"
                                class="w-full px-5 sm:px-6 py-4 flex items-center justify-between gap-4 text-left hover:bg-soft/50 dark:hover:bg-white/5 transition"
                            >
                                <span class="font-medium text-sm sm:text-base text-pine dark:text-white">{{ f.question }}</span>
                                <span :class="['text-xl text-muted dark:text-white/60 leading-none transition-transform duration-200 shrink-0', openFaqIndex === idx ? 'rotate-45 text-amberAccent' : '']">+</span>
                            </button>
                            <transition
                                :css="false"
                                @enter="onFaqEnter"
                                @after-enter="onFaqAfterEnter"
                                @leave="onFaqLeave"
                            >
                                <div
                                    v-if="openFaqIndex === idx"
                                    class="px-5 sm:px-6 pb-5 text-sm text-muted dark:text-white/70 leading-relaxed"
                                >
                                    {{ f.answer }}
                                </div>
                            </transition>
                        </div>
                    </div>
                </div>
            </div>
        </section>

        <footer class="border-t border-line dark:border-white/10 py-8 bg-white dark:bg-forest">
            <div class="max-w-[1000px] mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-muted dark:text-white/60">
                <div class="flex items-center gap-3">
                    <span class="font-serif text-lg text-pine dark:text-white">{{ brandName }}<span class="text-amberAccent">.</span></span>
                    <span>&copy; {{ currentYear }}</span>
                </div>
                <nav class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">
                    <router-link to="/layanan" class="hover:text-amberAccent transition">Layanan</router-link>
                    <router-link to="/kontak" class="hover:text-amberAccent transition">Kontak</router-link>
                    <router-link to="/privasi" class="hover:text-amberAccent transition">Privasi</router-link>
                    <router-link to="/ketentuan" class="hover:text-amberAccent transition">Ketentuan</router-link>
                </nav>
            </div>
        </footer>

        <div
            v-if="showCartModal"
            @click.self="showCartModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] flex flex-col p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden shrink-0"></div>
                <button
                    type="button"
                    @click="showCartModal = false"
                    aria-label="Tutup keranjang"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                >
                    &times;
                </button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Keranjang Belanja</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-4">Daftar aplikasi yang ingin Anda pesan.</p>

                <div class="flex-1 overflow-y-auto divide-y divide-line dark:divide-white/10 border-y border-line dark:border-white/10 py-1 mb-4">
                    <p v-if="cart.length === 0" class="py-8 text-center text-sm text-muted dark:text-white/60">
                        Keranjang Anda masih kosong.
                    </p>
                    <div v-for="(item, idx) in cart" :key="item.code" class="py-3 flex items-center gap-3">
                        <img :src="item.thumbnail" :alt="item.name" class="w-12 h-12 rounded-lg object-cover border border-line dark:border-white/10 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-pine dark:text-white truncate">{{ item.name }}</p>
                            <p class="text-xs text-muted dark:text-white/60">{{ item.price }} &times; {{ item.qty }}</p>
                        </div>
                        <button
                            type="button"
                            @click="removeFromCart(idx)"
                            title="Hapus dari keranjang"
                            aria-label="Hapus dari keranjang"
                            class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition shrink-0"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                            </svg>
                        </button>
                    </div>
                </div>

                <button
                    type="button"
                    :disabled="cart.length === 0"
                    @click="checkoutCart"
                    class="w-full py-3 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition disabled:opacity-50"
                >
                    Buat Pesanan &amp; Bayar &rarr;
                </button>
            </div>
        </div>

        <div
            v-if="showWishlistModal"
            @click.self="showWishlistModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] flex flex-col p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden shrink-0"></div>
                <button
                    type="button"
                    @click="showWishlistModal = false"
                    aria-label="Tutup wishlist"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                >
                    &times;
                </button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Wishlist Produk</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-4">Produk yang Anda tandai dengan ikon hati.</p>

                <div class="flex-1 overflow-y-auto divide-y divide-line dark:divide-white/10 border-y border-line dark:border-white/10 py-1">
                    <p v-if="wishlistItems.length === 0" class="py-8 text-center text-sm text-muted dark:text-white/60">
                        Belum ada produk di wishlist.
                    </p>
                    <div v-for="item in wishlistItems" :key="item.code" class="py-3 flex items-center gap-3">
                        <img :src="item.thumbnail" :alt="item.name" class="w-12 h-12 rounded-lg object-cover border border-line dark:border-white/10 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <p class="font-serif text-sm text-pine dark:text-white truncate">{{ item.name }}</p>
                            <p class="text-xs font-semibold text-muted dark:text-white/60">{{ item.price }}</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                v-if="item.price !== 'Tanya Harga'"
                                type="button"
                                :disabled="isInCart(item.code)"
                                @click="addToCart(item)"
                                :class="[
                                    'px-2.5 py-1 rounded-lg text-xs font-medium transition',
                                    isInCart(item.code)
                                        ? 'bg-preorderGreen/20 text-preorderGreen cursor-not-allowed'
                                        : 'bg-amberAccent text-white hover:bg-amber-600'
                                ]"
                            >
                                {{ isInCart(item.code) ? 'Di Keranjang' : '+ Keranjang' }}
                            </button>
                            <button
                                type="button"
                                @click="toggleWishlist(item)"
                                title="Hapus dari wishlist"
                                aria-label="Hapus dari wishlist"
                                class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="showOrderModal"
            @click.self="showOrderModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[92vh] overflow-y-auto p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button
                    type="button"
                    @click="showOrderModal = false"
                    aria-label="Tutup"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                >
                    &times;
                </button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Pesan Produk</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-5">Lengkapi nama Anda untuk mengirim pesan ke WhatsApp.</p>

                <form @submit.prevent="submitOrderModal" class="space-y-4">
                    <div>
                        <label for="modal-produk" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Produk Dipilih</label>
                        <input
                            v-model="orderModalForm.produk"
                            type="text"
                            id="modal-produk"
                            readonly
                            class="w-full px-3.5 py-2.5 rounded-lg bg-soft dark:bg-white/10 border border-line dark:border-white/15 text-sm font-medium text-pine dark:text-white focus:outline-none"
                        />
                    </div>
                    <div>
                        <label for="modal-nama" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nama Anda *</label>
                        <input
                            v-model="orderModalForm.nama"
                            type="text"
                            id="modal-nama"
                            required
                            placeholder="Masukkan nama lengkap Anda"
                            class="w-full px-3.5 py-2.5 rounded-lg bg-white dark:bg-white/5 border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent"
                        />
                    </div>
                    <div>
                        <label for="modal-template" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Pratinjau Pesan</label>
                        <textarea
                            :value="modalTemplateText"
                            id="modal-template"
                            rows="4"
                            readonly
                            class="w-full px-3.5 py-2.5 rounded-lg bg-soft/70 dark:bg-white/5 border border-line dark:border-white/15 text-sm text-muted dark:text-white/70 resize-none focus:outline-none"
                        ></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button
                            type="button"
                            @click="showOrderModal = false"
                            class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                        >
                            Batal
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">
                            Buat Pesanan &rarr;
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div
            v-if="showPreviewModal"
            @click.self="showPreviewModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/75 backdrop-blur-xs"
        >
            <div class="relative w-full sm:max-w-3xl max-h-[92vh] flex flex-col bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg overflow-hidden shadow-2xl">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mt-3 mb-1 sm:hidden shrink-0"></div>
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-line dark:border-white/10 bg-soft/70 dark:bg-white/5 shrink-0">
                    <div>
                        <h3 class="font-serif text-lg text-pine dark:text-white leading-tight">{{ previewState.title }}</h3>
                        <p class="text-xs text-muted dark:text-white/70">{{ previewState.subtitle }}</p>
                    </div>
                    <button
                        type="button"
                        @click="showPreviewModal = false"
                        aria-label="Tutup Preview"
                        class="w-8 h-8 rounded-full border border-line dark:border-white/15 bg-white dark:bg-forest flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                    >
                        &times;
                    </button>
                </div>
                <div class="relative p-4 bg-soft/40 dark:bg-black/20 flex items-center justify-center overflow-hidden">
                    <img
                        :src="previewState.slides[previewState.index]"
                        alt="Preview Produk"
                        @error="onPreviewError"
                        class="w-full h-auto max-h-[65vh] object-contain rounded-lg border border-line dark:border-white/10 bg-white select-none"
                    />

                    <button
                        v-if="previewState.slides.length > 1"
                        type="button"
                        @click="prevSlide"
                        aria-label="Foto sebelumnya"
                        class="absolute left-6 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 border border-line text-pine hover:bg-amberAccent hover:text-white hover:border-amberAccent shadow-md flex items-center justify-center text-xl leading-none transition"
                    >
                        &lsaquo;
                    </button>
                    <button
                        v-if="previewState.slides.length > 1"
                        type="button"
                        @click="nextSlide"
                        aria-label="Foto berikutnya"
                        class="absolute right-6 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 border border-line text-pine hover:bg-amberAccent hover:text-white hover:border-amberAccent shadow-md flex items-center justify-center text-xl leading-none transition"
                    >
                        &rsaquo;
                    </button>
                </div>
                <div class="flex items-center justify-between px-5 py-3 border-t border-line dark:border-white/10 bg-white dark:bg-forest shrink-0">
                    <span class="text-sm font-medium text-muted dark:text-white/70">
                        {{ previewState.index + 1 }} / {{ previewState.slides.length }}
                    </span>
                    <div v-if="previewState.slides.length > 1" class="flex items-center gap-2">
                        <button
                            v-for="(_, i) in previewState.slides"
                            :key="i"
                            type="button"
                            @click="previewState.index = i"
                            :class="['h-2 rounded-full transition-all', i === previewState.index ? 'w-6 bg-amberAccent' : 'w-2 bg-line']"
                        ></button>
                    </div>
                </div>
            </div>
        </div>

        <div
            id="toast"
            :class="[
                'fixed bottom-20 md:bottom-6 right-5 z-50 bg-pine dark:bg-amberAccent text-white px-4 py-2.5 rounded-lg text-sm font-medium shadow-lg',
                toastVisible ? '' : 'hidden'
            ]"
        >
            <span>{{ toastMessage }}</span>
        </div>
    </div>
</template>
