<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import AdminPagination from '../components/AdminPagination.vue';
import SiteHeader from '../components/SiteHeader.vue';
import { authState, fetchAuthUser, logoutUser } from '../stores/auth';
import { getPendingCheckout } from '../stores/orderCheckout';
import { useIdleLogout } from '../stores/sessionSecurity';

const route = useRoute();
const router = useRouter();

const {
    idleWarningVisible,
    idleCountdown,
    startIdleWatch,
    stayLoggedIn,
    triggerLogout,
} = useIdleLogout({
    router,
    timeoutMinutes: 15,
    warningSeconds: 60,
});

const brandName = ref('Projekrisk');
const acceptCustomOrders = ref(true);
const activeTab = ref('pesanan');
const loading = ref(true);

const reviewModal = reactive({
    open: false,
    orderId: null,
    productId: null,
    productName: '',
    rating: 5,
    author_role: '',
    content: '',
    submitting: false,
});

function openReviewModal(order, prod) {
    reviewModal.orderId = order.dbId;
    reviewModal.productId = prod.productId;
    reviewModal.productName = prod.productName;
    reviewModal.rating = 5;
    reviewModal.author_role = '';
    reviewModal.content = '';
    reviewModal.submitting = false;
    reviewModal.open = true;
}

async function submitDashboardReview() {
    if (!reviewModal.productId || reviewModal.submitting) return;
    if (!reviewModal.content.trim() || reviewModal.content.trim().length < 5) {
        showToast('Ulasan minimal 5 karakter.');
        return;
    }
    reviewModal.submitting = true;
    try {
        const res = await fetch('/api/user/reviews', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                product_id: reviewModal.productId,
                order_id: reviewModal.orderId,
                rating: reviewModal.rating,
                author_role: reviewModal.author_role,
                content: reviewModal.content,
            }),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal mengirim ulasan.');
            return;
        }
        reviewModal.open = false;
        showToast(data.message || 'Ulasan berhasil dikirim!');
        await fetchDashboard();
    } catch {
        showToast('Terjadi kesalahan jaringan.');
    } finally {
        reviewModal.submitting = false;
    }
}

const orders = ref([]);
const payments = ref([]);
const paymentAccounts = ref([]);
const stats = reactive({
    totalOrders: 0,
    paidOrders: 0,
    pendingPayments: 0,
    totalSpentFormatted: 'Rp 0',
});

const ordersPage = ref(1);
const paymentsPage = ref(1);
const PAGE_SIZE = 10;

const activeExpandedRow = ref(null);
function toggleRow(key) {
    activeExpandedRow.value = activeExpandedRow.value === key ? null : key;
}
function isRowExpanded(key) {
    return activeExpandedRow.value === key;
}

const paymentMethods = [
    'Transfer Bank BCA',
    'QRIS',
    'Virtual Account Mandiri',
    'E-Wallet (GoPay/OVO/DANA)',
];

const showPayModal = ref(false);
const selectedOrder = ref(null);
const selectedPaymentMethod = ref(paymentMethods[0]);
const paying = ref(false);
const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;

function showToast(msg) {
    toastMessage.value = msg;
    toastVisible.value = true;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 2800);
}

const paginatedOrders = computed(() => {
    const start = (ordersPage.value - 1) * PAGE_SIZE;
    return orders.value.slice(start, start + PAGE_SIZE);
});

const paginatedPayments = computed(() => {
    const start = (paymentsPage.value - 1) * PAGE_SIZE;
    return payments.value.slice(start, start + PAGE_SIZE);
});

function getStatusClass(status) {
    if (status === 'Baru') return 'bg-amberAccent/15 text-amberAccent';
    if (status === 'Proses') return 'bg-latestBrown/15 text-latestBrown dark:bg-white/10 dark:text-white';
    return 'bg-preorderGreen/20 text-preorderGreen';
}

function getPaymentBadgeClass(paymentStatus) {
    if (paymentStatus === 'Lunas') return 'bg-preorderGreen/20 text-preorderGreen';
    return 'bg-amberAccent/15 text-amberAccent';
}

