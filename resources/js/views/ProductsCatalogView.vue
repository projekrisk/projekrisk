<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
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
} from '../stores/shop';

const route = useRoute();
const router = useRouter();
const brandName = ref('Projekrisk');
const whatsappNumber = ref('6281234567890');
const acceptCustomOrders = ref(true);

const products = ref([]);
const searchQuery = ref('');
const page = ref(1);
const hasMore = ref(true);
const totalCount = ref(0);
const loading = ref(false);
const initialLoading = ref(true);

const sentinelRef = ref(null);
let observer = null;
let searchDebounce = null;

const showCartModal = ref(false);
const showWishlistModal = ref(false);
const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;

const currentYear = new Date().getFullYear();
const wishlistItems = computed(() =>
    products.value.filter((p) => shopStore.wishlistCodes.includes(p.code))
);

function showToast(msg) {
    toastMessage.value = msg;
    toastVisible.value = true;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 2500);
}

function toggleWishlist(product) {
    const added = toggleWishlistItem(product);
    showToast(added ? `${product.name} ditambahkan ke wishlist` : `${product.name} dihapus dari wishlist`);
}

function addToCart(product) {
    const added = addCartItem(product);
    showToast(added ? `${product.name} ditambahkan ke keranjang` : `${product.name} sudah ada di keranjang`);
}

function onThumbnailError(e, name) {
    e.target.src = `https://placehold.co/500x500/F5F5F4/111827?text=${encodeURIComponent(name)}`;
}

async function loadSettings() {
    try {
        const res = await fetch('/api/home');
        if (!res.ok) return;
        const data = await res.json();
        if (data.settings) {
            brandName.value = data.settings.brandName || 'Projekrisk';
            whatsappNumber.value = data.settings.whatsappNumber || '6281234567890';
            acceptCustomOrders.value = data.settings.acceptCustomOrders ?? true;
        }
    } catch {

    }
}

async function fetchProducts(reset = false) {
    if (loading.value) return;
    if (!reset && !hasMore.value) return;

    if (reset) {
        page.value = 1;
        hasMore.value = true;
        initialLoading.value = true;
    }

    loading.value = true;
    try {
        const params = new URLSearchParams({
            page: String(page.value),
            per_page: '8',
        });
        if (searchQuery.value.trim()) {
            params.set('q', searchQuery.value.trim());
        }

        const res = await fetch(`/api/products?${params.toString()}`);
        if (!res.ok) return;
        const data = await res.json();

        if (reset) {
            products.value = data.data || [];
        } else {
            products.value = [...products.value, ...(data.data || [])];
        }

        totalCount.value = data.total ?? products.value.length;
        hasMore.value = Boolean(data.has_more);
        if (hasMore.value) {
            page.value += 1;
        }
    } catch {

    } finally {
        loading.value = false;
        initialLoading.value = false;
    }
}

async function checkoutCart() {
    if (shopStore.cart.length === 0) return;
    const listText = shopStore.cart.map((i, n) => `${n + 1}. ${i.name} (${i.price} x${i.qty})`).join('\n');
    const summaryProduct = shopStore.cart.map((i) => `${i.name} x${i.qty}`).join(', ');
    showCartModal.value = false;
    await createDashboardOrder({
        router,
        showToast,
        product: summaryProduct,
        price: shopStore.cart[0]?.price || 'Konsultasi',
        notes: listText,
        clearCart: true,
    });
}

watch(searchQuery, () => {
    if (searchDebounce) clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        fetchProducts(true);
    }, 250);
});

onMounted(async () => {
    if (typeof route.query.q === 'string') {
        searchQuery.value = route.query.q;
    }
    loadSettings();
    await fetchProducts(true);

    if (typeof IntersectionObserver !== 'undefined') {
        observer = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting && hasMore.value && !loading.value) {
                    fetchProducts(false);
                }
            },
            { rootMargin: '200px' }
        );
        if (sentinelRef.value) {
            observer.observe(sentinelRef.value);
        }
    }
});

onUnmounted(() => {
    if (observer) observer.disconnect();
    if (searchDebounce) clearTimeout(searchDebounce);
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
                    <span class="text-white">Katalog Produk</span>
                </nav>
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <h1 class="font-serif text-3xl sm:text-5xl text-white leading-tight mb-2">
                            Katalog Produk
                        </h1>
                        <p class="text-sm sm:text-base text-white/70 max-w-xl leading-relaxed">
                            Pilih aplikasi siap pakai atau sesuaikan dengan alur kerja tim Anda.
                        </p>
                    </div>
                    <span class="text-xs font-medium text-white/65 shrink-0">
                        Menampilkan {{ products.length }} dari {{ totalCount }} produk
                    </span>
                </div>
            </div>
        </section>

        <main class="flex-1 max-w-[1000px] w-full mx-auto px-5 sm:px-8 py-10 sm:py-12">
            <div v-if="initialLoading" class="py-16 text-center text-sm text-muted dark:text-white/60">
                Memuat katalog produk...
            </div>

            <div v-else-if="products.length === 0" class="py-16 text-center text-sm text-muted dark:text-white/60">
                Tidak ada produk yang cocok dengan pencarian "{{ searchQuery }}".
            </div>

            <div v-else class="grid grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-6">
                <article v-for="p in products" :key="p.code" class="group flex flex-col">
                    <div class="relative aspect-square w-full overflow-hidden rounded-lg border border-line dark:border-white/10 bg-soft dark:bg-white/5 mb-3">
                        <router-link :to="`/produk/${p.slug}`" class="w-full h-full block focus:outline-none">
                            <img
                                :src="p.thumbnail"
                                :alt="p.name"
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

            <div ref="sentinelRef" class="pt-10 pb-2 text-center">
                <p v-if="loading && !initialLoading" class="text-xs sm:text-sm text-muted dark:text-white/60">
                    Memuat produk lainnya...
                </p>
                <button
                    v-else-if="hasMore"
                    type="button"
                    @click="fetchProducts(false)"
                    class="px-5 py-2 rounded-lg border border-line dark:border-white/15 text-xs sm:text-sm font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                >
                    Muat Lebih Banyak
                </button>
                <p v-else-if="products.length > 0" class="text-xs text-muted dark:text-white/50">
                    Seluruh produk telah ditampilkan.
                </p>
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
                    <router-link to="/kontak" class="hover:text-amberAccent transition">Kontak</router-link>
                    <router-link to="/privasi" class="hover:text-amberAccent transition">Privasi</router-link>
                    <router-link to="/ketentuan" class="hover:text-amberAccent transition">Ketentuan</router-link>
                </nav>
            </div>
        </footer>

        <div v-if="showCartModal" @click.self="showCartModal = false" class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] flex flex-col p-6 shadow-2xl relative">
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
                    Buat Pesanan &amp; Bayar &rarr;
                </button>
            </div>
        </div>

        <div v-if="showWishlistModal" @click.self="showWishlistModal = false" class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] flex flex-col p-6 shadow-2xl relative">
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
                            <button v-if="item.price !== 'Tanya Harga'" type="button" :disabled="isInCart(item.code)" @click="addToCart(item)" :class="['px-2.5 py-1 rounded-lg text-xs font-medium transition', isInCart(item.code) ? 'bg-preorderGreen/20 text-preorderGreen cursor-not-allowed' : 'bg-amberAccent text-white hover:bg-amber-600']">
                                {{ isInCart(item.code) ? 'Di Keranjang' : '+ Keranjang' }}
                            </button>
                            <button type="button" @click="toggleWishlist(item)" title="Hapus dari wishlist" aria-label="Hapus dari wishlist" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition">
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
