<script setup>
import { computed, onMounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import SiteHeader from '../components/SiteHeader.vue';
import { authState, fetchAuthUser } from '../stores/auth';
import {
    clearCartIfRequested,
    clearPendingCheckout,
    formatRupiahNumber,
    getPendingCheckout,
    updatePendingCheckout,
} from '../stores/orderCheckout';

const route = useRoute();
const router = useRouter();

const brandName = ref('Projekrisk');
const acceptCustomOrders = ref(true);
const paymentAccounts = ref([]);
const selectedAccountId = ref('');
const pending = ref(getPendingCheckout());
const submitting = ref(false);
const errorMessage = ref('');

const selectedAccount = computed(() =>
    paymentAccounts.value.find((a) => a.id === selectedAccountId.value) || paymentAccounts.value[0] || null
);

const productSummaryText = computed(() => {
    if (!pending.value) return '';
    return pending.value.items
        .map((i) => (i.qty > 1 ? `${i.name} x${i.qty}` : i.name))
        .join(', ');
});

const subtotalFormatted = computed(() => {
    if (!pending.value || pending.value.subtotal <= 0) {
        return pending.value?.items?.[0]?.price || 'Konsultasi';
    }
    return formatRupiahNumber(pending.value.subtotal);
});

const totalFormatted = computed(() => {
    if (!pending.value || pending.value.subtotal <= 0) {
        return pending.value?.items?.[0]?.price || 'Konsultasi';
    }
    return formatRupiahNumber(pending.value.totalAmount);
});

async function submitCheckoutOrder() {
    if (!pending.value || !selectedAccount.value) return;

    updatePendingCheckout({
        selectedAccountId: selectedAccount.value.id,
        autoSubmit: true,
    });

    if (!authState.loaded) {
        await fetchAuthUser();
    }

    if (!authState.user) {
        router.push({
            path: '/login',
            query: { redirect: '/checkout?resume=1' },
        });
        return;
    }

    submitting.value = true;
    errorMessage.value = '';
    try {
        const res = await fetch('/api/orders', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                client: authState.user.name,
                product: productSummaryText.value,
                price: subtotalFormatted.value,
                price_numeric: pending.value.subtotal || 0,
                duration_label: pending.value.items?.[0]?.durationLabel || null,
                duration_days: pending.value.items?.[0]?.durationDays || null,
                unique_code: pending.value.uniqueCode || 0,
                payment_method: selectedAccount.value.bank_name,
                payment_account_bank: selectedAccount.value.bank_name,
                payment_account_number: selectedAccount.value.account_number,
                payment_account_holder: selectedAccount.value.account_holder,
                notes: pending.value.notes || '',
            }),
        });
        const data = await res.json();
        if (!res.ok) {
            errorMessage.value = data.message || 'Gagal memproses checkout pesanan.';
            return;
        }

        const shouldClearCart = Boolean(pending.value.clearCart);
        clearPendingCheckout();
        clearCartIfRequested(shouldClearCart);

        router.replace(`/invoice/${data.invoiceCode || data.code}`);
    } catch {
        errorMessage.value = 'Terjadi kesalahan jaringan. Silakan coba lagi.';
    } finally {
        submitting.value = false;
    }
}

