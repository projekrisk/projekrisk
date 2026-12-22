<script setup>
import { computed, onMounted, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import SiteHeader from '../components/SiteHeader.vue';
import {
    authState,
    fetchAuthUser,
    loginWithEmail,
    registerWithEmail,
    requestPasswordReset,
    resendVerificationEmail,
    resetPasswordWithToken,
} from '../stores/auth';

const route = useRoute();
const router = useRouter();

const brandName = ref('Projekrisk');
const officialEmail = ref('admin@projekrisk.id');
const acceptCustomOrders = ref(true);
const currentYear = new Date().getFullYear();

const mathA = ref(1);
const mathB = ref(1);
const mathAnswer = ref('');

function regenerateMath() {
    mathA.value = Math.floor(Math.random() * 9) + 1;
    mathB.value = Math.floor(Math.random() * 9) + 1;
    mathAnswer.value = '';
}

function resolveMode(path) {
    if (path === '/register' || path === '/daftar') return 'register';
    if (path === '/lupa-password') return 'forgot';
    if (path === '/reset-password') return 'reset';
    return 'login';
}

const mode = ref(resolveMode(route.path));
const loading = ref(false);
const resending = ref(false);
const errorMessage = ref('');
const successMessage = ref('');
const verificationNotice = ref('');
const pendingEmail = ref('');

const showPwd = reactive({
    login: false,
    reg: false,
    regConfirm: false,
    reset: false,
    resetConfirm: false,
});

const loginForm = reactive({
    email: '',
    password: '',
});

const registerForm = reactive({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
});

const forgotForm = reactive({
    email: '',
});

const resetForm = reactive({
    token: typeof route.query.token === 'string' ? route.query.token : '',
    email: typeof route.query.email === 'string' ? route.query.email : '',
    password: '',
    password_confirmation: '',
});

const verifyErrorNotice = computed(() => {
    if (route.query.verify_error === 'invalid') {
        return 'Tautan aktivasi tidak valid atau sudah kedaluwarsa. Silakan kirim ulang email aktivasi.';
    }
    if (route.query.timeout === '1') {
        return 'Sesi Anda berakhir otomatis karena lama tidak ada aktivitas. Silakan masuk kembali.';
    }
    return '';
});

const pageHeading = computed(() => {
    if (mode.value === 'register') return 'Daftar Akun';
    if (mode.value === 'forgot') return 'Lupa Password';
    if (mode.value === 'reset') return 'Atur Ulang Password';
    return 'Masuk Akun';
});

const pageSubtitle = computed(() => {
    if (mode.value === 'register') {
        return 'Buat akun baru menggunakan email Anda. Tautan aktivasi akan dikirim langsung ke kotak masuk Anda.';
    }
    if (mode.value === 'forgot') {
        return 'Masukkan alamat email yang terdaftar untuk menerima tautan pengaturan ulang password.';
    }
    if (mode.value === 'reset') {
        return 'Buat password baru yang kuat untuk menjaga keamanan akun Anda.';
    }
    return `Masuk ke akun ${brandName.value} Anda untuk memantau pesanan, invoice, dan unduhan aplikasi.`;
});

watch(
    () => route.path,
    (path) => {
        mode.value = resolveMode(path);
        errorMessage.value = '';
        successMessage.value = '';
        if (path === '/reset-password') {
            resetForm.token = typeof route.query.token === 'string' ? route.query.token : '';
            resetForm.email = typeof route.query.email === 'string' ? route.query.email : '';
        }
    }
);

function getRedirectTarget(user = null) {
    if (user?.isAdmin) {
        return '/admin';
    }
    const redir = route.query.redirect;
    if (typeof redir === 'string' && redir.startsWith('/')) {
        return redir;
    }
    return '/dasbor';
}

async function handleLogin() {
    errorMessage.value = '';
    successMessage.value = '';
    verificationNotice.value = '';

    const parsed = parseInt(String(mathAnswer.value).trim(), 10);
    if (Number.isNaN(parsed) || parsed !== mathA.value + mathB.value) {
        errorMessage.value = 'Jawaban verifikasi penjumlahan tidak sesuai.';
        regenerateMath();
        return;
    }

    loading.value = true;
    try {
        const data = await loginWithEmail(loginForm);
        router.replace(getRedirectTarget(data.user));
    } catch (err) {
        regenerateMath();
        if (err.requiresVerification) {
            pendingEmail.value = err.email || loginForm.email;
            verificationNotice.value = err.message;
        } else {
            errorMessage.value = err.message;
        }
    } finally {
        loading.value = false;
    }
}

async function handleRegister() {
    errorMessage.value = '';
    successMessage.value = '';
    verificationNotice.value = '';
    if (registerForm.password !== registerForm.password_confirmation) {
        errorMessage.value = 'Konfirmasi password tidak cocok.';
        return;
    }
    loading.value = true;
    try {
        const data = await registerWithEmail(registerForm);
        if (data.requiresVerification) {
            pendingEmail.value = data.email || registerForm.email;
            verificationNotice.value = data.message || 'Tautan aktivasi akun telah dikirim ke email Anda.';
            registerForm.name = '';
            registerForm.email = '';
            registerForm.password = '';
            registerForm.password_confirmation = '';
            router.push('/login');
            return;
        }
        router.replace(getRedirectTarget());
    } catch (err) {
        errorMessage.value = err.message;
    } finally {
        loading.value = false;
    }
}

async function handleForgotPassword() {
    errorMessage.value = '';
    successMessage.value = '';
    loading.value = true;
    try {
        const data = await requestPasswordReset(forgotForm.email);
        successMessage.value = data.message;
        forgotForm.email = '';
    } catch (err) {
        errorMessage.value = err.message;
    } finally {
        loading.value = false;
    }
}

async function handleResetPassword() {
    errorMessage.value = '';
    successMessage.value = '';
    if (resetForm.password !== resetForm.password_confirmation) {
        errorMessage.value = 'Konfirmasi password tidak cocok.';
        return;
    }
    loading.value = true;
    try {
        const data = await resetPasswordWithToken(resetForm);
        successMessage.value = data.message;
        setTimeout(() => {
            router.push('/login');
        }, 1200);
    } catch (err) {
        errorMessage.value = err.message;
    } finally {
        loading.value = false;
    }
}

async function handleResendVerification() {
    if (!pendingEmail.value) return;
    resending.value = true;
    errorMessage.value = '';
    try {
        const data = await resendVerificationEmail(pendingEmail.value);
        verificationNotice.value = data.message;
    } catch (err) {
        errorMessage.value = err.message;
    } finally {
        resending.value = false;
    }
}

onMounted(async () => {
    regenerateMath();
    await fetchAuthUser();
    if (authState.user && mode.value !== 'reset') {
        router.replace(getRedirectTarget(authState.user));
        return;
    }
    try {
        const res = await fetch('/api/home');
        if (res.ok) {
            const data = await res.json();
            if (data.settings) {
                brandName.value = data.settings.brandName || 'Projekrisk';
                officialEmail.value = data.settings.officialEmail || 'admin@projekrisk.id';
                acceptCustomOrders.value = data.settings.acceptCustomOrders ?? true;
            }
        }
    } catch {

    }
});
</script>

<template>
    <div class="min-h-screen flex flex-col bg-white dark:bg-forest sm:bg-soft/60 sm:dark:bg-forest/35 transition-colors duration-200">
        <SiteHeader
            :brand-name="brandName"
            :accept-custom-orders="acceptCustomOrders"
            @open-cart="router.push('/produk')"
            @open-wishlist="router.push('/produk')"
        />

        <main class="flex-1 flex items-center justify-center bg-white dark:bg-forest sm:bg-soft/60 sm:dark:bg-forest/35 py-10 sm:py-16">
            <div class="w-full max-w-lg mx-auto px-5 sm:px-8">

                <div class="sm:bg-white sm:dark:bg-forest sm:border sm:border-line sm:dark:border-white/10 sm:rounded-lg sm:p-8 sm:shadow-xs">
                    <div class="mb-6">
                        <h1 class="font-serif text-2xl sm:text-3xl text-pine dark:text-white">{{ pageHeading }}</h1>
                        <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-1 leading-relaxed">{{ pageSubtitle }}</p>
                    </div>
                    <div
                        v-if="verifyErrorNotice"
                        class="mb-5 px-4 py-3 rounded-lg bg-amberAccent/10 border border-amberAccent/30 text-xs sm:text-sm text-pine dark:text-white leading-relaxed"
                    >
                        {{ verifyErrorNotice }}
                    </div>

                    <div
                        v-if="verificationNotice"
                        class="mb-5 p-4 rounded-lg bg-preorderGreen/15 border border-preorderGreen/35 text-xs sm:text-sm text-pine dark:text-white space-y-2.5"
                    >
                        <p class="leading-relaxed">{{ verificationNotice }}</p>
                        <div v-if="pendingEmail" class="flex items-center justify-between gap-2 pt-1">
                            <span class="text-xs text-muted dark:text-white/70 truncate">{{ pendingEmail }}</span>
                            <button
                                type="button"
                                :disabled="resending"
                                @click="handleResendVerification"
                                class="text-xs font-semibold text-amberAccent hover:underline shrink-0 disabled:opacity-60"
                            >
                                {{ resending ? 'Mengirim...' : 'Kirim Ulang Aktivasi' }}
                            </button>
                        </div>
                    </div>

                    <div
                        v-if="successMessage"
                        class="mb-5 px-4 py-3 rounded-lg bg-preorderGreen/15 border border-preorderGreen/35 text-xs sm:text-sm text-pine dark:text-white leading-relaxed"
                    >
                        {{ successMessage }}
                    </div>

                    <div
                        v-if="errorMessage"
                        class="mb-5 px-4 py-3 rounded-lg bg-red-500/10 border border-red-500/30 text-xs sm:text-sm text-red-600 dark:text-red-400"
                    >
                        {{ errorMessage }}
                    </div>

                    <form v-if="mode === 'login'" @submit.prevent="handleLogin" class="space-y-6">
                        <div>
                            <label for="login-email" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Email *</label>
                            <input
                                v-model="loginForm.email"
                                type="email"
                                id="login-email"
                                required
                                placeholder="nama@email.com"
                                class="line-input w-full py-2.5 text-sm"
                            />
                        </div>
                        <div>
                            <label for="login-password" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Password *</label>
                            <div class="relative">
                                <input
                                    v-model="loginForm.password"
                                    :type="showPwd.login ? 'text' : 'password'"
                                    id="login-password"
                                    required
                                    placeholder="Masukkan password"
                                    class="line-input w-full py-2.5 pr-8 text-sm"
                                />
                                <button
                                    type="button"
                                    @click="showPwd.login = !showPwd.login"
                                    :aria-label="showPwd.login ? 'Sembunyikan password' : 'Lihat password'"
                                    class="absolute right-0 top-1/2 -translate-y-1/2 text-muted dark:text-white/60 hover:text-amberAccent transition"
                                >
                                    <svg v-if="!showPwd.login" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                </button>
                            </div>
                            <div class="mt-1.5 text-right">
                                <router-link to="/lupa-password" class="text-xs font-medium text-amberAccent hover:underline">
                                    Lupa password?
                                </router-link>
                            </div>
                        </div>

                        <div>
                            <label for="login-math" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Verifikasi Keamanan *</label>
                            <div class="flex items-center gap-3">
                                <span class="px-3.5 py-2 rounded-lg bg-soft dark:bg-white/10 border border-line dark:border-white/15 text-sm font-semibold text-pine dark:text-white whitespace-nowrap select-none">
                                    {{ mathA }} + {{ mathB }} =
                                </span>
                                <input
                                    v-model="mathAnswer"
                                    type="number"
                                    inputmode="numeric"
                                    id="login-math"
                                    required
                                    placeholder="Hasil penjumlahan"
                                    class="line-input flex-1 min-w-0 py-2.5 text-sm"
                                />
                                <button
                                    type="button"
                                    @click="regenerateMath"
                                    title="Ganti soal verifikasi"
                                    aria-label="Ganti soal verifikasi"
                                    class="w-9 h-9 rounded-lg border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:border-amberAccent hover:text-amberAccent transition shrink-0"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="pt-1 space-y-4">
                            <button
                                type="submit"
                                :disabled="loading"
                                class="w-full px-7 py-3 rounded-lg bg-amberAccent hover:bg-amber-600 disabled:opacity-60 text-white text-sm font-semibold transition"
                            >
                                {{ loading ? 'Memproses...' : 'Masuk Sekarang' }}
                            </button>
                            <p class="pt-3 border-t border-line/60 dark:border-white/10 text-center text-xs sm:text-sm text-muted dark:text-white/70">
                                Belum punya akun?
                                <router-link
                                    :to="{ path: '/register', query: route.query.redirect ? { redirect: route.query.redirect } : {} }"
                                    class="font-semibold text-amberAccent hover:underline"
                                >
                                    Daftar sekarang
                                </router-link>
                            </p>
                        </div>
                    </form>

                    <form v-else-if="mode === 'register'" @submit.prevent="handleRegister" class="space-y-6">
                        <div>
                            <label for="reg-name" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nama Lengkap *</label>
                            <input
                                v-model="registerForm.name"
                                type="text"
                                id="reg-name"
                                required
                                placeholder="Budi Santoso"
                                class="line-input w-full py-2.5 text-sm"
                            />
                        </div>
                        <div>
                            <label for="reg-email" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Email *</label>
                            <input
                                v-model="registerForm.email"
                                type="email"
                                id="reg-email"
                                required
                                placeholder="nama@email.com"
                                class="line-input w-full py-2.5 text-sm"
                            />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label for="reg-password" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Password *</label>
                                <div class="relative">
                                    <input
                                        v-model="registerForm.password"
                                        :type="showPwd.reg ? 'text' : 'password'"
                                        id="reg-password"
                                        required
                                        minlength="6"
                                        placeholder="Minimal 6 karakter"
                                        class="line-input w-full py-2.5 pr-8 text-sm"
                                    />
                                    <button
                                        type="button"
                                        @click="showPwd.reg = !showPwd.reg"
                                        :aria-label="showPwd.reg ? 'Sembunyikan password' : 'Lihat password'"
                                        class="absolute right-0 top-1/2 -translate-y-1/2 text-muted dark:text-white/60 hover:text-amberAccent transition"
                                    >
                                        <svg v-if="!showPwd.reg" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label for="reg-password-confirm" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Konfirmasi Password *</label>
                                <div class="relative">
                                    <input
                                        v-model="registerForm.password_confirmation"
                                        :type="showPwd.regConfirm ? 'text' : 'password'"
                                        id="reg-password-confirm"
                                        required
                                        minlength="6"
                                        placeholder="Ulangi password"
                                        class="line-input w-full py-2.5 pr-8 text-sm"
                                    />
                                    <button
                                        type="button"
                                        @click="showPwd.regConfirm = !showPwd.regConfirm"
                                        :aria-label="showPwd.regConfirm ? 'Sembunyikan konfirmasi password' : 'Lihat konfirmasi password'"
                                        class="absolute right-0 top-1/2 -translate-y-1/2 text-muted dark:text-white/60 hover:text-amberAccent transition"
                                    >
                                        <svg v-if="!showPwd.regConfirm" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pt-1 space-y-4">
                            <button
                                type="submit"
                                :disabled="loading"
                                class="w-full px-7 py-3 rounded-lg bg-amberAccent hover:bg-amber-600 disabled:opacity-60 text-white text-sm font-semibold transition"
                            >
                                {{ loading ? 'Mendaftarkan...' : 'Daftar & Kirim Aktivasi' }}
                            </button>
                            <p class="pt-3 border-t border-line/60 dark:border-white/10 text-center text-xs sm:text-sm text-muted dark:text-white/70">
                                Sudah punya akun?
                                <router-link
                                    :to="{ path: '/login', query: route.query.redirect ? { redirect: route.query.redirect } : {} }"
                                    class="font-semibold text-amberAccent hover:underline"
                                >
                                    Masuk di sini
                                </router-link>
                            </p>
                        </div>
                    </form>

                    <form v-else-if="mode === 'forgot'" @submit.prevent="handleForgotPassword" class="space-y-6">
                        <div>
                            <label for="forgot-email" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Email Terdaftar *</label>
                            <input
                                v-model="forgotForm.email"
                                type="email"
                                id="forgot-email"
                                required
                                placeholder="Masukkan email yang terdaftar"
                                class="line-input w-full py-2.5 text-sm"
                            />
                        </div>

                        <div class="pt-1 space-y-4">
                            <button
                                type="submit"
                                :disabled="loading"
                                class="w-full sm:w-auto px-7 py-3 rounded-lg bg-amberAccent hover:bg-amber-600 disabled:opacity-60 text-white text-sm font-semibold transition"
                            >
                                {{ loading ? 'Mengirim...' : 'Kirim Tautan Reset Password' }}
                            </button>
                            <p class="pt-3 border-t border-line/60 dark:border-white/10 text-xs sm:text-sm text-muted dark:text-white/70">
                                Ingat password Anda?
                                <router-link to="/login" class="font-semibold text-amberAccent hover:underline">
                                    Kembali ke halaman Masuk
                                </router-link>
                            </p>
                        </div>
                    </form>

                    <form v-else @submit.prevent="handleResetPassword" class="space-y-6">
                        <div>
                            <label for="reset-email" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Email *</label>
                            <input
                                v-model="resetForm.email"
                                type="email"
                                id="reset-email"
                                required
                                placeholder="nama@email.com"
                                class="line-input w-full py-2.5 text-sm"
                            />
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label for="reset-password" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Password Baru *</label>
                                <div class="relative">
                                    <input
                                        v-model="resetForm.password"
                                        :type="showPwd.reset ? 'text' : 'password'"
                                        id="reset-password"
                                        required
                                        minlength="6"
                                        placeholder="Minimal 6 karakter"
                                        class="line-input w-full py-2.5 pr-8 text-sm"
                                    />
                                    <button
                                        type="button"
                                        @click="showPwd.reset = !showPwd.reset"
                                        :aria-label="showPwd.reset ? 'Sembunyikan password' : 'Lihat password'"
                                        class="absolute right-0 top-1/2 -translate-y-1/2 text-muted dark:text-white/60 hover:text-amberAccent transition"
                                    >
                                        <svg v-if="!showPwd.reset" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label for="reset-password-confirm" class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Konfirmasi Password Baru *</label>
                                <div class="relative">
                                    <input
                                        v-model="resetForm.password_confirmation"
                                        :type="showPwd.resetConfirm ? 'text' : 'password'"
                                        id="reset-password-confirm"
                                        required
                                        minlength="6"
                                        placeholder="Ulangi password baru"
                                        class="line-input w-full py-2.5 pr-8 text-sm"
                                    />
                                    <button
                                        type="button"
                                        @click="showPwd.resetConfirm = !showPwd.resetConfirm"
                                        :aria-label="showPwd.resetConfirm ? 'Sembunyikan konfirmasi password' : 'Lihat konfirmasi password'"
                                        class="absolute right-0 top-1/2 -translate-y-1/2 text-muted dark:text-white/60 hover:text-amberAccent transition"
                                    >
                                        <svg v-if="!showPwd.resetConfirm" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="pt-1 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <button
                                type="submit"
                                :disabled="loading"
                                class="px-7 py-3 rounded-lg bg-amberAccent hover:bg-amber-600 disabled:opacity-60 text-white text-sm font-semibold transition"
                            >
                                {{ loading ? 'Menyimpan...' : 'Simpan Password Baru' }}
                            </button>
                            <p class="text-xs sm:text-sm text-muted dark:text-white/70">
                                <router-link to="/login" class="font-semibold text-amberAccent hover:underline">
                                    Kembali ke halaman Masuk
                                </router-link>
                            </p>
                        </div>
                    </form>
                </div>
            </div>
        </main>

        <footer class="border-t border-line dark:border-white/10 pt-8 pb-24 md:py-8 bg-white dark:bg-forest">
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
    </div>
</template>
