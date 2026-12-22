<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import SiteHeader from '../components/SiteHeader.vue';
import { createDashboardOrder } from '../stores/orderCheckout';
import {
    addCartItem,
    isInCart,
    removeCartItem,
    shopStore,
    toggleWishlistItem,
} from '../stores/shop';

const route = useRoute();
const router = useRouter();

const brandName = ref('Projekrisk');
const whatsappNumber = ref('6281234567890');
const acceptCustomOrders = ref(true);

const guide = ref(null);
const relatedGuides = ref([]);
const allProducts = ref([]);
const loading = ref(true);
const notFound = ref(false);

const showCartModal = ref(false);
const showWishlistModal = ref(false);
const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;

const currentYear = new Date().getFullYear();
const wishlistItems = computed(() =>
    allProducts.value.filter((p) => shopStore.wishlistCodes.includes(p.code))
);

const formattedGuideContent = computed(() => {
    const raw = guide.value?.content || '';
    if (/<[a-z][\s\S]*>/i.test(raw)) {
        return raw;
    }
    return raw.replace(/\n/g, '<br>');
});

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

async function loadGuideDetail() {
    loading.value = true;
    notFound.value = false;
    try {
        const slug = route.params.slug;
        const [guideRes, homeRes] = await Promise.all([
            fetch(`/api/guides/${encodeURIComponent(slug)}`),
            fetch('/api/home'),
        ]);

        if (!guideRes.ok) {
            notFound.value = true;
            guide.value = null;
            return;
        }

        const data = await guideRes.json();
        guide.value = data.guide;
        relatedGuides.value = data.related || [];

        if (homeRes.ok) {
            const homeData = await homeRes.json();
            allProducts.value = homeData.products || [];
            if (homeData.settings) {
                brandName.value = homeData.settings.brandName || 'Projekrisk';
                whatsappNumber.value = homeData.settings.whatsappNumber || '6281234567890';
                acceptCustomOrders.value = homeData.settings.acceptCustomOrders ?? true;
            }
        }

        if (guide.value?.title) {
            document.title = `${guide.value.title} — ${brandName.value}`;
        }
    } catch {
        notFound.value = true;
    } finally {
        loading.value = false;
    }
}

watch(
    () => route.params.slug,
    () => {
        loadGuideDetail();
    }
);

onMounted(() => {
    loadGuideDetail();
});
</script>

<template>
    <div class="pb-20 md:pb-0 min-h-screen bg-canvas dark:bg-forestDeep text-pine dark:text-gray-100 flex flex-col transition-colors duration-200">
        <SiteHeader
            :brand-name="brandName"
            :accept-custom-orders="acceptCustomOrders"
            @open-cart="showCartModal = true"
            @open-wishlist="showWishlistModal = true"
        />

        <main class="flex-1 max-w-[1000px] w-full mx-auto px-5 sm:px-8 py-8 sm:py-12">
            <div v-if="loading" class="py-20 text-center text-sm text-muted dark:text-white/60">
                Memuat panduan...
            </div>

            <div v-else-if="notFound || !guide" class="py-20 text-center space-y-4">
                <h1 class="font-serif text-3xl text-pine dark:text-white">Panduan tidak ditemukan</h1>
                <p class="text-sm text-muted dark:text-white/70">Panduan yang Anda cari mungkin sudah dipindahkan atau dihapus.</p>
                <router-link to="/" class="inline-block px-6 py-2.5 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">
                    Kembali ke Beranda
                </router-link>
            </div>

            <template v-else>

                <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs sm:text-sm text-muted dark:text-white/60 mb-6">
                    <router-link to="/" class="hover:text-amberAccent transition">Beranda</router-link>
                    <template v-if="guide.product">
                        <span>/</span>
                        <router-link :to="`/produk/${guide.product.slug}`" class="hover:text-amberAccent transition">{{ guide.product.name }}</router-link>
                    </template>
                    <span>/</span>
                    <span class="text-pine dark:text-white font-medium">{{ guide.title }}</span>
                </nav>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                    <!-- Isi Panduan -->
                    <article class="lg:col-span-8 space-y-5">
                        <div class="space-y-2.5">
                            <h1 class="font-serif text-3xl sm:text-4xl text-pine dark:text-white leading-tight">
                                {{ guide.title }}
                            </h1>
                            <p v-if="guide.updatedAt" class="text-xs text-muted dark:text-white/55">
                                Diperbarui: {{ guide.updatedAt }}
                            </p>
                        </div>

                        <p v-if="guide.summary" class="text-sm sm:text-base text-muted dark:text-white/75 leading-relaxed border-l-2 border-amberAccent pl-4">
                            {{ guide.summary }}
                        </p>

                        <div class="bg-soft/60 dark:bg-forest border border-line dark:border-white/10 rounded-xl p-5 sm:p-7">
                            <div
                                class="guide-content text-sm sm:text-[15px] text-pine dark:text-white/85 leading-relaxed space-y-2"
                                v-html="formattedGuideContent"
                            ></div>
                        </div>
                    </article>

                    <!-- Sidebar Produk Terkait -->
                    <aside class="lg:col-span-4 space-y-5">
                        <div v-if="guide.product" class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-5 space-y-4">
                            <p class="text-xs font-semibold uppercase tracking-wider text-muted dark:text-white/55">Produk Terkait</p>
                            <div class="flex items-center gap-3">
                                <img :src="guide.product.thumbnail" :alt="guide.product.name" class="w-14 h-14 rounded-lg object-cover border border-line dark:border-white/10 shrink-0" />
                                <div class="min-w-0">
                                    <p class="text-[11px] text-muted dark:text-white/55">{{ guide.product.code }}</p>
                                    <h2 class="font-serif text-lg text-pine dark:text-white truncate">{{ guide.product.name }}</h2>
                                    <p class="text-xs font-bold text-latestBrown dark:text-amberAccent">{{ guide.product.price }}</p>
                                </div>
                            </div>
                            <router-link
                                :to="`/produk/${guide.product.slug}`"
                                class="block w-full text-center py-2.5 px-4 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition"
                            >
                                Lihat Produk &rarr;
                            </router-link>
                        </div>
                    </aside>
                </div>
            </template>
        </main>

        <!-- Footer -->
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

        <!-- Modal Keranjang & Wishlist -->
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
