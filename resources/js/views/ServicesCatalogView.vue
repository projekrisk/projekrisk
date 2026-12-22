<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import SiteHeader from '../components/SiteHeader.vue';
import { createDashboardOrder } from '../stores/orderCheckout';
import {
    addCartItem,
    isInCart,
    removeCartItem,
    shopStore,
    toggleWishlistItem,
} from '../stores/shop';

const router = useRouter();
const brandName = ref('Projekrisk');
const whatsappNumber = ref('6281234567890');
const acceptCustomOrders = ref(true);

const services = ref([]);
const allProducts = ref([]);
const activeType = ref('all');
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
const showOrderModal = ref(false);
const orderModalForm = reactive({
    produk: '',
    nama: '',
});

const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;

const currentYear = new Date().getFullYear();
const wishlistItems = computed(() =>
    allProducts.value.filter((p) => shopStore.wishlistCodes.includes(p.code))
);
const modalTemplateText = computed(() => {
    const nama = orderModalForm.nama.trim() || '[Nama Anda]';
    return `Halo tim ${brandName.value}, saya ${nama}. Saya tertarik untuk menggunakan ${orderModalForm.produk}. Mohon informasi detailnya. Terima kasih.`;
});

function showToast(msg) {
    toastMessage.value = msg;
    toastVisible.value = true;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 2500);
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

function onAddToCart(item) {
    const added = addCartItem(item);
    showToast(added ? `${item.name} ditambahkan ke keranjang` : `${item.name} sudah ada di keranjang`);
}

function onToggleWishlist(item) {
    const added = toggleWishlistItem(item);
    showToast(added ? `${item.name} ditambahkan ke wishlist` : `${item.name} dihapus dari wishlist`);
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

async function fetchServices(reset = false) {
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
        if (activeType.value !== 'all') {
            params.set('type', activeType.value);
        }
        if (searchQuery.value.trim()) {
            params.set('q', searchQuery.value.trim());
        }

        const res = await fetch(`/api/services?${params.toString()}`);
        if (!res.ok) return;
        const data = await res.json();

        if (reset) {
            services.value = data.data || [];
        } else {
            services.value = [...services.value, ...(data.data || [])];
        }

        totalCount.value = data.total ?? services.value.length;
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

watch(activeType, () => {
    fetchServices(true);
});

watch(searchQuery, () => {
    if (searchDebounce) clearTimeout(searchDebounce);
    searchDebounce = setTimeout(() => {
        fetchServices(true);
    }, 250);
});

onMounted(async () => {
    loadMeta();
    await fetchServices(true);

    if (typeof IntersectionObserver !== 'undefined') {
        observer = new IntersectionObserver(
            (entries) => {
                if (entries[0]?.isIntersecting && hasMore.value && !loading.value) {
                    fetchServices(false);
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
                    <span class="text-white">Layanan Online</span>
                </nav>
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <h1 class="font-serif text-3xl sm:text-5xl text-white leading-tight mb-2">
                            Layanan Online
                        </h1>
                        <p class="text-sm sm:text-base text-white/70 max-w-xl leading-relaxed">
                            Alat dan aplikasi berbasis web yang bisa langsung digunakan, tersedia versi gratis maupun berlangganan.
                        </p>
                    </div>
                    <span class="text-xs font-medium text-white/65 shrink-0">
                        Menampilkan {{ services.length }} dari {{ totalCount }} layanan
                    </span>
                </div>
            </div>
        </section>

        <main class="flex-1 max-w-[1000px] w-full mx-auto px-5 sm:px-8 py-10 sm:py-12 space-y-6">

            <div class="flex flex-wrap gap-2">
                <button
                    v-for="t in ['all', 'Gratis', 'Berlangganan']"
                    :key="t"
                    type="button"
                    @click="activeType = t"
                    :class="[
                        'px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition',
                        activeType === t
                            ? 'bg-forest dark:bg-amberAccent text-white'
                            : 'bg-soft dark:bg-forest border border-line dark:border-white/15 text-muted dark:text-white/75 hover:border-amberAccent'
                    ]"
                >
                    {{ t === 'all' ? 'Semua' : t }}
                </button>
            </div>

            <div v-if="initialLoading" class="py-16 text-center text-sm text-muted dark:text-white/60">
                Memuat layanan online...
            </div>

            <div v-else-if="services.length === 0" class="py-16 text-center text-sm text-muted dark:text-white/60">
                Tidak ada layanan yang tersedia untuk filter ini.
            </div>

            <div v-else class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                <div
                    v-for="s in services"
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

            <div ref="sentinelRef" class="pt-6 pb-2 text-center">
                <p v-if="loading && !initialLoading" class="text-xs sm:text-sm text-muted dark:text-white/60">
                    Memuat layanan lainnya...
                </p>
                <button
                    v-else-if="hasMore"
                    type="button"
                    @click="fetchServices(false)"
                    class="px-5 py-2 rounded-lg border border-line dark:border-white/15 text-xs sm:text-sm font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                >
                    Muat Lebih Banyak
                </button>
                <p v-else-if="services.length > 0" class="text-xs text-muted dark:text-white/50">
                    Seluruh layanan telah ditampilkan.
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

        <div v-if="showOrderModal" @click.self="showOrderModal = false" class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[92vh] overflow-y-auto p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button type="button" @click="showOrderModal = false" aria-label="Tutup" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Pesan Layanan</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-5">Lengkapi nama Anda untuk mengirim pesan ke WhatsApp.</p>
                <form @submit.prevent="submitOrderModal" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Layanan Dipilih</label>
                        <input v-model="orderModalForm.produk" type="text" readonly class="w-full px-3.5 py-2.5 rounded-lg bg-soft dark:bg-white/10 border border-line dark:border-white/15 text-sm font-medium text-pine dark:text-white focus:outline-none" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nama Anda *</label>
                        <input v-model="orderModalForm.nama" type="text" required placeholder="Masukkan nama lengkap Anda" class="w-full px-3.5 py-2.5 rounded-lg bg-white dark:bg-white/5 border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Pratinjau Pesan</label>
                        <textarea :value="modalTemplateText" rows="4" readonly class="w-full px-3.5 py-2.5 rounded-lg bg-soft/70 dark:bg-white/5 border border-line dark:border-white/15 text-sm text-muted dark:text-white/70 resize-none focus:outline-none"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="showOrderModal = false" class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">Kirim ke WhatsApp &rarr;</button>
                    </div>
                </form>
            </div>
        </div>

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
