<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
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
const officialEmail = ref('admin@projekrisk.id');
const acceptCustomOrders = ref(true);
const allProducts = ref([]);

const showCartModal = ref(false);
const showWishlistModal = ref(false);

const consultForm = reactive({
    nama: '',
    instansi: '',
    wa: '',
    produkPilihan: '',
    detail: '',
});

const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;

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

async function recordPublicOrder(client, product, price = 'Konsultasi', notes = '') {
    try {
        await fetch('/api/orders', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify({ client, product, price, notes }),
        });
    } catch {

    }
}

async function submitConsultForm() {
    const clientLabel = consultForm.instansi ? `${consultForm.nama} (${consultForm.instansi})` : consultForm.nama;
    await createDashboardOrder({
        router,
        showToast,
        product: consultForm.produkPilihan || 'Aplikasi Kustom',
        price: 'Konsultasi',
        notes: `Kontak: ${consultForm.wa}\n${consultForm.detail}`,
        clientOverride: clientLabel,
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

async function loadContactInfo() {
    try {
        const res = await fetch('/api/home');
        if (!res.ok) return;
        const data = await res.json();
        allProducts.value = data.products || [];
        if (data.settings) {
            brandName.value = data.settings.brandName || 'Projekrisk';
            whatsappNumber.value = data.settings.whatsappNumber || '6281234567890';
            officialEmail.value = data.settings.officialEmail || 'admin@projekrisk.id';
            acceptCustomOrders.value = data.settings.acceptCustomOrders ?? true;
        }
    } catch {

    }
}

onMounted(() => {
    loadContactInfo();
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

        <section class="w-full bg-forest text-white border-b border-white/10">
            <div class="max-w-[1000px] mx-auto px-5 sm:px-8 py-10 sm:py-12">
                <nav aria-label="Breadcrumb" class="flex items-center gap-2 text-xs text-white/60 mb-3">
                    <router-link to="/" class="hover:text-amberAccent transition">Beranda</router-link>
                    <span>/</span>
                    <span class="text-white">Kontak</span>
                </nav>
                <h1 class="font-serif text-3xl sm:text-5xl text-white leading-tight mb-3">
                    Kontak &amp; Konsultasi
                </h1>
                <p class="text-sm sm:text-base text-white/70 max-w-xl leading-relaxed">
                    Diskusikan kebutuhan aplikasi siap pakai maupun pengembangan kustom bersama tim {{ brandName }}.
                </p>
            </div>
        </section>

        <main class="flex-1 bg-soft/60 dark:bg-forest/35 py-12 sm:py-16">
            <div class="max-w-[1000px] mx-auto px-5 sm:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12">

                <div class="lg:col-span-4 space-y-6">
                    <div>
                        <h2 class="font-serif text-2xl sm:text-3xl text-pine dark:text-white mb-2.5">Pesan &amp; Konsultasi</h2>
                        <p class="text-sm text-muted dark:text-white/70 leading-relaxed">
                            Ceritakan singkat kebutuhan Anda. Formulir akan langsung menyiapkan pesan ke WhatsApp kami.
                        </p>
                    </div>

                    <div class="text-sm text-muted dark:text-white/70 space-y-3 border-t border-line dark:border-white/10 pt-5">
                        <div>
                            <p class="text-xs text-muted dark:text-white/50">Email Resmi</p>
                            <a :href="`mailto:${officialEmail}`" class="font-semibold text-pine dark:text-white hover:text-amberAccent transition">
                                {{ officialEmail }}
                            </a>
                        </div>
                        <div>
                            <p class="text-xs text-muted dark:text-white/50">WhatsApp Admin</p>
                            <a :href="`https://wa.me/${whatsappNumber}`" target="_blank" class="font-semibold text-pine dark:text-white hover:text-amberAccent transition">
                                +{{ whatsappNumber }}
                            </a>
                        </div>
                        <div>
                            <p class="text-xs text-muted dark:text-white/50">Jam Layanan</p>
                            <p class="font-semibold text-pine dark:text-white">Senin – Sabtu, 08.00 – 17.00 WIB</p>
                        </div>
                    </div>

                    <div class="text-sm text-muted dark:text-white/70 space-y-2 border-t border-line dark:border-white/10 pt-4">
                        <p><span class="text-pine dark:text-white font-semibold">Cakupan:</span> Siap pakai &amp; kustom</p>
                        <p><span class="text-pine dark:text-white font-semibold">Perangkat:</span> Web, desktop, &amp; mobile</p>
                    </div>
                </div>

                <div class="lg:col-span-8 bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg p-6 sm:p-8 shadow-xs">
                    <form @submit.prevent="submitConsultForm" class="space-y-6">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label for="nama" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nama Lengkap *</label>
                                <input v-model="consultForm.nama" type="text" id="nama" required placeholder="Budi Santoso" class="line-input w-full py-2.5 text-sm" />
                            </div>
                            <div>
                                <label for="instansi" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Usaha / Instansi</label>
                                <input v-model="consultForm.instansi" type="text" id="instansi" placeholder="Toko Sinar Abadi" class="line-input w-full py-2.5 text-sm" />
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label for="wa" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nomor WhatsApp *</label>
                                <input v-model="consultForm.wa" type="tel" id="wa" required placeholder="0812xxxxxxxx" class="line-input w-full py-2.5 text-sm" />
                            </div>
                            <div>
                                <label for="produk-pilihan" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Produk / Layanan</label>
                                <input v-model="consultForm.produkPilihan" type="text" id="produk-pilihan" placeholder="RiskPOS / Kustom" class="line-input w-full py-2.5 text-sm" />
                            </div>
                        </div>

                        <div>
                            <label for="detail" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Kebutuhan &amp; Alur Kerja *</label>
                            <textarea
                                v-model="consultForm.detail"
                                id="detail"
                                rows="4"
                                required
                                placeholder="Jelaskan singkat fitur utama dan siapa saja penggunanya..."
                                class="line-input w-full py-2.5 text-sm resize-none"
                            ></textarea>
                        </div>

                        <div class="pt-1">
                            <button type="submit" class="px-7 py-3 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">
                                Kirim Pesanan &amp; Konsultasi &rarr;
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </main>

        <footer class="border-t border-line dark:border-white/10 py-8 bg-white dark:bg-forest">
            <div class="max-w-[1000px] mx-auto px-5 sm:px-8 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-muted dark:text-white/60">
                <div class="flex items-center gap-3">
                    <span class="font-serif text-lg text-pine dark:text-white">{{ brandName }}<span class="text-amberAccent">.</span></span>
                    <span>&copy; {{ currentYear }}</span>
                </div>
                <nav class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2">
                    <router-link to="/#layanan" class="hover:text-amberAccent transition">Layanan</router-link>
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
