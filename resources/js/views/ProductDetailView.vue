<script setup>
import { computed, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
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
const product = ref(null);
const allProducts = ref([]);
const loading = ref(true);
const notFound = ref(false);
const activeImageIdx = ref(0);
const dataVersion = ref('1');

const showCartModal = ref(false);
const showWishlistModal = ref(false);
const showOrderModal = ref(false);
const showPreviewModal = ref(false);
const previewIdx = ref(0);
const showShareModal = ref(false);

const reviewForm = reactive({
    rating: 5,
    author_role: '',
    content: '',
    submitting: false,
});

async function submitProductReview() {
    if (!product.value || reviewForm.submitting) return;
    if (!reviewForm.content.trim() || reviewForm.content.trim().length < 5) {
        showToast('Ulasan minimal 5 karakter.');
        return;
    }
    reviewForm.submitting = true;
    try {
        const res = await fetch('/api/user/reviews', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                product_id: product.value.id,
                rating: reviewForm.rating,
                author_role: reviewForm.author_role,
                content: reviewForm.content,
            }),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal mengirim ulasan.');
            return;
        }
        product.value.canReview = false;
        product.value.userReview = data.review;
        reviewForm.content = '';
        reviewForm.author_role = '';
        showToast(data.message || 'Ulasan berhasil dikirim!');
    } catch {
        showToast('Terjadi kesalahan jaringan.');
    } finally {
        reviewForm.submitting = false;
    }
}

const orderModalForm = reactive({
    nama: '',
});

const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;
let channel = null;
let pollTimer = null;

const currentYear = new Date().getFullYear();

const galleryImages = computed(() => {
    if (!product.value) return [];
    const list = Array.isArray(product.value.preview) && product.value.preview.length > 0
        ? product.value.preview
        : [product.value.thumbnail];
    return list;
});

const activeImage = computed(() => galleryImages.value[activeImageIdx.value] || product.value?.thumbnail || '');

const wishlistItems = computed(() =>
    allProducts.value.filter((p) => shopStore.wishlistCodes.includes(p.code))
);

const ctaLabel = computed(() => {
    if (!product.value) return 'Pesan Sekarang';
    if (product.value.badge === 'PRE-ORDER') return 'Pre Order Sekarang';
    if (product.value.price === 'Tanya Harga') return 'Tanya Harga Sekarang';
    return 'Pesan Sekarang';
});

const modalTemplateText = computed(() => {
    const nama = orderModalForm.nama.trim() || '[Nama Anda]';
    const prodName = product.value?.name || 'Produk';
    return `Halo tim ${brandName.value}, saya ${nama}. Saya tertarik untuk memesan ${prodName}. Mohon informasi detailnya. Terima kasih.`;
});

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

function onToggleWishlist(item = product.value) {
    if (!item) return;
    const added = toggleWishlistItem(item);
    showToast(added ? `${item.name} ditambahkan ke wishlist` : `${item.name} dihapus dari wishlist`);
}

function onAddToCart(item = product.value) {
    if (!item) return;
    const added = addCartItem(item);
    if (added) {
        showToast(`${item.name} ditambahkan ke keranjang`);
    } else {
        showToast(`${item.name} sudah ada di keranjang`);
    }
}

async function recordPublicOrder(client, prodName, price = 'Konsultasi', notes = '') {
    try {
        await fetch('/api/orders', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ client, product: prodName, price, notes }),
        });
        if (channel) {
            channel.postMessage({ type: 'order-created', at: Date.now() });
        }
    } catch {

    }
}