async function fetchDashboard() {
    loading.value = true;
    try {
        const res = await fetch('/api/user/dashboard', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (res.status === 401) {
            router.replace('/login?redirect=/dasbor');
            return;
        }
        if (!res.ok) return;
        const data = await res.json();
        orders.value = data.orders || [];
        payments.value = data.payments || [];
        paymentAccounts.value = data.paymentAccounts || [];
        if (data.stats) {
            stats.totalOrders = data.stats.totalOrders ?? 0;
            stats.paidOrders = data.stats.paidOrders ?? 0;
            stats.pendingPayments = data.stats.pendingPayments ?? 0;
            stats.totalSpentFormatted = data.stats.totalSpentFormatted || 'Rp 0';
        }
    } finally {
        loading.value = false;
    }
}

function openPayModal(order) {
    selectedOrder.value = order;
    selectedPaymentMethod.value = paymentMethods[0];
    showPayModal.value = true;
}

async function confirmPayment() {
    if (!selectedOrder.value) return;
    paying.value = true;
    try {
        const res = await fetch(`/api/user/orders/${selectedOrder.value.dbId}/pay`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ payment_method: selectedPaymentMethod.value }),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal memproses pembayaran.');
            return;
        }
        showPayModal.value = false;
        showToast(data.message || 'Pembayaran berhasil dikonfirmasi!');
        if (route.query.verified === '1') {
        showToast('Akun Anda berhasil diaktivasi!');
        router.replace('/dasbor');
    }
    startIdleWatch();
    await fetchDashboard();
    } catch {
        showToast('Terjadi kesalahan jaringan.');
    } finally {
        paying.value = false;
    }
}

async function handleLogout() {
    await logoutUser();
    router.push('/');
}

onMounted(async () => {
    const user = await fetchAuthUser();
    if (!user) {
        router.replace('/login?redirect=/dasbor');
        return;
    }
    if (user.isAdmin) {
        router.replace('/admin');
        return;
    }
    const pendingCheckout = getPendingCheckout();
    if (pendingCheckout?.autoSubmit) {
        router.replace('/checkout?resume=1');
        return;
    }
    try {
        const homeRes = await fetch('/api/home');
        if (homeRes.ok) {
            const homeData = await homeRes.json();
            if (homeData.settings) {
                brandName.value = homeData.settings.brandName || 'Projekrisk';
                acceptCustomOrders.value = homeData.settings.acceptCustomOrders ?? true;
            }
        }
    } catch {

    }
    if (route.query.verified === '1') {
        showToast('Akun Anda berhasil diaktivasi!');
        router.replace('/dasbor');
    }
    startIdleWatch();
    await fetchDashboard();
});
</script>

