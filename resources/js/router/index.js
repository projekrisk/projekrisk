import { createRouter, createWebHistory } from 'vue-router';
import { authState, fetchAuthUser } from '../stores/auth';
import HomeView from '../views/HomeView.vue';

const DEFAULT_DESCRIPTION =
    'Projekrisk menyediakan sistem dan aplikasi bisnis siap pakai maupun kustom (Kasir POS, Klinik, Gudang, Sekolah, Absensi) serta layanan web profesional di Indonesia.';

const routes = [
    {
        path: '/',
        name: 'home',
        component: HomeView,
        meta: {
            title: 'Projekrisk — Sistem & Aplikasi Bisnis Siap Pakai & Kustom',
            description: DEFAULT_DESCRIPTION,
        },
    },
    {
        path: '/produk',
        name: 'products-catalog',
        component: () => import('../views/ProductsCatalogView.vue'),
        meta: {
            title: 'Katalog Produk — Projekrisk',
            description: 'Jelajahi katalog sistem dan aplikasi bisnis siap pakai dari Projekrisk.',
        },
    },
    {
        path: '/produk/:slug',
        name: 'product-detail',
        component: () => import('../views/ProductDetailView.vue'),
        meta: {
            title: 'Detail Produk — Projekrisk',
            description: 'Detail fitur, spesifikasi, panduan penggunaan, dan harga aplikasi Projekrisk.',
        },
    },
    {
        path: '/layanan',
        name: 'services-catalog',
        component: () => import('../views/ServicesCatalogView.vue'),
        meta: {
            title: 'Layanan Online — Projekrisk',
            description: 'Daftar layanan online berbasis web gratis dan berlangganan dari Projekrisk.',
        },
    },
    {
        path: '/panduan',
        name: 'guides',
        component: () => import('../views/GuidesView.vue'),
        meta: {
            title: 'Panduan Produk — Projekrisk',
            description: 'Dokumentasi dan panduan penggunaan sistem dan aplikasi Projekrisk.',
        },
    },
    {
        path: '/panduan/:slug',
        name: 'guide-detail',
        component: () => import('../views/GuideDetailView.vue'),
        meta: {
            title: 'Detail Panduan — Projekrisk',
            description: 'Langkah-langkah penggunaan aplikasi Projekrisk.',
        },
    },
    {
        path: '/kontak',
        name: 'contact',
        component: () => import('../views/ContactView.vue'),
        meta: {
            title: 'Kontak & Konsultasi — Projekrisk',
            description: 'Hubungi tim Projekrisk untuk konsultasi dan pemesanan aplikasi bisnis kustom.',
        },
    },
    {
        path: '/login',
        name: 'login',
        component: () => import('../views/AuthView.vue'),
        meta: { title: 'Masuk Akun — Projekrisk', robots: 'noindex, nofollow' },
    },
    {
        path: '/register',
        name: 'register',
        component: () => import('../views/AuthView.vue'),
        meta: { title: 'Daftar Akun — Projekrisk', robots: 'noindex, nofollow' },
    },
    {
        path: '/lupa-password',
        name: 'forgot-password',
        component: () => import('../views/AuthView.vue'),
        meta: { title: 'Lupa Password — Projekrisk', robots: 'noindex, nofollow' },
    },
    {
        path: '/reset-password',
        name: 'reset-password',
        component: () => import('../views/AuthView.vue'),
        meta: { title: 'Atur Ulang Password — Projekrisk', robots: 'noindex, nofollow' },
    },
    {
        path: '/daftar',
        redirect: '/register',
    },
    {
        path: '/dasbor',
        name: 'user-dashboard',
        component: () => import('../views/UserDashboardView.vue'),
        meta: { title: 'Dasbor Pesanan — Projekrisk', requiresAuth: true, robots: 'noindex, nofollow' },
    },
    {
        path: '/checkout',
        name: 'checkout',
        component: () => import('../views/CheckoutView.vue'),
        meta: { title: 'Checkout Pesanan — Projekrisk', robots: 'noindex, nofollow' },
    },
    {
        path: '/invoice/:code',
        name: 'invoice',
        component: () => import('../views/InvoiceView.vue'),
        meta: { title: 'Invoice Pembelian — Projekrisk', requiresAuth: true, robots: 'noindex, nofollow' },
    },
    {
        path: '/admin',
        name: 'admin',
        component: () => import('../views/AdminView.vue'),
        meta: { title: 'Panel Admin — Projekrisk', requiresAdmin: true, robots: 'noindex, nofollow' },
    },
    {
        path: '/privasi',
        name: 'privacy',
        component: () => import('../views/LegalView.vue'),
        props: { type: 'privacy' },
        meta: { title: 'Kebijakan Privasi — Projekrisk', description: 'Kebijakan privasi pengguna layanan Projekrisk.' },
    },
    {
        path: '/ketentuan',
        name: 'terms',
        component: () => import('../views/LegalView.vue'),
        props: { type: 'terms' },
        meta: { title: 'Ketentuan Layanan — Projekrisk', description: 'Ketentuan penggunaan produk dan layanan Projekrisk.' },
    },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior(to) {
        if (to.hash) {
            return { el: to.hash, behavior: 'smooth' };
        }
        return { top: 0 };
    },
});

function setMetaTag(attr, key, value) {
    if (!value) return;
    let el = document.head.querySelector(`meta[${attr}="${key}"]`);
    if (!el) {
        el = document.createElement('meta');
        el.setAttribute(attr, key);
        document.head.appendChild(el);
    }
    el.setAttribute('content', value);
}

router.beforeEach(async (to) => {
    if (to.meta?.requiresAdmin || to.meta?.requiresAuth) {
        if (!authState.loaded) {
            await fetchAuthUser();
        }
        if (!authState.user) {
            return { path: '/login', query: { redirect: to.fullPath } };
        }
        if (to.meta?.requiresAdmin && !authState.user.isAdmin) {
            return '/dasbor';
        }
    }
    return true;
});

router.afterEach((to) => {
    const title = to.meta?.title || 'Projekrisk — Sistem & Aplikasi';
    const description = to.meta?.description || DEFAULT_DESCRIPTION;
    const robots = to.meta?.robots || 'index, follow';
    const url = `${window.location.origin}${to.fullPath}`;

    document.title = title;
    setMetaTag('name', 'description', description);
    setMetaTag('name', 'robots', robots);
    setMetaTag('property', 'og:title', title);
    setMetaTag('property', 'og:description', description);
    setMetaTag('property', 'og:url', url);
    setMetaTag('name', 'twitter:title', title);
    setMetaTag('name', 'twitter:description', description);

    const canonical = document.head.querySelector('link[rel="canonical"]');
    if (canonical) {
        canonical.setAttribute('href', `${window.location.origin}${to.path}`);
    }
});

export default router;