async function orderNowDirect() {
    if (!product.value) return;
    await createDashboardOrder({
        router,
        showToast,
        product: product.value.name,
        price: product.value.price,
        items: [
            {
                name: product.value.name,
                price: product.value.price,
                qty: 1,
                slug: product.value.slug,
                thumbnail: product.value.thumbnail,
                durationLabel: product.value.durationLabel || null,
                durationDays: product.value.durationDays || null,
            },
        ],
    });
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

function openPreviewSlider(idx = activeImageIdx.value) {
    previewIdx.value = idx;
    showPreviewModal.value = true;
}

function prevPreviewSlide() {
    if (galleryImages.value.length <= 1) return;
    previewIdx.value = (previewIdx.value - 1 + galleryImages.value.length) % galleryImages.value.length;
}

function nextPreviewSlide() {
    if (galleryImages.value.length <= 1) return;
    previewIdx.value = (previewIdx.value + 1) % galleryImages.value.length;
}

function shareProduct() {
    showShareModal.value = true;
}

const currentShareUrl = computed(() => (typeof window !== 'undefined' ? window.location.href : ''));

const shareLinks = computed(() => {
    const url = encodeURIComponent(currentShareUrl.value);
    const text = encodeURIComponent(`${product.value?.name || brandName.value} — ${product.value?.tagline || ''}`);
    return [
        {
            name: 'WhatsApp',
            href: `https://wa.me/?text=${text}%20${url}`,
            bg: 'bg-[#25D366]/15 text-[#128C7E] dark:text-[#25D366] hover:bg-[#25D366]/25',
            copyFirst: false,
        },
        {
            name: 'Instagram',
            href: 'https://www.instagram.com/',
            bg: 'bg-[#E4405F]/15 text-[#E4405F] hover:bg-[#E4405F]/25',
            copyFirst: true,
        },
        {
            name: 'Facebook',
            href: `https://www.facebook.com/sharer/sharer.php?u=${url}`,
            bg: 'bg-[#1877F2]/15 text-[#1877F2] hover:bg-[#1877F2]/25',
            copyFirst: false,
        },
        {
            name: 'X (Twitter)',
            href: `https://twitter.com/intent/tweet?text=${text}&url=${url}`,
            bg: 'bg-pine/10 dark:bg-white/10 text-pine dark:text-white hover:bg-pine/20 dark:hover:bg-white/20',
        },
        {
            name: 'Telegram',
            href: `https://t.me/share/url?url=${url}&text=${text}`,
            bg: 'bg-[#0088CC]/15 text-[#0088CC] hover:bg-[#0088CC]/25',
        },
        {
            name: 'LinkedIn',
            href: `https://www.linkedin.com/sharing/share-offsite/?url=${url}`,
            bg: 'bg-[#0A66C2]/15 text-[#0A66C2] hover:bg-[#0A66C2]/25',
        },
    ];
});

async function handleShareClick(item) {
    if (item.copyFirst) {
        try {
            await navigator.clipboard.writeText(currentShareUrl.value);
            showToast('Tautan disalin, siap ditempel di Instagram');
        } catch {

        }
    }
}

async function copyShareUrl() {
    try {
        await navigator.clipboard.writeText(currentShareUrl.value);
        showToast('Tautan produk disalin');
    } catch {
        showToast('Salin tautan dari bilah alamat browser');
    }
}

function onImageError(e, name) {
    e.target.src = `https://placehold.co/800x800/F5F5F4/111827?text=${encodeURIComponent(name || 'Produk')}`;
}

async function loadProductDetail() {
    loading.value = !product.value;
    notFound.value = false;
    try {
        const slug = route.params.slug;
        const [detailRes, homeRes] = await Promise.all([
            fetch(`/api/products/${encodeURIComponent(slug)}`),
            fetch('/api/home'),
        ]);

        if (!detailRes.ok) {
            notFound.value = true;
            product.value = null;
            loading.value = false;
            return;
        }

        const detailData = await detailRes.json();
        product.value = detailData.product;
        dataVersion.value = detailData.version || '1';
        if (detailData.settings) {
            brandName.value = detailData.settings.brandName || 'Projekrisk';
            whatsappNumber.value = detailData.settings.whatsappNumber || '6281234567890';
            acceptCustomOrders.value = detailData.settings.acceptCustomOrders ?? true;
        }
        if (product.value?.name) {
            const pageTitle = `${product.value.name} — ${brandName.value}`;
            const pageDesc = product.value.tagline || '';
            document.title = pageTitle;
            const updateMeta = (attr, key, val) => {
                if (!val) return;
                const el = document.head.querySelector(`meta[${attr}="${key}"]`);
                if (el) el.setAttribute('content', val);
            };
            updateMeta('name', 'description', pageDesc);
            updateMeta('property', 'og:title', pageTitle);
            updateMeta('property', 'og:description', pageDesc);
            updateMeta('property', 'og:image', product.value.thumbnail);
            updateMeta('name', 'twitter:title', pageTitle);
            updateMeta('name', 'twitter:description', pageDesc);
            updateMeta('name', 'twitter:image', product.value.thumbnail);
        }

        if (homeRes.ok) {
            const homeData = await homeRes.json();
            allProducts.value = homeData.products || [];
        }
    } catch {
        notFound.value = true;
    } finally {
        loading.value = false;
    }
}

async function checkSyncVersion() {
    try {
        const res = await fetch('/api/sync-version');
        if (!res.ok) return;
        const data = await res.json();
        if (data.version && data.version !== dataVersion.value) {
            await loadProductDetail();
        }
    } catch {

    }
}

watch(
    () => route.params.slug,
    () => {
        activeImageIdx.value = 0;
        loadProductDetail();
    }
);

onMounted(() => {
    loadProductDetail();

    if (typeof BroadcastChannel !== 'undefined') {
        channel = new BroadcastChannel('projekrisk-realtime');
        channel.onmessage = () => {
            loadProductDetail();
        };
    }

    pollTimer = setInterval(checkSyncVersion, 2500);
});

onUnmounted(() => {
    if (channel) channel.close();
    if (pollTimer) clearInterval(pollTimer);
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

        <main class="flex-1 max-w-[1000px] w-full mx-auto px-5 sm:px-8 py-8 sm:py-10">

            <div v-if="loading" class="py-20 text-center text-sm text-muted dark:text-white/60">
                Memuat detail produk...
            </div>

            <div v-else-if="notFound || !product" class="py-20 text-center space-y-4">
                <h1 class="font-serif text-3xl text-pine dark:text-white">Produk tidak ditemukan</h1>
                <p class="text-sm text-muted dark:text-white/70">Produk yang Anda cari mungkin sudah dipindahkan atau dihapus.</p>
                <button
                    type="button"
                    @click="router.push('/')"
                    class="px-6 py-2.5 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition"
                >
                    Kembali ke Beranda
                </button>
            </div>

            <template v-else>

                <nav aria-label="Breadcrumb" class="flex flex-wrap items-center gap-2 text-xs sm:text-sm text-muted dark:text-white/60 mb-6">
                    <router-link to="/" class="hover:text-amberAccent transition">Beranda</router-link>
                    <span>/</span>
                    <router-link to="/#produk" class="hover:text-amberAccent transition">{{ product.category || 'Katalog Produk' }}</router-link>
                    <span>/</span>
                    <span class="text-pine dark:text-white font-medium">{{ product.name }}</span>
                </nav>

                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">

                    <div class="lg:col-span-6">
                        <div class="relative aspect-square w-full overflow-hidden rounded-xl border border-line dark:border-white/10 bg-soft dark:bg-white/5 group">
                            <button
                                type="button"
                                @click="openPreviewSlider(activeImageIdx)"
                                aria-label="Lihat preview gambar"
                                class="w-full h-full block cursor-zoom-in focus:outline-none"
                            >
                                <img
                                    :src="activeImage"
                                    :alt="product.name"
                                    @error="onImageError($event, product.name)"
                                    class="w-full h-full object-cover group-hover:scale-[1.02] transition duration-300"
                                />
                            </button>
                            <button
                                type="button"
                                @click.stop="onToggleWishlist(product)"
                                aria-label="Favorit"
                                :class="[
                                    'absolute top-3.5 right-3.5 w-10 h-10 rounded-full bg-white shadow-sm flex items-center justify-center transition hover:scale-105',
                                    isInWishlist(product.code) ? 'text-rose-500' : 'text-pine'
                                ]"
                            >
                                <svg class="w-5 h-5" :fill="isInWishlist(product.code) ? 'currentColor' : 'none'" stroke="currentColor" stroke-width="1.9" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                                </svg>
                            </button>
                        </div>

                        <div class="grid grid-cols-4 gap-3 mt-3.5">
                            <button
                                v-for="(img, idx) in galleryImages"
                                :key="idx"
                                type="button"
                                @click="activeImageIdx = idx"
                                :class="[
                                    'aspect-square rounded-lg overflow-hidden border bg-soft dark:bg-white/5 transition focus:outline-none',
                                    activeImageIdx === idx
                                        ? 'border-pine dark:border-amberAccent ring-1 ring-pine dark:ring-amberAccent'
                                        : 'border-line dark:border-white/10 opacity-75 hover:opacity-100'
                                ]"
                            >
                                <img
                                    :src="img"
                                    :alt="`${product.name} ${idx + 1}`"
                                    @error="onImageError($event, product.name)"
                                    class="w-full h-full object-cover"
                                />
                            </button>
                        </div>
                    </div>

                    <div class="lg:col-span-6 space-y-5 lg:pt-2">
                        <div class="space-y-2.5">
                            <h1 class="font-serif text-3xl sm:text-4xl text-pine dark:text-white leading-tight">
                                {{ product.name }}
                            </h1>

                            <div v-if="product.badge">
                                <span
                                    :class="[
                                        'inline-block px-3 py-1 rounded-full text-[11px] font-bold tracking-wide uppercase text-white',
                                        product.badge === 'PRE-ORDER' ? 'bg-preorderGreen' : 'bg-latestBrown'
                                    ]"
                                >
                                    {{ product.badge }}
                                </span>
                            </div>
                        </div>

                        <div class="space-y-0.5">
                            <p v-if="product.originalPrice" class="text-sm text-muted dark:text-white/50 line-through">
                                {{ product.originalPrice }}
                            </p>
                            <p class="text-2xl sm:text-3xl font-bold text-latestBrown dark:text-amberAccent leading-tight">
                                {{ product.price }}
                                <span v-if="product.durationLabel" class="text-sm sm:text-base font-medium text-muted dark:text-white/65">
                                    / {{ product.durationLabel }}
                                </span>
                            </p>
                        </div>

                        <p class="text-sm sm:text-base text-muted dark:text-white/75 leading-relaxed">
                            {{ product.tagline }}
                        </p>

                        <div class="rounded-lg bg-soft/75 dark:bg-forest border border-line dark:border-white/10 p-4 grid grid-cols-2 gap-x-4 gap-y-3 text-xs sm:text-sm">
                            <div>
                                <p class="text-muted dark:text-white/55">Kode Produk</p>
                                <p class="font-semibold text-pine dark:text-white mt-0.5">{{ product.code }}</p>
                            </div>
                            <div>
                                <p class="text-muted dark:text-white/55">Perangkat</p>
                                <p class="font-semibold text-pine dark:text-white mt-0.5">{{ product.devices || 'Web, Desktop, & Mobile' }}</p>
                            </div>
                            <div>
                                <p class="text-muted dark:text-white/55">Cakupan</p>
                                <p class="font-semibold text-pine dark:text-white mt-0.5">{{ product.scope || 'Siap pakai & kustom' }}</p>
                            </div>
                            <div>
                                <p class="text-muted dark:text-white/55">Dukungan</p>
                                <p class="font-semibold text-pine dark:text-white mt-0.5">{{ product.support || 'Panduan & konsultasi' }}</p>
                            </div>
                            <div v-if="product.durationLabel" class="col-span-2 pt-2 border-t border-line/70 dark:border-white/10">
                                <p class="text-muted dark:text-white/55">Masa Sewa / Durasi</p>
                                <p class="font-semibold text-pine dark:text-white mt-0.5">{{ product.durationLabel }} ({{ product.durationDays || 0 }} hari aktif setelah validasi)</p>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 pt-2">
                            <button
                                type="button"
                                @click="orderNowDirect"
                                class="flex-1 py-3.5 px-6 rounded-full bg-latestBrown hover:bg-amberAccent text-white text-sm font-semibold transition text-center"
                            >
                                {{ ctaLabel }}
                            </button>

                            <button
                                v-if="product.price !== 'Tanya Harga'"
                                type="button"
                                :disabled="isInCart(product.code)"
                                @click="onAddToCart(product)"
                                :title="isInCart(product.code) ? 'Sudah di keranjang' : `Tambah ${product.name} ke keranjang`"
                                :aria-label="isInCart(product.code) ? 'Sudah di keranjang' : `Tambah ${product.name} ke keranjang`"
                                :class="[
                                    'relative w-12 h-12 rounded-full border flex items-center justify-center shrink-0 transition',
                                    isInCart(product.code)
                                        ? 'border-preorderGreen/50 bg-preorderGreen/15 text-preorderGreen cursor-not-allowed'
                                        : 'border-line dark:border-white/15 bg-white dark:bg-white/5 text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent'
                                ]"
                            >
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 8h12l1 11H5L6 8z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 8a3 3 0 0 1 6 0" />
                                </svg>
                                <span
                                    :class="[
                                        'absolute -top-0.5 -right-0.5 w-4 h-4 rounded-full text-white border-2 border-white dark:border-forest flex items-center justify-center',
                                        isInCart(product.code) ? 'bg-preorderGreen' : 'bg-latestBrown'
                                    ]"
                                >
                                    <svg v-if="isInCart(product.code)" class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                                    </svg>
                                    <svg v-else class="w-2.5 h-2.5" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 5v14M5 12h14" />
                                    </svg>
                                </span>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-10 pt-8 border-t border-line dark:border-white/10 space-y-6">
                    <div
                        v-html="product.description || product.tagline"
                        class="rich-content text-sm sm:text-[15px] text-pine/90 dark:text-white/80 leading-relaxed max-w-4xl"
                    ></div>

                    <div v-if="product.guides && product.guides.length > 0" class="rounded-xl bg-soft/70 dark:bg-forest border border-line dark:border-white/10 p-5 space-y-3">
                        <h2 class="font-serif text-lg sm:text-xl text-pine dark:text-white">Panduan Penggunaan</h2>
                        <router-link
                            :to="`/panduan/${product.guides[0].slug}`"
                            class="p-4 rounded-lg bg-white dark:bg-white/5 border border-line dark:border-white/10 hover:border-amberAccent transition flex items-center justify-between gap-4"
                        >
                            <div class="min-w-0">
                                <p class="font-medium text-sm text-pine dark:text-white">{{ product.guides[0].title }}</p>
                                <p v-if="product.guides[0].summary" class="text-xs text-muted dark:text-white/65 line-clamp-2 mt-1">{{ product.guides[0].summary }}</p>
                            </div>
                            <span class="text-xs font-semibold text-amberAccent shrink-0">Baca &rarr;</span>
                        </router-link>
                    </div>

                    <div>
                        <button
                            type="button"
                            @click="shareProduct"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M4 12v7a1 1 0 001 1h14a1 1 0 001-1v-7M16 6l-4-4m0 0L8 6m4-4v13" />
                            </svg>
                            <span>Bagikan</span>
                        </button>
                    </div>

                    <div class="border-t border-line dark:border-white/10 pt-8 space-y-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="font-serif text-xl sm:text-2xl text-pine dark:text-white">Ulasan Pembeli</h2>
                            <span class="text-xs text-muted dark:text-white/60">
                                {{ (product.reviews && product.reviews.length) ? `${product.reviews.length} ulasan dipublikasikan` : 'Belum ada ulasan' }}
                            </span>
                        </div>

                        <div
                            v-if="product.userReview"
                            class="p-4 rounded-xl border border-line dark:border-white/15 bg-soft/40 dark:bg-forest space-y-2"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-semibold text-pine dark:text-white">Ulasan Anda</p>
                                <span
                                    :class="[
                                        'px-2.5 py-0.5 rounded-full text-[11px] font-semibold',
                                        product.userReview.isActive
                                            ? 'bg-preorderGreen/20 text-preorderGreen'
                                            : 'bg-amberAccent/15 text-amberAccent'
                                    ]"
                                >
                                    {{ product.userReview.statusLabel }}
                                </span>
                            </div>
                            <div class="text-amberAccent text-sm">
                                {{ '★'.repeat(product.userReview.rating) }}{{ '☆'.repeat(5 - product.userReview.rating) }}
                            </div>
                            <p class="text-sm text-pine/90 dark:text-white/85">"{{ product.userReview.content }}"</p>
                        </div>

                        <form
                            v-else-if="product.canReview"
                            @submit.prevent="submitProductReview"
                            class="p-5 rounded-xl border border-line dark:border-white/15 bg-soft/30 dark:bg-forest space-y-4"
                        >
                            <div>
                                <h3 class="font-serif text-lg text-pine dark:text-white">Tulis Ulasan Produk</h3>
                                <p class="text-xs text-muted dark:text-white/65 mt-0.5">
                                    Anda dapat mengirim ulasan 1 kali untuk produk yang sudah dibeli. Ulasan akan ditinjau admin sebelum tampil.
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-4">
                                <div>
                                    <label class="block text-xs font-medium text-muted dark:text-white/70 mb-1">Rating</label>
                                    <div class="flex items-center gap-1">
                                        <button
                                            v-for="star in 5"
                                            :key="star"
                                            type="button"
                                            @click="reviewForm.rating = star"
                                            :aria-label="`${star} bintang`"
                                            :class="['text-xl leading-none transition', star <= reviewForm.rating ? 'text-amberAccent' : 'text-line dark:text-white/25']"
                                        >
                                            ★
                                        </button>
                                    </div>
                                </div>
                                <div class="flex-1 min-w-[200px]">
                                    <label class="block text-xs font-medium text-muted dark:text-white/70 mb-1">Profesi / Instansi (Opsional)</label>
                                    <input
                                        v-model="reviewForm.author_role"
                                        type="text"
                                        placeholder="misal: Pemilik Usaha, Developer"
                                        class="w-full px-3 py-2 rounded-lg border border-line dark:border-white/15 bg-white dark:bg-pine/30 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent"
                                    />
                                </div>
                            </div>

                            <div>
                                <div class="flex items-center justify-between gap-2 mb-1">
                                    <label class="block text-xs font-medium text-muted dark:text-white/70">Ulasan Anda *</label>
                                    <span class="text-[11px] text-muted dark:text-white/55">{{ reviewForm.content.length }}/250 karakter</span>
                                </div>
                                <textarea
                                    v-model="reviewForm.content"
                                    rows="3"
                                    maxlength="250"
                                    required
                                    placeholder="Bagikan pengalaman Anda menggunakan produk ini..."
                                    class="w-full px-3 py-2 rounded-lg border border-line dark:border-white/15 bg-white dark:bg-pine/30 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent resize-none"
                                ></textarea>
                            </div>

                            <div class="flex justify-end">
                                <button
                                    type="submit"
                                    :disabled="reviewForm.submitting"
                                    class="px-5 py-2.5 rounded-lg bg-amberAccent hover:bg-amber-600 disabled:opacity-60 text-white text-xs sm:text-sm font-semibold transition"
                                >
                                    {{ reviewForm.submitting ? 'Mengirim...' : 'Kirim Ulasan' }}
                                </button>
                            </div>
                        </form>

                        <div v-if="product.reviews && product.reviews.length > 0" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <article
                                v-for="rev in product.reviews"
                                :key="rev.id"
                                class="p-4 rounded-xl border border-line dark:border-white/10 bg-white dark:bg-forest space-y-2.5"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <div class="text-amberAccent text-sm">
                                        {{ '★'.repeat(rev.rating) }}{{ '☆'.repeat(5 - rev.rating) }}
                                    </div>
                                    <span v-if="rev.createdAt" class="text-[11px] text-muted dark:text-white/50">{{ rev.createdAt }}</span>
                                </div>
                                <p class="text-sm text-pine/90 dark:text-white/85 leading-relaxed">"{{ rev.content }}"</p>
                                <div class="pt-1 border-t border-line/60 dark:border-white/10">
                                    <p class="text-xs font-semibold text-pine dark:text-white">{{ rev.authorName }}</p>
                                    <p class="text-[11px] text-muted dark:text-white/60">{{ rev.authorRole }}</p>
                                </div>
                            </article>
                        </div>
                    </div>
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
                    <router-link to="/#layanan" class="hover:text-amberAccent transition">Layanan</router-link>
                    <router-link to="/kontak" class="hover:text-amberAccent transition">Kontak</router-link>
                    <router-link to="/#ulasan" class="hover:text-amberAccent transition">Ulasan</router-link>
                    <router-link to="/#faq" class="hover:text-amberAccent transition">FAQ</router-link>
                    <router-link to="/privasi" class="hover:text-amberAccent transition">Privasi</router-link>
                    <router-link to="/ketentuan" class="hover:text-amberAccent transition">Ketentuan</router-link>
                </nav>
            </div>
        </footer>

        <!-- Modal Keranjang -->
        <div
            v-if="showCartModal"
            @click.self="showCartModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] flex flex-col p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden shrink-0"></div>
                <button type="button" @click="showCartModal = false" aria-label="Tutup keranjang" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Keranjang Belanja</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-4">Daftar aplikasi yang ingin Anda pesan.</p>

                <div class="flex-1 overflow-y-auto divide-y divide-line dark:divide-white/10 border-y border-line dark:border-white/10 py-1 mb-4">
                    <p v-if="shopStore.cart.length === 0" class="py-8 text-center text-sm text-muted dark:text-white/60">
                        Keranjang Anda masih kosong.
                    </p>
                    <div v-for="(item, idx) in shopStore.cart" :key="item.code" class="py-3 flex items-center gap-3">
                        <img :src="item.thumbnail" :alt="item.name" class="w-12 h-12 rounded-lg object-cover border border-line dark:border-white/10 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-medium text-pine dark:text-white truncate">{{ item.name }}</p>
                            <p class="text-xs text-muted dark:text-white/60">{{ item.price }} &times; {{ item.qty }}</p>
                        </div>
                        <button
                            type="button"
                            @click="removeCartItem(idx)"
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
                    :disabled="shopStore.cart.length === 0"
                    @click="checkoutCart"
                    class="w-full py-3 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition disabled:opacity-50"
                >
                    Buat Pesanan &amp; Bayar &rarr;
                </button>
            </div>
        </div>

        <!-- Modal Wishlist -->
        <div
            v-if="showWishlistModal"
            @click.self="showWishlistModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] flex flex-col p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden shrink-0"></div>
                <button type="button" @click="showWishlistModal = false" aria-label="Tutup wishlist" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Wishlist Produk</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-4">Produk yang Anda tandai dengan ikon hati.</p>

                <div class="flex-1 overflow-y-auto divide-y divide-line dark:divide-white/10 border-y border-line dark:border-white/10 py-1">
                    <p v-if="wishlistItems.length === 0" class="py-8 text-center text-sm text-muted dark:text-white/60">
                        Belum ada produk di wishlist.
                    </p>
                    <div v-for="item in wishlistItems" :key="item.code" class="py-3 flex items-center gap-3">
                        <img :src="item.thumbnail" :alt="item.name" class="w-12 h-12 rounded-lg object-cover border border-line dark:border-white/10 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <router-link :to="`/produk/${item.slug}`" @click="showWishlistModal = false" class="font-serif text-sm text-pine dark:text-white hover:text-amberAccent truncate block">
                                {{ item.name }}
                            </router-link>
                            <p class="text-xs font-semibold text-muted dark:text-white/60">{{ item.price }}</p>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <button
                                v-if="item.price !== 'Tanya Harga'"
                                type="button"
                                :disabled="isInCart(item.code)"
                                @click="onAddToCart(item)"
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
                                @click="onToggleWishlist(item)"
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
            v-if="showPreviewModal && product"
            @click.self="showPreviewModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/75 backdrop-blur-xs"
        >
            <div class="relative w-full sm:max-w-3xl max-h-[92vh] flex flex-col bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg overflow-hidden shadow-2xl">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mt-3 mb-1 sm:hidden shrink-0"></div>
                <div class="flex items-center justify-between px-5 py-3.5 border-b border-line dark:border-white/10 bg-soft/70 dark:bg-white/5 shrink-0">
                    <div>
                        <h3 class="font-serif text-lg text-pine dark:text-white leading-tight">{{ product.name }}</h3>
                        <p class="text-xs text-muted dark:text-white/70">{{ product.tagline }}</p>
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
                        :src="galleryImages[previewIdx]"
                        :alt="`${product.name} ${previewIdx + 1}`"
                        @error="onImageError($event, product.name)"
                        class="w-full h-auto max-h-[65vh] object-contain rounded-lg border border-line dark:border-white/10 bg-white select-none"
                    />

                    <button
                        v-if="galleryImages.length > 1"
                        type="button"
                        @click="prevPreviewSlide"
                        aria-label="Foto sebelumnya"
                        class="absolute left-6 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 border border-line text-pine hover:bg-amberAccent hover:text-white hover:border-amberAccent shadow-md flex items-center justify-center text-xl leading-none transition"
                    >
                        &lsaquo;
                    </button>
                    <button
                        v-if="galleryImages.length > 1"
                        type="button"
                        @click="nextPreviewSlide"
                        aria-label="Foto berikutnya"
                        class="absolute right-6 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-white/90 border border-line text-pine hover:bg-amberAccent hover:text-white hover:border-amberAccent shadow-md flex items-center justify-center text-xl leading-none transition"
                    >
                        &rsaquo;
                    </button>
                </div>
                <div class="flex items-center justify-between px-5 py-3 border-t border-line dark:border-white/10 bg-white dark:bg-forest shrink-0">
                    <span class="text-sm font-medium text-muted dark:text-white/70">
                        {{ previewIdx + 1 }} / {{ galleryImages.length }}
                    </span>
                    <div v-if="galleryImages.length > 1" class="flex items-center gap-2">
                        <button
                            v-for="(_, i) in galleryImages"
                            :key="i"
                            type="button"
                            @click="previewIdx = i"
                            :class="['h-2 rounded-full transition-all', i === previewIdx ? 'w-6 bg-amberAccent' : 'w-2 bg-line dark:bg-white/25']"
                        ></button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Bagikan ke Media Sosial -->
        <div
            v-if="showShareModal && product"
            @click.self="showShareModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button
                    type="button"
                    @click="showShareModal = false"
                    aria-label="Tutup"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                >
                    &times;
                </button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Bagikan Produk</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-5">Bagikan {{ product.name }} ke media sosial atau salin tautannya.</p>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 mb-5">
                    <a
                        v-for="item in shareLinks"
                        :key="item.name"
                        :href="item.href"
                        target="_blank"
                        rel="noopener noreferrer"
                        @click="handleShareClick(item)"
                        :class="['px-3 py-2.5 rounded-lg text-xs sm:text-sm font-semibold text-center transition', item.bg]"
                    >
                        {{ item.name }}
                    </a>
                </div>

                <div class="pt-4 border-t border-line dark:border-white/10 space-y-2">
                    <label class="block text-xs font-medium text-muted dark:text-white/70">Tautan Produk</label>
                    <div class="flex gap-2">
                        <input
                            :value="currentShareUrl"
                            type="text"
                            readonly
                            class="flex-1 min-w-0 px-3 py-2 rounded-lg bg-soft dark:bg-white/10 border border-line dark:border-white/15 text-xs text-pine dark:text-white focus:outline-none"
                        />
                        <button
                            type="button"
                            @click="copyShareUrl"
                            class="px-4 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs font-semibold transition shrink-0"
                        >
                            Salin
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Toast Notifikasi -->
        <div
            id="toast"
            :class="[
                'fixed bottom-6 right-5 z-50 bg-pine dark:bg-amberAccent text-white px-4 py-2.5 rounded-lg text-sm font-medium shadow-lg',
                toastVisible ? '' : 'hidden'
            ]"
        >
            <span>{{ toastMessage }}</span>
        </div>
    </div>
</template>