onMounted(async () => {
    pending.value = getPendingCheckout();
    await fetchAuthUser();

    try {
        const res = await fetch('/api/home');
        if (res.ok) {
            const data = await res.json();
            paymentAccounts.value = data.paymentAccounts || [];
            if (data.settings) {
                brandName.value = data.settings.brandName || 'Projekrisk';
                acceptCustomOrders.value = data.settings.acceptCustomOrders ?? true;
            }
        }
    } catch {

    }

    if (pending.value?.selectedAccountId && paymentAccounts.value.some((a) => a.id === pending.value.selectedAccountId)) {
        selectedAccountId.value = pending.value.selectedAccountId;
    } else if (paymentAccounts.value.length > 0) {
        selectedAccountId.value = paymentAccounts.value[0].id;
    }

    if (
        pending.value &&
        authState.user &&
        (route.query.resume === '1' || pending.value.autoSubmit) &&
        selectedAccount.value
    ) {
        await submitCheckoutOrder();
    }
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

        <main class="flex-1 w-full max-w-[1000px] mx-auto px-5 sm:px-8 py-8 pb-24 md:pb-14">
            <div v-if="!pending" class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-10 text-center space-y-4">
                <h1 class="font-serif text-2xl text-pine dark:text-white">Keranjang Checkout Kosong</h1>
                <p class="text-sm text-muted dark:text-white/65">Silakan pilih produk atau layanan terlebih dahulu sebelum melakukan checkout.</p>
                <router-link
                    to="/produk"
                    class="inline-flex px-5 py-2.5 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition"
                >
                    Lihat Katalog Produk
                </router-link>
            </div>

            <div v-else class="space-y-6">
                <div>
                    <h1 class="font-serif text-2xl sm:text-3xl text-pine dark:text-white">Checkout Pesanan</h1>
                    <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-1">
                        Pilih rekening tujuan pembayaran. Kode unik 3 digit otomatis ditambahkan untuk memudahkan verifikasi.
                    </p>
                </div>

                <div
                    v-if="errorMessage"
                    class="px-4 py-3 rounded-lg bg-red-500/10 border border-red-500/30 text-xs sm:text-sm text-red-600 dark:text-red-400"
                >
                    {{ errorMessage }}
                </div>

                <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-5 sm:p-6">
                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
                        <div class="lg:col-span-7 space-y-6">
                            <div class="space-y-4">
                                <h2 class="font-serif text-lg text-pine dark:text-white">1. Pilih Rekening Pembayaran</h2>

                                <div v-if="paymentAccounts.length === 0" class="text-sm text-muted dark:text-white/60 py-4">
                                    Belum ada rekening pembayaran aktif. Hubungi admin.
                                </div>

                                <div v-else class="space-y-2.5">
                                    <div
                                        v-for="acc in paymentAccounts"
                                        :key="acc.id"
                                        @click="selectedAccountId = acc.id"
                                        :class="[
                                            'flex items-center justify-between gap-3.5 p-4 rounded-xl border cursor-pointer transition',
                                            selectedAccountId === acc.id
                                                ? 'border-amberAccent bg-amberAccent/10'
                                                : 'border-line dark:border-white/15 hover:border-amberAccent/60'
                                        ]"
                                    >
                                        <div class="min-w-0 flex-1">
                                            <p class="font-semibold text-sm text-pine dark:text-white">{{ acc.bank_name }}</p>
                                            <p class="font-mono text-sm text-amberAccent font-bold mt-0.5">{{ acc.account_number }}</p>
                                            <p class="text-xs text-muted dark:text-white/65 mt-0.5">a.n. {{ acc.account_holder }}</p>
                                        </div>
                                        <button
                                            type="button"
                                            role="switch"
                                            :aria-checked="selectedAccountId === acc.id"
                                            :aria-label="`Pilih rekening ${acc.bank_name}`"
                                            @click.stop="selectedAccountId = acc.id"
                                            :class="[
                                                'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none',
                                                selectedAccountId === acc.id ? 'bg-amberAccent' : 'bg-line dark:bg-white/20'
                                            ]"
                                        >
                                            <span
                                                :class="[
                                                    'pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out',
                                                    selectedAccountId === acc.id ? 'translate-x-5' : 'translate-x-0'
                                                ]"
                                            ></span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-5 border-t border-line dark:border-white/10 space-y-3">
                                <h2 class="font-serif text-lg text-pine dark:text-white">2. Rincian Produk</h2>
                                <div class="divide-y divide-line dark:divide-white/10">
                                    <div v-for="(item, idx) in pending.items" :key="idx" class="py-3 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="font-medium text-sm text-pine dark:text-white">{{ item.name }}</p>
                                            <p class="text-xs text-muted dark:text-white/60">
                                                Jumlah: {{ item.qty }}
                                                <template v-if="item.durationLabel"> &middot; Durasi: {{ item.durationLabel }}</template>
                                            </p>
                                        </div>
                                        <span class="font-semibold text-sm text-pine dark:text-white whitespace-nowrap">{{ item.price }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5 pt-5 lg:pt-0 border-t lg:border-t-0 lg:border-l border-line dark:border-white/10 lg:pl-7 space-y-4">
                            <h2 class="font-serif text-lg text-pine dark:text-white">Ringkasan Pembayaran</h2>

                            <div class="space-y-2.5 text-sm border-y border-line dark:border-white/10 py-4">
                                <div class="flex items-center justify-between text-muted dark:text-white/75">
                                    <span>Subtotal</span>
                                    <span class="font-medium text-pine dark:text-white">{{ subtotalFormatted }}</span>
                                </div>
                                <div v-if="pending.subtotal > 0" class="flex items-center justify-between text-muted dark:text-white/75">
                                    <span>Kode Unik (3 Digit)</span>
                                    <span class="font-semibold text-amberAccent">+ Rp {{ pending.uniqueCode }}</span>
                                </div>
                                <div class="flex items-center justify-between pt-2 border-t border-line/60 dark:border-white/10">
                                    <span class="font-semibold text-pine dark:text-white">Total Transfer</span>
                                    <span class="font-serif text-2xl text-pine dark:text-white">{{ totalFormatted }}</span>
                                </div>
                            </div>

                            <div v-if="!authState.user" class="p-3 rounded-lg bg-amberAccent/10 border border-amberAccent/30 text-xs text-pine dark:text-white leading-relaxed">
                                Anda belum masuk. Setelah masuk atau mendaftar akun, produk ini akan langsung dilanjutkan ke invoice pembayaran.
                            </div>

                            <button
                                type="button"
                                :disabled="submitting || !selectedAccount"
                                @click="submitCheckoutOrder"
                                class="w-full h-11 rounded-lg bg-amberAccent hover:bg-amber-600 disabled:opacity-60 text-white text-sm font-semibold transition"
                            >
                                {{ submitting ? 'Membuat Invoice...' : 'Lanjutkan Pembayaran' }}
                            </button>

                            <div v-if="!authState.user" class="text-center text-xs text-muted dark:text-white/70">
                                Belum punya akun?
                                <router-link
                                    :to="{ path: '/register', query: { redirect: '/checkout?resume=1' } }"
                                    class="font-semibold text-amberAccent hover:underline"
                                >
                                    Daftar sekarang
                                </router-link>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</template>