<template>
    <div class="min-h-screen flex flex-col bg-soft/40 dark:bg-pine/20 transition-colors duration-200">
        <SiteHeader
            :brand-name="brandName"
            :accept-custom-orders="acceptCustomOrders"
            @open-cart="router.push('/produk')"
            @open-wishlist="router.push('/produk')"
        />

        <main class="flex-1 w-full max-w-[1000px] mx-auto px-5 sm:px-8 py-8 pb-24 md:pb-14 space-y-6">

            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="flex flex-col sm:flex-row items-start sm:items-center gap-3 sm:gap-4 min-w-0">
                    <img
                        v-if="authState.user?.avatar"
                        :src="authState.user.avatar"
                        :alt="authState.user?.name"
                        class="w-12 h-12 rounded-full object-cover border border-line dark:border-white/15 shrink-0"
                    />
                    <div
                        v-else
                        class="w-12 h-12 rounded-full bg-amberAccent text-white font-serif text-lg flex items-center justify-center shrink-0"
                    >
                        {{ (authState.user?.name || 'U').slice(0, 2).toUpperCase() }}
                    </div>
                    <div class="min-w-0 w-full sm:w-auto">
                        <h1 class="font-serif text-xl sm:text-2xl text-pine dark:text-white truncate">{{ authState.user?.name || 'Pelanggan' }}</h1>
                        <p class="text-xs sm:text-sm text-muted dark:text-white/65 truncate">{{ authState.user?.email }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2.5 self-start sm:self-auto">
                    <router-link
                        to="/produk"
                        class="px-4 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition"
                    >
                        + Pesan Produk
                    </router-link>
                    <button
                        type="button"
                        @click="handleLogout"
                        class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-xs sm:text-sm font-medium text-pine dark:text-white hover:border-red-500 hover:text-red-600 transition"
                    >
                        Keluar
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-4 sm:p-5">
                    <p class="text-xs text-muted dark:text-white/60">Total Pesanan</p>
                    <p class="font-serif text-2xl sm:text-3xl text-pine dark:text-white mt-1">{{ stats.totalOrders }}</p>
                </div>
                <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-4 sm:p-5">
                    <p class="text-xs text-muted dark:text-white/60">Menunggu Bayar</p>
                    <p class="font-serif text-2xl sm:text-3xl text-amberAccent mt-1">{{ stats.pendingPayments }}</p>
                </div>
                <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-4 sm:p-5">
                    <p class="text-xs text-muted dark:text-white/60">Pesanan Lunas</p>
                    <p class="font-serif text-2xl sm:text-3xl text-preorderGreen mt-1">{{ stats.paidOrders }}</p>
                </div>
                <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-4 sm:p-5">
                    <p class="text-xs text-muted dark:text-white/60">Total Dibayar</p>
                    <p class="font-serif text-xl sm:text-2xl text-pine dark:text-white mt-1 truncate">{{ stats.totalSpentFormatted }}</p>
                </div>
            </div>

            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl overflow-hidden">
                <div class="border-b border-line dark:border-white/10 px-4 sm:px-6 flex items-center gap-6 bg-soft/40 dark:bg-white/5">
                    <button
                        type="button"
                        @click="activeTab = 'pesanan'"
                        :class="[
                            'py-3.5 text-sm font-semibold border-b-2 transition',
                            activeTab === 'pesanan'
                                ? 'border-amberAccent text-pine dark:text-white'
                                : 'border-transparent text-muted dark:text-white/60 hover:text-pine dark:hover:text-white'
                        ]"
                    >
                        Pesanan ({{ orders.length }})
                    </button>
                    <button
                        type="button"
                        @click="activeTab = 'pembayaran'"
                        :class="[
                            'py-3.5 text-sm font-semibold border-b-2 transition',
                            activeTab === 'pembayaran'
                                ? 'border-amberAccent text-pine dark:text-white'
                                : 'border-transparent text-muted dark:text-white/60 hover:text-pine dark:hover:text-white'
                        ]"
                    >
                        Riwayat ({{ payments.length }})
                    </button>
                </div>

                <div v-if="loading" class="p-10 text-center text-sm text-muted dark:text-white/60">
                    Memuat data dasbor...
                </div>

                <template v-else-if="activeTab === 'pesanan'">
                    <div>
                        <table class="w-full text-sm text-left">
                            <thead class="bg-soft/60 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                <tr>
                                    <th class="px-4 sm:px-6 py-3.5 font-medium">Pesanan</th>
                                    <th class="hidden sm:table-cell px-4 py-3.5 font-medium">Nominal</th>
                                    <th class="hidden md:table-cell px-4 py-3.5 font-medium">Status</th>
                                    <th class="hidden md:table-cell px-4 sm:px-6 py-3.5 font-medium text-right">Aksi</th>
                                    <th class="md:hidden px-3 py-3.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line dark:divide-white/10">
                                <tr v-if="orders.length === 0">
                                    <td colspan="5" class="px-6 py-10 text-center text-muted dark:text-white/60">
                                        Belum ada pesanan. <router-link to="/produk" class="text-amberAccent font-semibold hover:underline">Jelajahi katalog produk</router-link>.
                                    </td>
                                </tr>
                                <template v-for="o in paginatedOrders" :key="o.id">
                                    <tr class="hover:bg-soft/40 dark:hover:bg-white/5 transition">
                                        <td class="px-4 sm:px-6 py-3.5">
                                            <span class="block text-[11px] font-medium text-muted dark:text-white/55">{{ o.id }} &middot; {{ o.date }}</span>
                                            <span class="font-medium text-pine dark:text-white block">{{ o.product }}</span>
                                            <span v-if="o.activeUntil" class="inline-block mt-0.5 text-[11px] font-medium text-preorderGreen">
                                                Aktif s/d {{ o.activeUntil }}
                                            </span>
                                            <span v-else-if="o.durationLabel" class="inline-block mt-0.5 text-[11px] text-muted dark:text-white/55">
                                                Durasi: {{ o.durationLabel }}
                                            </span>
                                            <span class="sm:hidden text-xs font-semibold text-pine dark:text-amberAccent block mt-0.5">{{ o.totalAmountFormatted || o.price }}</span>
                                        </td>
                                        <td class="hidden sm:table-cell px-4 py-3.5 font-semibold text-pine dark:text-white whitespace-nowrap">{{ o.totalAmountFormatted || o.price }}</td>
                                        <td class="hidden md:table-cell px-4 py-3.5 whitespace-nowrap">
                                            <span :class="['px-2.5 py-0.5 rounded-full text-xs font-semibold', getPaymentBadgeClass(o.paymentStatus)]">{{ o.paymentStatus }}</span>
                                        </td>
                                        <td class="hidden md:table-cell px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <router-link
                                                    :to="`/invoice/${o.invoiceCode || o.id}`"
                                                    class="px-3 py-1.5 rounded-lg border border-line dark:border-white/15 text-xs font-semibold text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                                                >
                                                    Invoice
                                                </router-link>
                                                <a
                                                    v-for="file in (o.paymentStatus === 'Lunas' ? (o.downloadableFiles || []) : [])"
                                                    :key="file.productId"
                                                    :href="file.downloadUrl"
                                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs font-semibold transition"
                                                >
                                                    <svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                                    </svg>
                                                    <span>Unduh</span>
                                                </a>
                                                <template v-for="rp in (o.paymentStatus === 'Lunas' ? (o.reviewableProducts || []) : [])" :key="`rev-${rp.productId}`">
                                                    <button
                                                        v-if="!rp.reviewed"
                                                        type="button"
                                                        @click="openReviewModal(o, rp)"
                                                        class="px-3 py-1.5 rounded-lg border border-amberAccent text-amberAccent hover:bg-amberAccent/10 text-xs font-semibold transition"
                                                    >
                                                        Beri Ulasan
                                                    </button>
                                                    <span
                                                        v-else
                                                        class="px-2.5 py-1 rounded-lg bg-soft dark:bg-white/10 text-[11px] font-medium text-muted dark:text-white/70"
                                                    >
                                                        {{ rp.reviewStatus }}
                                                    </span>
                                                </template>
                                            </div>
                                        </td>
                                        <td class="md:hidden px-3 py-3.5 text-right">
                                            <button
                                                type="button"
                                                @click="toggleRow(`ord-${o.id}`)"
                                                aria-label="Detail pesanan"
                                                class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70"
                                            >
                                                <svg :class="['w-4 h-4 transition-transform duration-300', isRowExpanded(`ord-${o.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr class="md:hidden bg-soft/40 dark:bg-white/5 border-0">
                                        <td colspan="5" class="p-0 border-0">
                                            <div class="table-collapse-body" :data-open="isRowExpanded(`ord-${o.id}`) ? 'true' : 'false'">
                                                <div class="table-collapse-inner">
                                                    <div class="px-4 py-3 text-xs space-y-2 border-t border-line/60 dark:border-white/10">
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Status</span>
                                                            <span :class="['px-2 py-0.5 rounded-full text-[11px] font-semibold', getPaymentBadgeClass(o.paymentStatus)]">{{ o.paymentStatus }}</span>
                                                        </div>
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Tanggal</span>
                                                            <span class="text-pine dark:text-white font-medium">{{ o.date }}</span>
                                                        </div>
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Nominal</span>
                                                            <span class="text-pine dark:text-white font-semibold">{{ o.totalAmountFormatted || o.price }}</span>
                                                        </div>
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Proses</span>
                                                            <span :class="['px-2 py-0.5 rounded-full text-[11px] font-semibold', getStatusClass(o.status)]">{{ o.status }}</span>
                                                        </div>
                                                        <div v-if="o.activeUntil || o.durationLabel" class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Masa Aktif</span>
                                                            <span class="text-pine dark:text-white font-medium">{{ o.activeUntil ? `s/d ${o.activeUntil}` : o.durationLabel }}</span>
                                                        </div>
                                                        <div class="pt-1 flex flex-wrap justify-end gap-2">
                                                            <router-link
                                                                :to="`/invoice/${o.invoiceCode || o.id}`"
                                                                class="px-3 py-1.5 rounded-lg border border-line dark:border-white/15 text-xs font-semibold text-pine dark:text-white"
                                                            >
                                                                Invoice
                                                            </router-link>
                                                            <a
                                                                v-for="file in (o.paymentStatus === 'Lunas' ? (o.downloadableFiles || []) : [])"
                                                                :key="file.productId"
                                                                :href="file.downloadUrl"
                                                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-amberAccent text-white text-xs font-semibold"
                                                            >
                                                                <span>Unduh</span>
                                                            </a>
                                                            <template v-for="rp in (o.paymentStatus === 'Lunas' ? (o.reviewableProducts || []) : [])" :key="`mrev-${rp.productId}`">
                                                                <button
                                                                    v-if="!rp.reviewed"
                                                                    type="button"
                                                                    @click="openReviewModal(o, rp)"
                                                                    class="px-3 py-1.5 rounded-lg border border-amberAccent text-amberAccent text-xs font-semibold"
                                                                >
                                                                    Beri Ulasan
                                                                </button>
                                                                <span
                                                                    v-else
                                                                    class="px-2.5 py-1 rounded-lg bg-white dark:bg-forest text-[11px] text-muted dark:text-white/70"
                                                                >
                                                                    {{ rp.reviewStatus }}
                                                                </span>
                                                            </template>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination v-model:page="ordersPage" :total="orders.length" :per-page="PAGE_SIZE" />
                </template>

                <!-- Tab 2: Riwayat Pembayaran -->
                <template v-else>
                    <div>
                        <table class="w-full text-sm text-left">
                            <thead class="bg-soft/60 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                <tr>
                                    <th class="px-4 sm:px-6 py-3.5 font-medium">Pembayaran</th>
                                    <th class="hidden sm:table-cell px-4 py-3.5 font-medium">Nominal</th>
                                    <th class="hidden md:table-cell px-4 sm:px-6 py-3.5 font-medium text-right">Status</th>
                                    <th class="md:hidden px-3 py-3.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line dark:divide-white/10">
                                <tr v-if="payments.length === 0">
                                    <td colspan="4" class="px-6 py-10 text-center text-muted dark:text-white/60">
                                        Belum ada riwayat pembayaran tercatat.
                                    </td>
                                </tr>
                                <template v-for="p in paginatedPayments" :key="p.id">
                                    <tr class="hover:bg-soft/40 dark:hover:bg-white/5 transition">
                                        <td class="px-4 sm:px-6 py-3.5">
                                            <span class="block text-[11px] font-medium text-muted dark:text-white/55">{{ p.paymentReference || p.id }} &middot; {{ p.paidAt || p.date }}</span>
                                            <span class="font-medium text-pine dark:text-white block">{{ p.product }}</span>
                                            <span class="text-xs text-muted dark:text-white/60 block">{{ p.paymentMethod || '-' }}</span>
                                        </td>
                                        <td class="hidden sm:table-cell px-4 py-3.5 font-semibold text-pine dark:text-white whitespace-nowrap">{{ p.totalAmountFormatted || p.price }}</td>
                                        <td class="hidden md:table-cell px-4 sm:px-6 py-3.5 text-right whitespace-nowrap">
                                            <span :class="['px-2.5 py-0.5 rounded-full text-xs font-semibold', getPaymentBadgeClass(p.paymentStatus)]">
                                                {{ p.paymentStatus }}
                                            </span>
                                        </td>
                                        <td class="md:hidden px-3 py-3.5 text-right">
                                            <button
                                                type="button"
                                                @click="toggleRow(`pay-${p.id}`)"
                                                aria-label="Detail pembayaran"
                                                class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70"
                                            >
                                                <svg :class="['w-4 h-4 transition-transform duration-300', isRowExpanded(`pay-${p.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr class="md:hidden bg-soft/40 dark:bg-white/5 border-0">
                                        <td colspan="4" class="p-0 border-0">
                                            <div class="table-collapse-body" :data-open="isRowExpanded(`pay-${p.id}`) ? 'true' : 'false'">
                                                <div class="table-collapse-inner">
                                                    <div class="px-4 py-3 text-xs space-y-2 border-t border-line/60 dark:border-white/10">
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Status</span>
                                                            <span :class="['px-2 py-0.5 rounded-full text-[11px] font-semibold', getPaymentBadgeClass(p.paymentStatus)]">{{ p.paymentStatus }}</span>
                                                        </div>
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Metode</span>
                                                            <span class="text-pine dark:text-white font-medium">{{ p.paymentMethod || '-' }}</span>
                                                        </div>
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Waktu Bayar</span>
                                                            <span class="text-pine dark:text-white/85">{{ p.paidAt || p.date }}</span>
                                                        </div>
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Nominal</span>
                                                            <span class="text-pine dark:text-white font-semibold">{{ p.totalAmountFormatted || p.price }}</span>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <AdminPagination v-model:page="paymentsPage" :total="payments.length" :per-page="PAGE_SIZE" />
                </template>
            </div>
        </main>

        <!-- Modal Ulasan Produk -->
        <div
            v-if="reviewModal.open"
            @click.self="reviewModal.open = false"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/55 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-xl w-full sm:max-w-md p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button
                    type="button"
                    @click="reviewModal.open = false"
                    aria-label="Tutup"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                >
                    &times;
                </button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Beri Ulasan Produk</h3>
                <p class="text-xs sm:text-sm text-muted dark:text-white/70 mb-4">
                    {{ reviewModal.productName }} &middot; Ulasan hanya dapat dikirim 1 kali dan menunggu persetujuan admin.
                </p>

                <form @submit.prevent="submitDashboardReview" class="space-y-4">
                    <div>
                        <label class="block text-xs font-medium text-muted dark:text-white/70 mb-1">Rating</label>
                        <div class="flex items-center gap-1.5">
                            <button
                                v-for="star in 5"
                                :key="star"
                                type="button"
                                @click="reviewModal.rating = star"
                                :aria-label="`${star} bintang`"
                                :class="['text-2xl leading-none transition', star <= reviewModal.rating ? 'text-amberAccent' : 'text-line dark:text-white/25']"
                            >
                                ★
                            </button>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-medium text-muted dark:text-white/70 mb-1">Profesi / Instansi (Opsional)</label>
                        <input
                            v-model="reviewModal.author_role"
                            type="text"
                            placeholder="misal: Pemilik Usaha, Developer"
                            class="w-full px-3 py-2 rounded-lg border border-line dark:border-white/15 bg-white dark:bg-pine/30 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent"
                        />
                    </div>

                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-xs font-medium text-muted dark:text-white/70">Ulasan Anda *</label>
                            <span class="text-[11px] text-muted dark:text-white/55">{{ reviewModal.content.length }}/250 karakter</span>
                        </div>
                        <textarea
                            v-model="reviewModal.content"
                            rows="3"
                            maxlength="250"
                            required
                            placeholder="Bagikan pengalaman Anda menggunakan produk ini..."
                            class="w-full px-3 py-2 rounded-lg border border-line dark:border-white/15 bg-white dark:bg-pine/30 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent resize-none"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-1">
                        <button
                            type="button"
                            @click="reviewModal.open = false"
                            class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-xs sm:text-sm font-medium text-muted dark:text-white/75"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            :disabled="reviewModal.submitting"
                            class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 disabled:opacity-60 text-white text-xs sm:text-sm font-semibold transition"
                        >
                            {{ reviewModal.submitting ? 'Mengirim...' : 'Kirim Ulasan' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Pembayaran Pesanan -->
        <div
            v-if="showPayModal && selectedOrder"
            @click.self="showPayModal = false"
            class="fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/55 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-xl w-full sm:max-w-md p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button
                    type="button"
                    @click="showPayModal = false"
                    aria-label="Tutup"
                    class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                >
                    &times;
                </button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Pembayaran Pesanan</h3>
                <p class="text-xs sm:text-sm text-muted dark:text-white/70 mb-4">
                    {{ selectedOrder.id }} &middot; {{ selectedOrder.product }}
                </p>

                <div class="p-3.5 rounded-lg bg-soft/60 dark:bg-white/5 border border-line dark:border-white/10 mb-4 flex items-center justify-between">
                    <span class="text-xs text-muted dark:text-white/65">Total Tagihan</span>
                    <span class="font-serif text-xl text-pine dark:text-white">{{ selectedOrder.price }}</span>
                </div>

                <div v-if="paymentAccounts.length > 0" class="mb-4 p-3 rounded-lg bg-soft/40 dark:bg-white/5 border border-line dark:border-white/10 space-y-1.5">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-muted dark:text-white/60">Rekening Tujuan Transfer</p>
                    <div v-for="acc in paymentAccounts" :key="acc.id" class="flex items-center justify-between gap-2 text-xs">
                        <span class="font-semibold text-pine dark:text-white">{{ acc.bank_name }}</span>
                        <span class="font-mono text-pine dark:text-white/90">{{ acc.account_number }} <span class="text-muted dark:text-white/60 font-sans">({{ acc.account_holder }})</span></span>
                    </div>
                </div>

                <form @submit.prevent="confirmPayment" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-2">Pilih Metode Pembayaran</label>
                        <div class="space-y-2">
                            <label
                                v-for="method in paymentMethods"
                                :key="method"
                                :class="[
                                    'flex items-center gap-3 p-3 rounded-lg border cursor-pointer transition text-sm',
                                    selectedPaymentMethod === method
                                        ? 'border-amberAccent bg-amberAccent/10 text-pine dark:text-white font-medium'
                                        : 'border-line dark:border-white/15 text-muted dark:text-white/75 hover:border-amberAccent/60'
                                ]"
                            >
                                <input
                                    type="radio"
                                    :value="method"
                                    v-model="selectedPaymentMethod"
                                    class="accent-amberAccent"
                                />
                                <span>{{ method }}</span>
                            </label>
                        </div>
                    </div>

                    <button
                        type="submit"
                        :disabled="paying"
                        class="w-full h-11 rounded-lg bg-amberAccent hover:bg-amber-600 disabled:opacity-60 text-white text-sm font-semibold transition"
                    >
                        {{ paying ? 'Memproses Pembayaran...' : 'Konfirmasi & Bayar Sekarang' }}
                    </button>
                </form>
            </div>
        </div>

        <!-- Modal Peringatan Sesi Idle -->
        <div
            v-if="idleWarningVisible"
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/65 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl w-full max-w-sm p-6 shadow-2xl space-y-4">
                <h3 class="font-serif text-xl text-pine dark:text-white">Sesi Akan Berakhir</h3>
                <p class="text-sm text-muted dark:text-white/75 leading-relaxed">
                    Tidak ada aktivitas terdeteksi. Demi keamanan, Anda akan keluar otomatis dalam
                    <span class="font-bold text-amberAccent">{{ idleCountdown }} detik</span>.
                </p>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button type="button" @click="triggerLogout(true)" class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-xs sm:text-sm font-medium text-muted dark:text-white/75">
                        Keluar Sekarang
                    </button>
                    <button type="button" @click="stayLoggedIn" class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition">
                        Tetap Masuk
                    </button>
                </div>
            </div>
        </div>

        <!-- Toast Notifikasi -->
        <div
            v-if="toastVisible"
            class="fixed bottom-20 md:bottom-6 right-5 z-50 px-4 py-3 rounded-lg bg-forest dark:bg-amberAccent text-white text-sm font-medium shadow-xl border border-white/10"
        >
            {{ toastMessage }}
        </div>
    </div>
</template>
