<script setup>
import { nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { authState, fetchAuthUser } from '../stores/auth';
import { totalCartCount, totalWishlistCount } from '../stores/shop';
import { isDarkMode, toggleThemeMode } from '../stores/theme';

const props = defineProps({
    brandName: {
        type: String,
        default: 'Projekrisk',
    },
    acceptCustomOrders: {
        type: Boolean,
        default: true,
    },
    searchQuery: {
        type: String,
        default: '',
    },
});

const emit = defineEmits(['update:searchQuery', 'open-cart', 'open-wishlist', 'search-submit']);

const route = useRoute();
const router = useRouter();

const isDark = isDarkMode;
const sidebarOpen = ref(false);
const showMobileSearch = ref(false);
const mobileSearchInput = ref('');
const mobileSearchInputRef = ref(null);

const headerHidden = ref(false);
let lastScrollY = 0;

const localQuery = ref(props.searchQuery || '');
const searchContainerRef = ref(null);
const desktopDropdownOpen = ref(false);
const liveLoading = ref(false);
const liveProducts = ref([]);
const liveServices = ref([]);
let liveTimer = null;

watch(
    () => props.searchQuery,
    (val) => {
        if (val !== localQuery.value) {
            localQuery.value = val || '';
        }
    }
);

function toggleTheme() {
    toggleThemeMode();
}

async function runLiveSearch(query) {
    const q = (query || '').trim();
    if (!q) {
        liveProducts.value = [];
        liveServices.value = [];
        liveLoading.value = false;
        return;
    }

    liveLoading.value = true;
    try {
        const params = new URLSearchParams({ q, per_page: '5' });
        const [prodRes, srvRes] = await Promise.all([
            fetch(`/api/products?${params.toString()}`),
            fetch(`/api/services?q=${encodeURIComponent(q)}&per_page=4`),
        ]);
        if (prodRes.ok) {
            const pData = await prodRes.json();
            liveProducts.value = pData.data || [];
        }
        if (srvRes.ok) {
            const sData = await srvRes.json();
            liveServices.value = sData.data || [];
        }
    } catch {

    } finally {
        liveLoading.value = false;
    }
}

function triggerLiveSearch(val) {
    if (liveTimer) clearTimeout(liveTimer);
    if (!val.trim()) {
        liveProducts.value = [];
        liveServices.value = [];
        liveLoading.value = false;
        return;
    }
    liveLoading.value = true;
    liveTimer = setTimeout(() => {
        runLiveSearch(val);
    }, 180);
}

function onSearchInput(e) {
    const val = e.target.value;
    localQuery.value = val;
    desktopDropdownOpen.value = val.trim().length > 0;
    emit('update:searchQuery', val);
    triggerLiveSearch(val);
}

function onMobileSearchInput(e) {
    const val = e.target.value;
    mobileSearchInput.value = val;
    localQuery.value = val;
    emit('update:searchQuery', val);
    triggerLiveSearch(val);
}

function goToProductDetail(slug) {
    desktopDropdownOpen.value = false;
    showMobileSearch.value = false;
    router.push(`/produk/${slug}`);
}

function goToCatalogWithQuery(q) {
    desktopDropdownOpen.value = false;
    showMobileSearch.value = false;
    router.push({ path: '/produk', query: q.trim() ? { q: q.trim() } : {} });
}

function goToServicesWithQuery() {
    desktopDropdownOpen.value = false;
    showMobileSearch.value = false;
    router.push('/layanan');
}

function handleDesktopSearchSubmit() {
    desktopDropdownOpen.value = false;
    emit('search-submit');
    if (route.path !== '/' && route.path !== '/produk' && route.path !== '/layanan') {
        router.push({ path: '/produk', query: localQuery.value.trim() ? { q: localQuery.value.trim() } : {} });
    } else if (route.path === '/') {
        document.getElementById('produk')?.scrollIntoView({ behavior: 'smooth' });
    }
}

function openMobileSearchModal() {
    mobileSearchInput.value = localQuery.value;
    showMobileSearch.value = true;
    if (mobileSearchInput.value.trim()) {
        triggerLiveSearch(mobileSearchInput.value);
    }
    nextTick(() => {
        setTimeout(() => mobileSearchInputRef.value?.focus(), 100);
    });
}

function submitMobileSearch() {
    emit('update:searchQuery', mobileSearchInput.value);
    emit('search-submit');
    showMobileSearch.value = false;
    if (route.path !== '/' && route.path !== '/produk' && route.path !== '/layanan') {
        router.push({ path: '/produk', query: mobileSearchInput.value.trim() ? { q: mobileSearchInput.value.trim() } : {} });
    } else if (route.path === '/') {
        document.getElementById('produk')?.scrollIntoView({ behavior: 'smooth' });
    }
}

function onClickOutsideSearch(e) {
    if (searchContainerRef.value && !searchContainerRef.value.contains(e.target)) {
        desktopDropdownOpen.value = false;
    }
}

function onKeydownSearch(e) {
    if (e.key === 'Escape') {
        desktopDropdownOpen.value = false;
    }
}

function goToSection(hash) {
    sidebarOpen.value = false;
    if (route.path !== '/') {
        router.push({ path: '/', hash });
    } else {
        document.querySelector(hash)?.scrollIntoView({ behavior: 'smooth' });
    }
}

function onScroll() {
    const currentScrollY = window.scrollY;
    const delta = currentScrollY - lastScrollY;

    if (currentScrollY <= 20) {
        headerHidden.value = false;
    } else if (delta > 6 && currentScrollY > 110) {
        headerHidden.value = true;
    } else if (delta < -6) {
        headerHidden.value = false;
    }

    lastScrollY = currentScrollY;
}

onMounted(() => {
    if (!authState.loaded) {
        fetchAuthUser();
    }
    lastScrollY = window.scrollY;
    window.addEventListener('scroll', onScroll, { passive: true });
    document.addEventListener('click', onClickOutsideSearch);
    document.addEventListener('keydown', onKeydownSearch);
});

onUnmounted(() => {
    window.removeEventListener('scroll', onScroll);
    document.removeEventListener('click', onClickOutsideSearch);
    document.removeEventListener('keydown', onKeydownSearch);
    if (liveTimer) clearTimeout(liveTimer);
});
</script>

<template>

    <header
        id="main-header"
        :class="[
            'sticky top-0 z-40 w-full bg-forest border-b border-white/10 transition-transform duration-300 ease-in-out will-change-transform',
            headerHidden ? '-translate-y-full' : 'translate-y-0'
        ]"
    >

        <div class="max-w-[1000px] mx-auto px-5 sm:px-8 h-16 flex items-center justify-between gap-4">

            <router-link to="/" class="font-serif text-2xl tracking-tight text-white shrink-0">
                {{ brandName }}<span class="text-amberAccent">.</span>
            </router-link>

            <div ref="searchContainerRef" class="hidden md:block flex-1 max-w-md mx-4 relative">
                <form @submit.prevent="handleDesktopSearchSubmit" class="relative">
                    <input
                        :value="localQuery"
                        @input="onSearchInput"
                        @focus="desktopDropdownOpen = localQuery.trim().length > 0"
                        type="search"
                        id="header-search-input"
                        autocomplete="off"
                        placeholder="Cari produk atau layanan..."
                        class="w-full h-10 pl-4 pr-10 rounded-full bg-white/10 border border-white/15 text-sm text-white placeholder:text-white/50 focus:outline-none focus:border-amberAccent transition"
                    />
                    <button
                        type="submit"
                        aria-label="Cari produk"
                        class="absolute right-1.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full flex items-center justify-center text-white/70 hover:text-amberAccent transition"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15z" />
                        </svg>
                    </button>
                </form>

                <div
                    v-if="desktopDropdownOpen && localQuery.trim().length > 0"
                    class="absolute left-0 right-0 top-full mt-2 z-50 rounded-xl bg-white dark:bg-forest border border-line dark:border-white/15 shadow-2xl overflow-hidden"
                >
                    <div v-if="liveLoading" class="px-4 py-5 text-center text-xs text-muted dark:text-white/60">
                        Mencari "{{ localQuery.trim() }}"...
                    </div>

                    <div v-else-if="liveProducts.length === 0 && liveServices.length === 0" class="px-4 py-5 text-center text-xs text-muted dark:text-white/60">
                        Tidak ditemukan hasil untuk "{{ localQuery.trim() }}".
                    </div>

                    <div v-else class="max-h-96 overflow-y-auto divide-y divide-line dark:divide-white/10">
                        <div v-if="liveProducts.length > 0" class="p-2">
                            <p class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-muted dark:text-white/45">Produk</p>
                            <button
                                v-for="p in liveProducts"
                                :key="p.code"
                                type="button"
                                @click="goToProductDetail(p.slug)"
                                class="w-full px-2.5 py-2 rounded-lg flex items-center gap-3 text-left hover:bg-soft dark:hover:bg-white/10 transition"
                            >
                                <img :src="p.thumbnail" :alt="p.name" class="w-10 h-10 rounded-lg object-cover border border-line dark:border-white/10 shrink-0" />
                                <div class="min-w-0 flex-1">
                                    <p class="font-serif text-sm text-pine dark:text-white truncate">{{ p.name }}</p>
                                    <p class="text-[11px] text-muted dark:text-white/60 truncate">{{ p.category || p.tagline }}</p>
                                </div>
                                <span class="text-xs font-bold text-latestBrown dark:text-amberAccent shrink-0">{{ p.price }}</span>
                            </button>
                        </div>

                        <div v-if="liveServices.length > 0" class="p-2">
                            <p class="px-2.5 py-1 text-[10px] font-semibold uppercase tracking-wider text-muted dark:text-white/45">Layanan Online</p>
                            <button
                                v-for="s in liveServices"
                                :key="s.id"
                                type="button"
                                @click="goToServicesWithQuery()"
                                class="w-full px-2.5 py-2 rounded-lg flex items-center justify-between gap-3 text-left hover:bg-soft dark:hover:bg-white/10 transition"
                            >
                                <div class="min-w-0 flex-1">
                                    <p class="font-serif text-sm text-pine dark:text-white truncate">{{ s.name }}</p>
                                    <p class="text-[11px] text-muted dark:text-white/60 truncate">{{ s.tagline }}</p>
                                </div>
                                <span :class="['px-2 py-0.5 rounded-full text-[10px] font-medium shrink-0', s.type === 'Gratis' ? 'bg-soft dark:bg-white/10 text-pine dark:text-white' : 'bg-amberAccent text-white']">
                                    {{ s.type }}
                                </span>
                            </button>
                        </div>

                        <div class="p-2 bg-soft/50 dark:bg-white/5">
                            <button
                                type="button"
                                @click="goToCatalogWithQuery(localQuery)"
                                class="w-full py-1.5 text-center text-xs font-semibold text-amberAccent hover:underline"
                            >
                                Lihat semua hasil di Katalog &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">

                <button
                    type="button"
                    @click="toggleTheme"
                    aria-label="Ubah tema gelap/terang"
                    class="w-10 h-10 rounded-full border border-white/15 flex items-center justify-center text-white hover:border-amberAccent hover:text-amberAccent transition"
                >
                    <svg v-if="!isDark" class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z" />
                    </svg>
                    <svg v-else class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <circle cx="12" cy="12" r="4" />
                        <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                    </svg>
                </button>

                <button
                    type="button"
                    @click="emit('open-wishlist')"
                    aria-label="Lihat wishlist"
                    class="hidden md:flex relative w-10 h-10 rounded-full border border-white/15 items-center justify-center text-white hover:border-amberAccent hover:text-amberAccent transition"
                >
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                    </svg>
                    <span
                        v-if="totalWishlistCount > 0"
                        class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center leading-none"
                    >
                        {{ totalWishlistCount }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="emit('open-cart')"
                    aria-label="Lihat keranjang"
                    class="hidden md:flex relative w-10 h-10 rounded-full border border-white/15 items-center justify-center text-white hover:border-amberAccent hover:text-amberAccent transition"
                >
                    <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M6 8h12l1 11H5L6 8z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 8a3 3 0 0 1 6 0" />
                    </svg>
                    <span
                        v-if="totalCartCount > 0"
                        class="absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-amberAccent text-white text-[10px] font-bold flex items-center justify-center leading-none"
                    >
                        {{ totalCartCount }}
                    </span>
                </button>

                <router-link
                    v-if="authState.user"
                    :to="authState.user.isAdmin ? '/admin' : '/dasbor'"
                    :title="authState.user.name"
                    :aria-label="authState.user.name"
                    class="hidden md:flex w-10 h-10 rounded-full border border-white/15 items-center justify-center text-white hover:border-amberAccent transition overflow-hidden shrink-0"
                >
                    <img
                        v-if="authState.user.avatar"
                        :src="authState.user.avatar"
                        :alt="authState.user.name"
                        class="w-full h-full object-cover"
                    />
                    <span
                        v-else
                        class="w-full h-full bg-amberAccent text-white text-xs font-bold flex items-center justify-center"
                    >
                        {{ (authState.user.name || 'U').slice(0, 2).toUpperCase() }}
                    </span>
                </router-link>
                <router-link
                    v-else
                    to="/login"
                    class="hidden md:inline-flex items-center gap-1.5 h-10 px-4 rounded-full bg-amberAccent hover:bg-amber-600 text-white text-xs font-semibold transition"
                >
                    <span>Masuk</span>
                </router-link>

                <button
                    type="button"
                    @click="sidebarOpen = true"
                    aria-label="Buka menu"
                    class="md:hidden w-10 h-10 rounded-full border border-white/15 flex items-center justify-center text-white hover:border-amberAccent hover:text-amberAccent transition"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>
            </div>
        </div>

        <div id="header-nav-bar" class="hidden md:block w-full border-t border-white/10">
            <nav class="max-w-[1000px] mx-auto px-5 sm:px-8 h-11 flex items-center gap-7 text-sm font-medium text-white/75">
                <a href="#produk" @click.prevent="goToSection('#produk')" class="hover:text-amberAccent transition">Katalog Produk</a>
                <a href="#layanan" @click.prevent="goToSection('#layanan')" class="hover:text-amberAccent transition">Layanan Online</a>
                <a href="#ulasan" @click.prevent="goToSection('#ulasan')" class="hover:text-amberAccent transition">Ulasan</a>
                <a href="#faq" @click.prevent="goToSection('#faq')" class="hover:text-amberAccent transition">FAQ</a>
            </nav>
        </div>
    </header>

    <div
        v-if="sidebarOpen"
        @click="sidebarOpen = false"
        class="fixed inset-0 z-50 bg-black/50 backdrop-blur-xs md:hidden transition-opacity duration-300"
    ></div>
    <aside
        :class="[
            'fixed top-0 left-0 z-50 h-full w-72 max-w-[82vw] bg-white dark:bg-forest border-r border-line dark:border-white/10 shadow-2xl transform transition-transform duration-300 ease-in-out md:hidden flex flex-col',
            sidebarOpen ? 'translate-x-0' : '-translate-x-full'
        ]"
    >
        <div class="h-16 px-5 border-b border-line dark:border-white/10 flex items-center justify-between">
            <span class="font-serif text-xl text-pine dark:text-white">{{ brandName }}<span class="text-amberAccent">.</span></span>
            <button
                type="button"
                @click="sidebarOpen = false"
                aria-label="Tutup menu"
                class="w-9 h-9 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>
        <nav class="p-4 flex flex-col gap-1.5 text-sm font-medium text-pine dark:text-white/90">
            <a href="#produk" @click.prevent="goToSection('#produk')" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-soft dark:hover:bg-white/10 transition">
                <svg class="w-5 h-5 text-muted dark:text-white/60 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h4a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h4a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                </svg>
                <span>Katalog Produk</span>
            </a>
            <a href="#layanan" @click.prevent="goToSection('#layanan')" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-soft dark:hover:bg-white/10 transition">
                <svg class="w-5 h-5 text-muted dark:text-white/60 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                </svg>
                <span>Layanan Online</span>
            </a>
            <a href="#ulasan" @click.prevent="goToSection('#ulasan')" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-soft dark:hover:bg-white/10 transition">
                <svg class="w-5 h-5 text-muted dark:text-white/60 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.96a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.447a1 1 0 00-.364 1.118l1.287 3.96c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.175 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.287-3.96a1 1 0 00-.364-1.118L2.98 9.387c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.286-3.96z" />
                </svg>
                <span>Ulasan Pelanggan</span>
            </a>
            <a href="#faq" @click.prevent="goToSection('#faq')" class="flex items-center gap-3 px-4 py-3 rounded-lg hover:bg-soft dark:hover:bg-white/10 transition">
                <svg class="w-5 h-5 text-muted dark:text-white/60 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <span>Pertanyaan Umum</span>
            </a>
            <div class="pt-2 mt-2 border-t border-line dark:border-white/10">
                <router-link
                    v-if="authState.user"
                    :to="authState.user.isAdmin ? '/admin' : '/dasbor'"
                    @click="sidebarOpen = false"
                    class="flex items-center gap-3 px-4 py-3 rounded-lg bg-amberAccent/10 text-pine dark:text-white font-semibold hover:bg-amberAccent/20 transition"
                >
                    <svg class="w-5 h-5 text-amberAccent shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    <span>{{ authState.user.isAdmin ? 'Panel Admin' : `Dasbor Akun (${authState.user.name})` }}</span>
                </router-link>
                <router-link
                    v-else
                    to="/login"
                    @click="sidebarOpen = false"
                    class="flex items-center gap-3 px-4 py-3 rounded-lg bg-amberAccent text-white font-semibold hover:bg-amber-600 transition"
                >
                    <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                    </svg>
                    <span>Masuk / Daftar Akun</span>
                </router-link>
            </div>
        </nav>
    </aside>

    <nav class="md:hidden fixed bottom-0 left-0 right-0 z-40 h-16 bg-white/95 dark:bg-forest/95 backdrop-blur-md border-t border-line dark:border-white/10 grid grid-cols-3">
        <button type="button" @click="openMobileSearchModal" class="flex flex-col items-center justify-center gap-1 text-pine dark:text-white/80 hover:text-amberAccent transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15z" />
            </svg>
            <span class="text-[11px] font-medium">Cari</span>
        </button>

        <button type="button" @click="emit('open-wishlist')" class="relative flex flex-col items-center justify-center gap-1 text-pine dark:text-white/80 hover:text-amberAccent transition">
            <div class="relative">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z" />
                </svg>
                <span
                    v-if="totalWishlistCount > 0"
                    class="absolute -top-1.5 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center"
                >
                    {{ totalWishlistCount }}
                </span>
            </div>
            <span class="text-[11px] font-medium">Wishlist</span>
        </button>

        <button type="button" @click="emit('open-cart')" class="relative flex flex-col items-center justify-center gap-1 text-pine dark:text-white/80 hover:text-amberAccent transition">
            <div class="relative">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 7h12l1 12H5L6 7z" />
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 7a3 3 0 0 1 6 0" />
                </svg>
                <span
                    v-if="totalCartCount > 0"
                    class="absolute -top-1.5 -right-2 min-w-[16px] h-4 px-1 rounded-full bg-amberAccent text-white text-[10px] font-bold flex items-center justify-center"
                >
                    {{ totalCartCount }}
                </span>
            </div>
            <span class="text-[11px] font-medium">Keranjang</span>
        </button>
    </nav>

    <div
        v-if="showMobileSearch"
        @click.self="showMobileSearch = false"
        class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/50 backdrop-blur-xs"
    >
        <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md p-6 shadow-2xl relative">
            <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
            <button
                type="button"
                @click="showMobileSearch = false"
                aria-label="Tutup pencarian"
                class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
            >
                &times;
            </button>
            <h3 class="font-serif text-2xl text-pine dark:text-white mb-4">Cari Produk &amp; Layanan</h3>
            <form @submit.prevent="submitMobileSearch" class="flex gap-2">
                <input
                    ref="mobileSearchInputRef"
                    :value="mobileSearchInput"
                    @input="onMobileSearchInput"
                    type="search"
                    autocomplete="off"
                    placeholder="Ketik nama aplikasi..."
                    class="flex-1 h-11 px-4 rounded-lg bg-soft dark:bg-white/10 border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent"
                />
                <button type="submit" class="px-5 h-11 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">
                    Cari
                </button>
            </form>

            <div v-if="mobileSearchInput.trim().length > 0" class="mt-4 border-t border-line dark:border-white/10 pt-3 max-h-72 overflow-y-auto">
                <p v-if="liveLoading" class="py-4 text-center text-xs text-muted dark:text-white/60">
                    Mencari "{{ mobileSearchInput.trim() }}"...
                </p>
                <p v-else-if="liveProducts.length === 0 && liveServices.length === 0" class="py-4 text-center text-xs text-muted dark:text-white/60">
                    Tidak ada hasil untuk "{{ mobileSearchInput.trim() }}".
                </p>
                <div v-else class="space-y-1.5">
                    <button
                        v-for="p in liveProducts"
                        :key="p.code"
                        type="button"
                        @click="goToProductDetail(p.slug)"
                        class="w-full p-2 rounded-lg flex items-center gap-3 text-left hover:bg-soft dark:hover:bg-white/10 transition"
                    >
                        <img :src="p.thumbnail" :alt="p.name" class="w-10 h-10 rounded-lg object-cover border border-line dark:border-white/10 shrink-0" />
                        <div class="min-w-0 flex-1">
                            <p class="font-serif text-sm text-pine dark:text-white truncate">{{ p.name }}</p>
                            <p class="text-[11px] text-muted dark:text-white/60 truncate">{{ p.price }}</p>
                        </div>
                    </button>
                    <button
                        v-for="s in liveServices"
                        :key="s.id"
                        type="button"
                        @click="goToServicesWithQuery()"
                        class="w-full p-2 rounded-lg flex items-center justify-between gap-3 text-left hover:bg-soft dark:hover:bg-white/10 transition"
                    >
                        <div class="min-w-0 flex-1">
                            <p class="font-serif text-sm text-pine dark:text-white truncate">{{ s.name }}</p>
                            <p class="text-[11px] text-muted dark:text-white/60 truncate">{{ s.tagline }}</p>
                        </div>
                        <span class="text-[10px] font-medium text-amberAccent shrink-0">{{ s.type }}</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
