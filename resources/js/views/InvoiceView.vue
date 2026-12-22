<script setup>
import { computed, onMounted, onUnmounted, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import SiteHeader from '../components/SiteHeader.vue';
import { fetchAuthUser } from '../stores/auth';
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
const whatsappNumber = ref('6281234567890');
const acceptCustomOrders = ref(true);

const order = ref(null);
const loading = ref(true);
const errorMessage = ref('');
const uploadingProof = ref(false);
const downloadingPdf = ref(false);
const toastMessage = ref('');
const toastVisible = ref(false);

let toastTimer = null;
let pollTimer = null;
let lastVersion = '';

function showToast(msg) {
    toastMessage.value = msg;
    toastVisible.value = true;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 2800);
}

const statusBadgeClass = computed(() => {
    const st = order.value?.paymentStatus;
    if (st === 'Lunas') return 'bg-preorderGreen/20 text-preorderGreen';
    if (st === 'Menunggu Verifikasi') return 'bg-amberAccent/20 text-amberAccent';
    return 'bg-soft dark:bg-white/10 text-muted dark:text-white/75';
});

const whatsappConfirmUrl = computed(() => {
    if (!order.value) return '#';
    const msg = [
        `Halo Admin ${brandName.value}, saya sudah melakukan pembayaran untuk:`,
        `No. Invoice: ${order.value.id}`,
        `Produk: ${order.value.product}`,
        `Total Transfer: ${order.value.totalAmountFormatted}`,
        `Rekening Tujuan: ${order.value.paymentAccountBank || order.value.paymentMethod || '-'} (${order.value.paymentAccountNumber || '-'})`,
        `Mohon bantu validasi pembayarannya. Terima kasih.`,
    ].join('\n');
    return `https://wa.me/${whatsappNumber.value}?text=${encodeURIComponent(msg)}`;
});

async function copyText(text, label) {
    try {
        await navigator.clipboard.writeText(String(text));
        showToast(`${label} berhasil disalin`);
    } catch {
        showToast(`Gagal menyalin ${label}`);
    }
}

async function fetchInvoice() {
    loading.value = true;
    errorMessage.value = '';
    try {
        const code = route.params.code;
        const res = await fetch(`/api/user/orders/${encodeURIComponent(code)}`, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (res.status === 401) {
            router.replace({ path: '/login', query: { redirect: route.fullPath } });
            return;
        }
        const data = await res.json();
        if (!res.ok) {
            errorMessage.value = data.message || 'Invoice tidak ditemukan.';
            return;
        }
        order.value = data.order;
        if (data.settings) {
            brandName.value = data.settings.brandName || 'Projekrisk';
            whatsappNumber.value = data.settings.whatsappNumber || '6281234567890';
        }
    } catch {
        errorMessage.value = 'Gagal memuat invoice.';
    } finally {
        loading.value = false;
    }
}

async function downloadInvoicePdf() {
    if (!order.value || downloadingPdf.value) return;
    downloadingPdf.value = true;
    try {
        const res = await fetch(`/api/user/orders/${encodeURIComponent(order.value.id)}/invoice-pdf`, {
            credentials: 'same-origin',
        });
        if (!res.ok) {
            showToast('Gagal mengunduh PDF invoice.');
            return;
        }
        const blob = await res.blob();
        const url = window.URL.createObjectURL(blob);
        const link = document.createElement('a');
        link.href = url;
        link.download = `Invoice-${order.value.id}.pdf`;
        document.body.appendChild(link);
        link.click();
        link.remove();
        window.URL.revokeObjectURL(url);
    } catch {
        showToast('Terjadi kesalahan saat mengunduh PDF.');
    } finally {
        downloadingPdf.value = false;
    }
}

async function handleProofUpload(e) {
    const file = e.target.files?.[0];
    if (!file || !order.value) return;
    if (!file.type || !file.type.startsWith('image/')) {
        showToast('Bukti pembayaran hanya boleh berupa file gambar (JPG, PNG, WEBP, GIF).');
        e.target.value = '';
        return;
    }
    uploadingProof.value = true;
    try {
        const formData = new FormData();
        formData.append('proof', file);
        const res = await fetch(`/api/user/orders/${order.value.dbId}/proof`, {
            method: 'POST',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
            body: formData,
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal mengunggah bukti pembayaran.');
            return;
        }
        order.value = data.order;
        showToast(data.message || 'Bukti pembayaran berhasil diunggah!');
    } catch {
        showToast('Terjadi kesalahan jaringan.');
    } finally {
        uploadingProof.value = false;
        e.target.value = '';
    }
}

async function pollSync() {
    try {
        const res = await fetch('/api/sync-version');
        if (!res.ok) return;
        const data = await res.json();
        if (data.version && lastVersion && data.version !== lastVersion) {
            await fetchInvoice();
        }
        if (data.version) lastVersion = data.version;
    } catch {

    }
}

onMounted(async () => {
    const user = await fetchAuthUser();
    if (!user) {
        router.replace({ path: '/login', query: { redirect: route.fullPath } });
        return;
    }
    startIdleWatch();
    await fetchInvoice();
    pollTimer = setInterval(pollSync, 3000);
});

onUnmounted(() => {
    if (pollTimer) clearInterval(pollTimer);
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

        <main class="flex-1 w-full max-w-[1000px] mx-auto px-5 sm:px-8 py-8 pb-24 md:pb-14 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <router-link to="/dasbor" class="text-sm font-medium text-muted dark:text-white/70 hover:text-amberAccent transition">
                    &larr; Kembali ke Dasbor
                </router-link>
                <button
                    v-if="order"
                    type="button"
                    :disabled="downloadingPdf"
                    @click="downloadInvoicePdf"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-forest dark:bg-amberAccent hover:bg-pine dark:hover:bg-amber-600 disabled:opacity-60 text-white text-xs sm:text-sm font-semibold transition"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    <span>{{ downloadingPdf ? 'Mengunduh...' : 'Invoice' }}</span>
                </button>
            </div>

            <div v-if="loading" class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-10 text-center text-sm text-muted dark:text-white/60">
                Memuat invoice pembelian...
            </div>

            <div v-else-if="errorMessage" class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl p-10 text-center space-y-3">
                <p class="text-sm text-red-600 dark:text-red-400">{{ errorMessage }}</p>
                <router-link to="/dasbor" class="inline-flex px-4 py-2 rounded-lg bg-amberAccent text-white text-xs font-semibold">
                    Ke Dasbor Pesanan
                </router-link>
            </div>

            <div v-else-if="order" class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-xl overflow-hidden">
                <div class="p-5 sm:p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-soft/30 dark:bg-white/5 border-b border-line dark:border-white/10">
                    <div class="min-w-0">
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-muted dark:text-white/55">Invoice Pembelian</p>
                        <h1 class="font-serif text-2xl sm:text-3xl text-pine dark:text-white mt-0.5 break-words">{{ order.id }}</h1>
                        <p class="text-xs text-muted dark:text-white/65 mt-1 break-words">
                            {{ order.date }} &middot; Pembeli: <span class="font-medium text-pine dark:text-white">{{ order.client }}</span>
                        </p>
                    </div>
                    <span :class="['self-start sm:self-auto px-3.5 py-1.5 rounded-full text-xs font-semibold shrink-0', statusBadgeClass]">
                        {{ order.paymentStatus }}
                    </span>
                </div>

                <div class="p-5 sm:p-6 grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 items-start">
                    <div class="lg:col-span-7 space-y-6 min-w-0">
                        <div class="space-y-3">
                            <h2 class="font-serif text-lg text-pine dark:text-white">Detail Pembelian</h2>
                            <div class="divide-y divide-line/70 dark:divide-white/10 text-sm border-y border-line/70 dark:border-white/10">
                                <div class="py-3 flex items-start justify-between gap-4">
                                    <span class="text-muted dark:text-white/70 shrink-0">Produk</span>
                                    <span class="font-semibold text-pine dark:text-white text-right break-words min-w-0">{{ order.product }}</span>
                                </div>
                                <div class="py-3 flex items-center justify-between gap-4">
                                    <span class="text-muted dark:text-white/70 shrink-0">Harga Produk</span>
                                    <span class="font-medium text-pine dark:text-white text-right">{{ order.price }}</span>
                                </div>
                                <div v-if="order.durationLabel" class="py-3 flex items-center justify-between gap-4">
                                    <span class="text-muted dark:text-white/70 shrink-0">Durasi Sewa</span>
                                    <span class="font-medium text-pine dark:text-white text-right">{{ order.durationLabel }}</span>
                                </div>
                                <div v-if="order.activeUntil" class="py-3 flex items-center justify-between gap-4">
                                    <span class="text-muted dark:text-white/70 shrink-0">Masa Aktif</span>
                                    <span class="font-semibold text-preorderGreen text-right">s/d {{ order.activeUntil }}</span>
                                </div>
                                <div v-if="order.uniqueCode > 0" class="py-3 flex items-center justify-between gap-4">
                                    <span class="text-muted dark:text-white/70 shrink-0">Kode Unik (3 Digit)</span>
                                    <span class="font-semibold text-amberAccent text-right">+ Rp {{ order.uniqueCode }}</span>
                                </div>
                                <div class="py-3.5 flex items-center justify-between gap-4">
                                    <span class="font-semibold text-pine dark:text-white">Total Transfer</span>
                                    <div class="flex items-center gap-2 flex-wrap justify-end">
                                        <span class="font-serif text-xl sm:text-2xl text-pine dark:text-white">{{ order.totalAmountFormatted }}</span>
                                        <button
                                            v-if="order.totalAmount > 0"
                                            type="button"
                                            @click="copyText(order.totalAmount, 'Nominal transfer')"
                                            class="px-2.5 py-1 rounded-md border border-line dark:border-white/15 text-[11px] font-medium text-muted dark:text-white/75 hover:border-amberAccent hover:text-amberAccent transition shrink-0"
                                        >
                                            Salin
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="pt-5 border-t border-line dark:border-white/10 space-y-4">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <h2 class="font-serif text-lg text-pine dark:text-white">Bukti Pembayaran</h2>
                                    <p class="text-xs text-muted dark:text-white/65 mt-0.5 leading-relaxed">
                                        Unggah bukti transfer lalu konfirmasi ke admin melalui WhatsApp untuk validasi cepat.
                                    </p>
                                </div>
                                <button
                                    v-if="order.paymentStatus === 'Lunas'"
                                    type="button"
                                    disabled
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-preorderGreen opacity-50 cursor-not-allowed text-white text-xs sm:text-sm font-semibold shrink-0"
                                >
                                    <span>Konfirmasi via WhatsApp &rarr;</span>
                                </button>
                                <a
                                    v-else
                                    :href="whatsappConfirmUrl"
                                    target="_blank"
                                    rel="noopener"
                                    class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-preorderGreen hover:opacity-90 text-white text-xs sm:text-sm font-semibold transition shrink-0"
                                >
                                    <span>Konfirmasi via WhatsApp &rarr;</span>
                                </a>
                            </div>

                            <div
                                v-if="order.paymentProofUrl"
                                class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-3.5 rounded-xl border border-line dark:border-white/15 bg-soft/30 dark:bg-white/5"
                            >
                                <div class="flex items-center gap-3 min-w-0">
                                    <img
                                        v-if="!order.paymentProofUrl.toLowerCase().endsWith('.pdf')"
                                        :src="order.paymentProofUrl"
                                        alt="Bukti pembayaran"
                                        class="w-14 h-14 rounded-lg object-cover border border-line dark:border-white/10 shrink-0"
                                    />
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-pine dark:text-white">Bukti Pembayaran Terunggah</p>
                                        <p class="text-[11px] text-muted dark:text-white/60 mt-0.5">{{ order.paymentProofUploadedAt || 'Baru saja' }}</p>
                                        <a :href="order.paymentProofUrl" target="_blank" class="text-xs font-semibold text-amberAccent hover:underline mt-0.5 inline-block">
                                            Lihat File Bukti &rarr;
                                        </a>
                                    </div>
                                </div>
                                <label v-if="order.paymentStatus !== 'Lunas'" class="self-start sm:self-auto inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-line dark:border-white/15 hover:border-amberAccent text-xs font-semibold text-pine dark:text-white cursor-pointer transition shrink-0">
                                    <span>{{ uploadingProof ? 'Mengunggah...' : 'Ganti Bukti' }}</span>
                                    <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" @change="handleProofUpload" class="hidden" />
                                </label>
                            </div>

                            <div v-else-if="order.paymentStatus !== 'Lunas'">
                                <label class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-dashed border-line dark:border-white/25 hover:border-amberAccent text-xs sm:text-sm font-medium text-pine dark:text-white cursor-pointer transition">
                                    <svg class="w-4 h-4 text-amberAccent shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <span>{{ uploadingProof ? 'Mengunggah bukti...' : 'Unggah Bukti Pembayaran (JPG, PNG, WEBP)' }}</span>
                                    <input type="file" accept="image/jpeg,image/png,image/webp,image/gif" @change="handleProofUpload" class="hidden" />
                                </label>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-5 pt-5 lg:pt-0 border-t lg:border-t-0 lg:border-l border-line dark:border-white/10 lg:pl-7 space-y-6 min-w-0">
                        <div class="space-y-3">
                            <h2 class="font-serif text-lg text-pine dark:text-white">Rekening Tujuan Pembayaran</h2>
                            <div class="p-4 rounded-xl border border-amberAccent/30 bg-amberAccent/5 space-y-2 min-w-0">
                                <p class="text-sm font-semibold text-pine dark:text-white break-words">{{ order.paymentAccountBank || order.paymentMethod || 'Transfer Bank' }}</p>
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <p class="font-mono text-base sm:text-lg font-bold text-amberAccent break-all">{{ order.paymentAccountNumber || '-' }}</p>
                                    <button
                                        v-if="order.paymentAccountNumber"
                                        type="button"
                                        @click="copyText(order.paymentAccountNumber, 'Nomor rekening')"
                                        class="px-2.5 py-1 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-[11px] font-medium text-muted dark:text-white/75 hover:border-amberAccent hover:text-amberAccent transition shrink-0"
                                    >
                                        Salin
                                    </button>
                                </div>
                                <p v-if="order.paymentAccountHolder" class="text-xs text-muted dark:text-white/70 break-words">a.n. {{ order.paymentAccountHolder }}</p>
                            </div>
                        </div>

                        <div class="pt-5 border-t border-line dark:border-white/10 space-y-3">
                            <h2 class="font-serif text-lg text-pine dark:text-white">Unduh File Aplikasi</h2>
                            <template v-if="order.paymentStatus === 'Lunas'">
                                <div v-if="order.downloadableFiles && order.downloadableFiles.length > 0" class="flex flex-col gap-2.5">
                                    <a
                                        v-for="file in order.downloadableFiles"
                                        :key="file.productId"
                                        :href="file.downloadUrl"
                                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition"
                                    >
                                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                                        </svg>
                                        <span>Unduh Aplikasi</span>
                                    </a>
                                </div>
                                <p v-else class="p-3.5 rounded-xl bg-soft/40 dark:bg-white/5 border border-line dark:border-white/10 text-xs text-muted dark:text-white/70 leading-relaxed">
                                    Pembayaran sudah lunas. File aplikasi untuk produk ini belum tersedia atau akan dikirimkan oleh tim kami.
                                </p>
                            </template>
                            <p v-else class="p-3.5 rounded-xl bg-soft/40 dark:bg-white/5 border border-line dark:border-white/10 text-xs text-muted dark:text-white/70 leading-relaxed">
                                Tombol unduh file aplikasi akan aktif otomatis setelah admin memvalidasi pembayaran Anda.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </main>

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
