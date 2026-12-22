<script setup>
import { computed, nextTick, onMounted, onUnmounted, reactive, ref, watch } from 'vue';
import { useRouter } from 'vue-router';
import AdminPagination from '../components/AdminPagination.vue';
import ModernSelect from '../components/ModernSelect.vue';
import { authState, fetchAuthUser, logoutUser } from '../stores/auth';
import { useIdleLogout } from '../stores/sessionSecurity';
import { isDarkMode, toggleThemeMode } from '../stores/theme';

const router = useRouter();

const activePage = ref('ringkasan');
const sidebarOpen = ref(false);
const sidebarCollapsed = ref(false);
try {
    sidebarCollapsed.value = localStorage.getItem('projekrisk_admin_sidebar_collapsed') === '1';
} catch {
    sidebarCollapsed.value = false;
}
const isDark = isDarkMode;

const orders = ref([]);
const products = ref([]);
const existingCategories = ref([]);
const onlineServices = ref([]);
const reviews = ref([]);
const faqs = ref([]);
const guides = ref([]);
const members = ref([]);
const paymentAccounts = ref([]);
const dataVersion = ref('1');

const stats = reactive({
    revenueFormatted: 'Rp 15,8 jt',
    currentMonthLabel: 'Desember 2026',
});

const settings = reactive({
    brandName: 'Projekrisk',
    whatsappNumber: '6281234567890',
    officialEmail: 'admin@projekrisk.id',
    acceptCustomOrders: true,
    hasCustomPassword: false,
});

const accountMenuOpen = ref(false);
const passwordSaving = ref(false);
const passwordError = ref('');
const showPasswordFields = reactive({
    current: false,
    next: false,
    confirm: false,
});
const passwordForm = reactive({
    current_password: '',
    password: '',
    password_confirmation: '',
});

const activeOrderFilter = ref('all');
const ordersSearch = ref('');
const productsSearch = ref('');
const servicesSearch = ref('');
const reviewsSearch = ref('');
const faqsSearch = ref('');
const guidesSearch = ref('');
const membersSearch = ref('');
const transactionsSearch = ref('');
const transactionsFilter = ref('all');
const paymentAccountsSearch = ref('');
const transaksiTab = ref('transaksi');
const globalSearch = ref('');

const ADMIN_PAGE_SIZE = 10;
const tablePages = reactive({
    pesanan: 1,
    produk: 1,
    layanan: 1,
    ulasan: 1,
    faq: 1,
    panduan: 1,
    member: 1,
    transaksi: 1,
    pembayaran: 1,
});

const showOrderModal = ref(false);
const editingOrderId = ref(null);
const orderForm = reactive({
    client: '',
    product: 'RiskPOS Kasir & Stok',
    price: '',
    status: 'Baru',
});

const productFormOpen = ref(false);
const productFormTab = ref('info');
const editingProductId = ref(null);
const editingProductCode = ref('');
const slugTouched = ref(false);
const categoryDropdownOpen = ref(false);
const productForm = reactive({
    name: '',
    slug: '',
    category: '',
    price: '',
    original_price: '',
    duration_label: '',
    duration_days: '',
    badge: 'TERBARU',
    thumbnail: '',
    preview: [''],
    tagline: '',
    description: '',
    devices: 'Web, Desktop, & Mobile',
    scope: 'Siap pakai & kustom',
    support: 'Panduan & konsultasi',
    app_file_path: '',
    app_file_name: '',
});

const categorySuggestions = computed(() => {
    if (existingCategories.value.length === 0) return [];
    const q = productForm.category.trim().toLowerCase();
    if (!q) return existingCategories.value;
    return existingCategories.value.filter(
        (c) => c.toLowerCase().includes(q) && c.toLowerCase() !== q
    );
});

function toSlug(text) {
    return (text || '')
        .toString()
        .toLowerCase()
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/[^a-z0-9\s-]/g, '')
        .trim()
        .replace(/\s+/g, '-')
        .replace(/-+/g, '-');
}

function onProductNameInput() {
    if (!slugTouched.value) {
        productForm.slug = toSlug(productForm.name);
    }
}

function selectCategorySuggestion(cat) {
    productForm.category = cat;
    categoryDropdownOpen.value = false;
}

function closeCategoryDropdownDelayed() {
    setTimeout(() => {
        categoryDropdownOpen.value = false;
    }, 150);
}

const showServiceModal = ref(false);
const editingServiceId = ref(null);
const serviceForm = reactive({
    name: '',
    type: 'Gratis',
    url: '#',
    action_label: 'Coba Sekarang',
    tagline: '',
});

const showReviewModal = ref(false);
const editingReviewId = ref(null);
const reviewForm = reactive({
    author_name: '',
    author_role: '',
    rating: 5,
    content: '',
});

const showFaqModal = ref(false);
const editingFaqId = ref(null);
const faqForm = reactive({
    question: '',
    answer: '',
});

const showAccountModal = ref(false);
const editingAccountId = ref(null);
const accountForm = reactive({
    bank_name: '',
    account_number: '',
    account_holder: '',
});

const showProofModal = ref(false);
const activeProofOrder = ref(null);
const proofFullscreen = ref(false);

const confirmDeleteModal = reactive({
    open: false,
    title: 'Konfirmasi Hapus',
    message: 'Apakah Anda yakin ingin menghapus data ini?',
    loading: false,
    onConfirm: null,
});

function requestDeleteConfirm({ title, message, onConfirm }) {
    confirmDeleteModal.title = title || 'Konfirmasi Hapus';
    confirmDeleteModal.message = message || 'Tindakan ini tidak dapat dibatalkan.';
    confirmDeleteModal.onConfirm = onConfirm;
    confirmDeleteModal.loading = false;
    confirmDeleteModal.open = true;
}

function closeDeleteConfirm() {
    if (confirmDeleteModal.loading) return;
    confirmDeleteModal.open = false;
    confirmDeleteModal.onConfirm = null;
}

async function executeDeleteConfirm() {
    if (!confirmDeleteModal.onConfirm || confirmDeleteModal.loading) return;
    confirmDeleteModal.loading = true;
    try {
        await confirmDeleteModal.onConfirm();
        confirmDeleteModal.open = false;
        confirmDeleteModal.onConfirm = null;
    } finally {
        confirmDeleteModal.loading = false;
    }
}

function openProofModal(t) {
    activeProofOrder.value = t;
    proofFullscreen.value = false;
    showProofModal.value = true;
}

const guideFormOpen = ref(false);
const editingGuideId = ref(null);
const guideSlugTouched = ref(false);
const guideEditorRef = ref(null);
const guideForm = reactive({
    product_id: '',
    title: '',
    slug: '',
    summary: '',
    content: '',
});

const productOptions = computed(() =>
    products.value.map((p) => ({
        value: p.dbId,
        label: `${p.code} — ${p.name}`,
    }))
);

function onGuideTitleInput() {
    if (!guideSlugTouched.value) {
        guideForm.slug = toSlug(guideForm.title);
    }
}

const productEditorRef = ref(null);

function syncProductEditorContent() {
    if (productEditorRef.value) {
        productForm.description = productEditorRef.value.innerHTML;
    }
}

function execProductCommand(command) {
    if (!productEditorRef.value) return;
    productEditorRef.value.focus();
    document.execCommand(command, false, null);
    syncProductEditorContent();
}

function syncGuideEditorContent() {
    if (guideEditorRef.value) {
        guideForm.content = guideEditorRef.value.innerHTML;
    }
}

function execGuideCommand(command) {
    if (!guideEditorRef.value) return;
    guideEditorRef.value.focus();
    document.execCommand(command, false, null);
    syncGuideEditorContent();
}

const toastMessage = ref('');
const toastVisible = ref(false);
let toastTimer = null;

const activeExpandedRow = ref(null);
function toggleRow(key) {
    activeExpandedRow.value = activeExpandedRow.value === key ? null : key;
}
function isRowExpanded(key) {
    return activeExpandedRow.value === key;
}

const uploadingThumb = ref(false);
const uploadingGallery = ref(false);
const uploadingAppFile = ref(false);

async function uploadAppFile(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    uploadingAppFile.value = true;
    try {
        const formData = new FormData();
        formData.append('file', file);
        const res = await fetch('/api/admin/upload-app-file', {
            method: 'POST',
            headers: { Accept: 'application/json' },
            body: formData,
        });
        const data = await res.json();
        if (!res.ok) {
            throw new Error(data.message || 'Gagal mengunggah file aplikasi');
        }
        productForm.app_file_path = data.path;
        productForm.app_file_name = data.name;
        showToast(data.message || 'File aplikasi berhasil diunggah');
    } catch (err) {
        showToast(err.message || 'Gagal mengunggah file aplikasi');
    } finally {
        uploadingAppFile.value = false;
        e.target.value = '';
    }
}

function clearAppFile() {
    productForm.app_file_path = '';
    productForm.app_file_name = '';
}

async function uploadImageFile(file) {
    const formData = new FormData();
    formData.append('image', file);
    const res = await fetch('/api/admin/upload-image', {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: formData,
    });
    const data = await res.json();
    if (!res.ok) {
        throw new Error(data.message || 'Gagal mengunggah foto');
    }
    return data.url;
}

async function uploadMainThumbnail(e) {
    const file = e.target.files?.[0];
    if (!file) return;
    uploadingThumb.value = true;
    try {
        const url = await uploadImageFile(file);
        productForm.thumbnail = url;
        if (productForm.preview.length === 1 && !productForm.preview[0]) {
            productForm.preview[0] = url;
        }
        showToast('Foto utama berhasil diunggah');
    } catch (err) {
        showToast(err.message || 'Gagal mengunggah foto');
    } finally {
        uploadingThumb.value = false;
        e.target.value = '';
    }
}

async function uploadGalleryImages(e) {
    const files = Array.from(e.target.files || []);
    if (files.length === 0) return;
    uploadingGallery.value = true;
    try {
        for (const file of files) {
            const url = await uploadImageFile(file);
            if (productForm.preview.length === 1 && !productForm.preview[0]) {
                productForm.preview[0] = url;
            } else {
                productForm.preview.push(url);
            }
        }
        showToast(`${files.length} foto galeri berhasil diunggah`);
    } catch (err) {
        showToast(err.message || 'Gagal mengunggah foto galeri');
    } finally {
        uploadingGallery.value = false;
        e.target.value = '';
    }
}

let channel = null;
let pollTimer = null;

const pageTitles = {
    ringkasan: 'Ringkasan',
    pesanan: 'Pesanan',
    member: 'Member',
    transaksi: 'Transaksi',
    produk: 'Katalog Produk',
    layanan: 'Layanan Online',
    ulasan: 'Ulasan Pelanggan',
    faq: 'Pertanyaan Umum (FAQ)',
    panduan: 'Panduan Produk',
    pengaturan: 'Pengaturan',
    password: 'Ganti Password',
};

const currentTitle = computed(() => pageTitles[activePage.value] || 'Panel Admin');
const newOrdersCount = computed(() => orders.value.filter((o) => o.status === 'Baru').length);
const pendingTransactionsCount = computed(() => orders.value.filter((o) => o.paymentStatus !== 'Lunas').length);
const freeServicesCount = computed(() => onlineServices.value.filter((s) => s.type === 'Gratis').length);
const paidServicesCount = computed(() => onlineServices.value.filter((s) => s.type !== 'Gratis').length);

const filteredOrders = computed(() => {
    const q = ordersSearch.value.trim().toLowerCase();
    return orders.value.filter((o) => {
        const matchStatus = activeOrderFilter.value === 'all' || o.status === activeOrderFilter.value;
        const matchSearch =
            !q ||
            o.id.toLowerCase().includes(q) ||
            o.client.toLowerCase().includes(q) ||
            o.product.toLowerCase().includes(q);
        return matchStatus && matchSearch;
    });
});

const filteredProducts = computed(() => {
    const q = productsSearch.value.trim().toLowerCase();
    if (!q) return products.value;
    return products.value.filter(
        (p) =>
            (p.code || '').toLowerCase().includes(q) ||
            (p.name || '').toLowerCase().includes(q) ||
            (p.category || '').toLowerCase().includes(q) ||
            (p.badge || '').toLowerCase().includes(q) ||
            (p.devices || '').toLowerCase().includes(q)
    );
});

const filteredServices = computed(() => {
    const q = servicesSearch.value.trim().toLowerCase();
    if (!q) return onlineServices.value;
    return onlineServices.value.filter(
        (s) =>
            (s.name || '').toLowerCase().includes(q) ||
            (s.type || '').toLowerCase().includes(q) ||
            (s.tagline || '').toLowerCase().includes(q)
    );
});

const filteredReviews = computed(() => {
    const q = reviewsSearch.value.trim().toLowerCase();
    if (!q) return reviews.value;
    return reviews.value.filter(
        (r) =>
            (r.author_name || '').toLowerCase().includes(q) ||
            (r.author_role || '').toLowerCase().includes(q) ||
            (r.content || '').toLowerCase().includes(q)
    );
});

const filteredFaqs = computed(() => {
    const q = faqsSearch.value.trim().toLowerCase();
    if (!q) return faqs.value;
    return faqs.value.filter(
        (f) =>
            (f.question || '').toLowerCase().includes(q) ||
            (f.answer || '').toLowerCase().includes(q)
    );
});

const filteredGuides = computed(() => {
    const q = guidesSearch.value.trim().toLowerCase();
    if (!q) return guides.value;
    return guides.value.filter(
        (g) =>
            (g.title || '').toLowerCase().includes(q) ||
            (g.product_name || '').toLowerCase().includes(q) ||
            (g.summary || '').toLowerCase().includes(q)
    );
});

const filteredMembers = computed(() => {
    const q = membersSearch.value.trim().toLowerCase();
    if (!q) return members.value;
    return members.value.filter(
        (m) =>
            (m.name || '').toLowerCase().includes(q) ||
            (m.email || '').toLowerCase().includes(q)
    );
});

const filteredTransactions = computed(() => {
    const q = transactionsSearch.value.trim().toLowerCase();
    return orders.value.filter((o) => {
        const payStatus = o.paymentStatus || 'Belum Dibayar';
        const matchStatus = transactionsFilter.value === 'all' || payStatus === transactionsFilter.value;
        const matchSearch =
            !q ||
            (o.id || '').toLowerCase().includes(q) ||
            (o.paymentReference || '').toLowerCase().includes(q) ||
            (o.client || '').toLowerCase().includes(q) ||
            (o.product || '').toLowerCase().includes(q) ||
            (o.paymentMethod || '').toLowerCase().includes(q);
        return matchStatus && matchSearch;
    });
});

const filteredPaymentAccounts = computed(() => {
    const q = paymentAccountsSearch.value.trim().toLowerCase();
    if (!q) return paymentAccounts.value;
    return paymentAccounts.value.filter(
        (a) =>
            (a.bank_name || '').toLowerCase().includes(q) ||
            (a.account_number || '').toLowerCase().includes(q) ||
            (a.account_holder || '').toLowerCase().includes(q)
    );
});

function slicePage(items, page) {
    const totalPages = Math.max(1, Math.ceil(items.length / ADMIN_PAGE_SIZE));
    const safePage = Math.min(Math.max(1, page), totalPages);
    const start = (safePage - 1) * ADMIN_PAGE_SIZE;
    return items.slice(start, start + ADMIN_PAGE_SIZE);
}

const paginatedOrders = computed(() => slicePage(filteredOrders.value, tablePages.pesanan));
const paginatedProducts = computed(() => slicePage(filteredProducts.value, tablePages.produk));
const paginatedServices = computed(() => slicePage(filteredServices.value, tablePages.layanan));
const paginatedReviews = computed(() => slicePage(filteredReviews.value, tablePages.ulasan));
const paginatedFaqs = computed(() => slicePage(filteredFaqs.value, tablePages.faq));
const paginatedGuides = computed(() => slicePage(filteredGuides.value, tablePages.panduan));
const paginatedMembers = computed(() => slicePage(filteredMembers.value, tablePages.member));
const paginatedTransactions = computed(() => slicePage(filteredTransactions.value, tablePages.transaksi));
const paginatedPaymentAccounts = computed(() => slicePage(filteredPaymentAccounts.value, tablePages.pembayaran));

watch([ordersSearch, activeOrderFilter], () => {
    tablePages.pesanan = 1;
});
watch(productsSearch, () => {
    tablePages.produk = 1;
});
watch(servicesSearch, () => {
    tablePages.layanan = 1;
});
watch(reviewsSearch, () => {
    tablePages.ulasan = 1;
});
watch(faqsSearch, () => {
    tablePages.faq = 1;
});
watch(guidesSearch, () => {
    tablePages.panduan = 1;
});
watch(membersSearch, () => {
    tablePages.member = 1;
});
watch([transactionsSearch, transactionsFilter], () => {
    tablePages.transaksi = 1;
});
watch(paymentAccountsSearch, () => {
    tablePages.pembayaran = 1;
});

function clampPage(key, totalItems) {
    const maxPage = Math.max(1, Math.ceil(totalItems / ADMIN_PAGE_SIZE));
    if (tablePages[key] > maxPage) {
        tablePages[key] = maxPage;
    }
}

watch(() => filteredOrders.value.length, (len) => clampPage('pesanan', len));
watch(() => filteredProducts.value.length, (len) => clampPage('produk', len));
watch(() => filteredServices.value.length, (len) => clampPage('layanan', len));
watch(() => filteredReviews.value.length, (len) => clampPage('ulasan', len));
watch(() => filteredFaqs.value.length, (len) => clampPage('faq', len));
watch(() => filteredGuides.value.length, (len) => clampPage('panduan', len));
watch(() => filteredMembers.value.length, (len) => clampPage('member', len));
watch(() => filteredTransactions.value.length, (len) => clampPage('transaksi', len));
watch(() => filteredPaymentAccounts.value.length, (len) => clampPage('pembayaran', len));

function showToast(msg) {
    toastMessage.value = msg;
    toastVisible.value = true;
    if (toastTimer) clearTimeout(toastTimer);
    toastTimer = setTimeout(() => {
        toastVisible.value = false;
    }, 2500);
}

function broadcastChange() {
    if (channel) {
        channel.postMessage({ type: 'updated', at: Date.now() });
    }
}

function getStatusClass(status) {
    if (status === 'Baru') return 'bg-amberAccent/15 text-amberAccent';
    if (status === 'Proses') return 'bg-latestBrown/15 text-latestBrown dark:bg-white/10 dark:text-white';
    return 'bg-preorderGreen/20 text-preorderGreen';
}

function switchPage(pageKey) {
    activePage.value = pageKey;
    if (pageKey === 'produk') {
        productFormOpen.value = false;
    }
    if (pageKey === 'panduan') {
        guideFormOpen.value = false;
    }
    accountMenuOpen.value = false;
    sidebarOpen.value = false;
}

function openPasswordPage() {
    passwordError.value = '';
    passwordForm.current_password = '';
    passwordForm.password = '';
    passwordForm.password_confirmation = '';
    activePage.value = 'password';
    accountMenuOpen.value = false;
    sidebarOpen.value = false;
}

function toggleTheme() {
    toggleThemeMode();
}

function toggleDesktopSidebar() {
    sidebarCollapsed.value = !sidebarCollapsed.value;
    try {
        localStorage.setItem('projekrisk_admin_sidebar_collapsed', sidebarCollapsed.value ? '1' : '0');
    } catch {

    }
}

function onGlobalSearchInput() {
    transactionsSearch.value = globalSearch.value;
    if (globalSearch.value.trim().length > 0) {
        activePage.value = 'transaksi';
    }
}

function onProductImageError(e, name) {
    e.target.src = `https://placehold.co/200x200/F5F5F4/111827?text=${encodeURIComponent(name)}`;
}

async function fetchDashboard() {
    try {
        const res = await fetch('/api/admin/dashboard', { credentials: 'same-origin' });
        if (res.status === 401) {
            router.replace({ path: '/login', query: { redirect: '/admin' } });
            return;
        }
        if (res.status === 403) {
            router.replace('/dasbor');
            return;
        }
        if (!res.ok) return;
        const data = await res.json();
        dataVersion.value = data.version || '1';
        orders.value = data.orders || [];
        products.value = data.products || [];
        existingCategories.value = data.categories || [];
        onlineServices.value = data.onlineServices || [];
        reviews.value = data.reviews || [];
        faqs.value = data.faqs || [];
        guides.value = data.guides || [];
        members.value = data.members || [];
        paymentAccounts.value = data.paymentAccounts || [];
        if (data.settings) {
            settings.brandName = data.settings.brandName || 'Projekrisk';
            settings.whatsappNumber = data.settings.whatsappNumber || '6281234567890';
            settings.officialEmail = data.settings.officialEmail || 'admin@projekrisk.id';
            settings.acceptCustomOrders = data.settings.acceptCustomOrders ?? true;
            settings.hasCustomPassword = Boolean(data.settings.hasCustomPassword);
        }
        if (data.stats) {
            stats.revenueFormatted = data.stats.revenueFormatted || 'Rp 0';
            stats.currentMonthLabel = data.stats.currentMonthLabel || 'Desember 2026';
        }
    } catch {
        showToast('Gagal memuat data admin');
    }
}

async function checkSyncVersion() {
    try {
        const res = await fetch('/api/sync-version');
        if (!res.ok) return;
        const data = await res.json();
        if (data.version && data.version !== dataVersion.value) {
            await fetchDashboard();
        }
    } catch {

    }
}

function openCreateOrderModal() {
    editingOrderId.value = null;
    orderForm.client = '';
    orderForm.product = 'RiskPOS Kasir & Stok';
    orderForm.price = '';
    orderForm.status = 'Baru';
    showOrderModal.value = true;
}

function openEditOrderModal(o) {
    editingOrderId.value = o.dbId;
    orderForm.client = o.client;
    orderForm.product = o.product;
    orderForm.price = o.price;
    orderForm.status = o.status;
    showOrderModal.value = true;
}

async function submitOrderForm() {
    const isEdit = Boolean(editingOrderId.value);
    const url = isEdit ? `/api/admin/orders/${editingOrderId.value}` : '/api/admin/orders';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(orderForm),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal menyimpan pesanan');
            return;
        }
        showOrderModal.value = false;
        showToast(data.message);
        await fetchDashboard();
        broadcastChange();
    } catch {
        showToast('Terjadi kesalahan jaringan');
    }
}

async function cycleOrderStatus(order) {
    try {
        const res = await fetch(`/api/admin/orders/${order.dbId}/status`, {
            method: 'PATCH',
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok) return;
        order.status = data.order.status;
        showToast(data.message);
        broadcastChange();
    } catch {
        showToast('Gagal mengubah status');
    }
}

function deleteOrder(order) {
    requestDeleteConfirm({
        title: 'Hapus Pesanan',
        message: `Hapus pesanan ${order.id} (${order.client})? Data yang dihapus tidak dapat dikembalikan.`,
        onConfirm: async () => {
            try {
                const res = await fetch(`/api/admin/orders/${order.dbId}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) return;
                showToast(data.message);
                await fetchDashboard();
                broadcastChange();
            } catch {
                showToast('Gagal menghapus pesanan');
            }
        },
    });
}

function openCreateProductPage() {
    editingProductId.value = null;
    editingProductCode.value = '';
    slugTouched.value = false;
    productForm.name = '';
    productForm.slug = '';
    productForm.category = '';
    productForm.price = '';
    productForm.original_price = '';
    productForm.duration_label = '';
    productForm.duration_days = '';
    productForm.badge = 'TERBARU';
    productForm.thumbnail = '';
    productForm.preview = [''];
    productForm.tagline = '';
    productForm.description = '';
    productForm.devices = 'Web, Desktop, & Mobile';
    productForm.scope = 'Siap pakai & kustom';
    productForm.support = 'Panduan & konsultasi';
    productForm.app_file_path = '';
    productForm.app_file_name = '';
    productFormTab.value = 'info';
    productFormOpen.value = true;
    nextTick(() => {
        if (productEditorRef.value) {
            productEditorRef.value.innerHTML = '';
        }
    });
}

function openEditProductPage(p) {
    editingProductId.value = p.dbId;
    editingProductCode.value = p.code;
    slugTouched.value = true;
    productForm.name = p.name;
    productForm.slug = p.slug || toSlug(p.name);
    productForm.category = p.category || '';
    productForm.price = p.price;
    productForm.original_price = p.originalPrice || '';
    productForm.duration_label = p.durationLabel || '';
    productForm.duration_days = p.durationDays ? String(p.durationDays) : '';
    productForm.badge = p.badge || '';
    productForm.thumbnail = p.thumbnail || '';
    productForm.preview = Array.isArray(p.preview) && p.preview.length > 0 ? [...p.preview] : [p.thumbnail || ''];
    productForm.tagline = p.tagline;
    productForm.description = p.description || '';
    productForm.devices = p.devices || 'Web, Desktop, & Mobile';
    productForm.scope = p.scope || 'Siap pakai & kustom';
    productForm.support = p.support || 'Panduan & konsultasi';
    productForm.app_file_path = p.appFilePath || '';
    productForm.app_file_name = p.appFileName || '';
    productFormTab.value = 'info';
    productFormOpen.value = true;
    nextTick(() => {
        if (productEditorRef.value) {
            productEditorRef.value.innerHTML = productForm.description || '';
        }
    });
}

function addPreviewUrl() {
    productForm.preview.push('');
}

function removePreviewUrl(idx) {
    if (productForm.preview.length <= 1) {
        productForm.preview[0] = '';
        return;
    }
    productForm.preview.splice(idx, 1);
}

async function submitProductForm() {
    const isEdit = Boolean(editingProductId.value);
    const url = isEdit ? `/api/admin/products/${editingProductId.value}` : '/api/admin/products';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(productForm),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal menyimpan produk');
            return;
        }
        productFormOpen.value = false;
        showToast(data.message);
        await fetchDashboard();
        broadcastChange();
    } catch {
        showToast('Terjadi kesalahan jaringan');
    }
}

function deleteProduct(product) {
    requestDeleteConfirm({
        title: 'Hapus Produk',
        message: `Hapus produk "${product.name}" dari katalog?`,
        onConfirm: async () => {
            try {
                const res = await fetch(`/api/admin/products/${product.dbId}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) return;
                showToast(data.message);
                await fetchDashboard();
                broadcastChange();
            } catch {
                showToast('Gagal menghapus produk');
            }
        },
    });
}

function openCreateServiceModal() {
    editingServiceId.value = null;
    serviceForm.name = '';
    serviceForm.type = 'Gratis';
    serviceForm.url = '#';
    serviceForm.action_label = 'Coba Sekarang';
    serviceForm.tagline = '';
    showServiceModal.value = true;
}

function openEditServiceModal(s) {
    editingServiceId.value = s.id;
    serviceForm.name = s.name;
    serviceForm.type = s.type;
    serviceForm.url = s.url || '#';
    serviceForm.action_label = s.actionLabel || 'Coba Sekarang';
    serviceForm.tagline = s.tagline;
    showServiceModal.value = true;
}

async function submitServiceForm() {
    const isEdit = Boolean(editingServiceId.value);
    const url = isEdit ? `/api/admin/services/${editingServiceId.value}` : '/api/admin/services';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(serviceForm),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal menyimpan layanan');
            return;
        }
        showServiceModal.value = false;
        showToast(data.message);
        await fetchDashboard();
        broadcastChange();
    } catch {
        showToast('Terjadi kesalahan jaringan');
    }
}

async function toggleService(srv) {
    try {
        const res = await fetch(`/api/admin/services/${srv.id}/toggle`, {
            method: 'PATCH',
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok) return;
        srv.active = data.service.active;
        showToast(data.message);
        broadcastChange();
    } catch {
        showToast('Gagal mengubah status layanan');
    }
}

function deleteService(srv) {
    requestDeleteConfirm({
        title: 'Hapus Layanan',
        message: `Hapus layanan "${srv.name}"?`,
        onConfirm: async () => {
            try {
                const res = await fetch(`/api/admin/services/${srv.id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) return;
                showToast(data.message);
                await fetchDashboard();
                broadcastChange();
            } catch {
                showToast('Gagal menghapus layanan');
            }
        },
    });
}

function openCreateReviewModal() {
    editingReviewId.value = null;
    reviewForm.author_name = '';
    reviewForm.author_role = '';
    reviewForm.rating = 5;
    reviewForm.content = '';
    showReviewModal.value = true;
}

function openEditReviewModal(r) {
    editingReviewId.value = r.id;
    reviewForm.author_name = r.author_name;
    reviewForm.author_role = r.author_role;
    reviewForm.rating = r.rating;
    reviewForm.content = r.content;
    showReviewModal.value = true;
}

async function submitReviewForm() {
    const isEdit = Boolean(editingReviewId.value);
    const url = isEdit ? `/api/admin/reviews/${editingReviewId.value}` : '/api/admin/reviews';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(reviewForm),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal menyimpan ulasan');
            return;
        }
        showReviewModal.value = false;
        showToast(data.message);
        await fetchDashboard();
        broadcastChange();
    } catch {
        showToast('Terjadi kesalahan jaringan');
    }
}

async function toggleReview(r) {
    try {
        const res = await fetch(`/api/admin/reviews/${r.id}/toggle`, {
            method: 'PATCH',
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok) return;
        r.is_active = data.review.is_active;
        showToast(data.message);
        broadcastChange();
    } catch {
        showToast('Gagal mengubah status ulasan');
    }
}

function deleteReview(r) {
    requestDeleteConfirm({
        title: 'Hapus Ulasan',
        message: `Hapus ulasan dari "${r.author_name}"?`,
        onConfirm: async () => {
            try {
                const res = await fetch(`/api/admin/reviews/${r.id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) return;
                showToast(data.message);
                await fetchDashboard();
                broadcastChange();
            } catch {
                showToast('Gagal menghapus ulasan');
            }
        },
    });
}

function openCreateFaqModal() {
    editingFaqId.value = null;
    faqForm.question = '';
    faqForm.answer = '';
    showFaqModal.value = true;
}

function openEditFaqModal(f) {
    editingFaqId.value = f.id;
    faqForm.question = f.question;
    faqForm.answer = f.answer;
    showFaqModal.value = true;
}

async function submitFaqForm() {
    const isEdit = Boolean(editingFaqId.value);
    const url = isEdit ? `/api/admin/faqs/${editingFaqId.value}` : '/api/admin/faqs';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(faqForm),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal menyimpan FAQ');
            return;
        }
        showFaqModal.value = false;
        showToast(data.message);
        await fetchDashboard();
        broadcastChange();
    } catch {
        showToast('Terjadi kesalahan jaringan');
    }
}

async function toggleFaq(f) {
    try {
        const res = await fetch(`/api/admin/faqs/${f.id}/toggle`, {
            method: 'PATCH',
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok) return;
        f.is_active = data.faq.is_active;
        showToast(data.message);
        broadcastChange();
    } catch {
        showToast('Gagal mengubah status FAQ');
    }
}

function deleteFaq(f) {
    requestDeleteConfirm({
        title: 'Hapus FAQ',
        message: `Hapus pertanyaan "${f.question}"?`,
        onConfirm: async () => {
            try {
                const res = await fetch(`/api/admin/faqs/${f.id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) return;
                showToast(data.message);
                await fetchDashboard();
                broadcastChange();
            } catch {
                showToast('Gagal menghapus FAQ');
            }
        },
    });
}

function openCreateGuidePage() {
    editingGuideId.value = null;
    guideSlugTouched.value = false;
    guideForm.product_id = products.value[0]?.dbId || '';
    guideForm.title = '';
    guideForm.slug = '';
    guideForm.summary = '';
    guideForm.content = '';
    guideFormOpen.value = true;
    nextTick(() => {
        if (guideEditorRef.value) {
            guideEditorRef.value.innerHTML = '';
        }
    });
}

function openEditGuidePage(g) {
    editingGuideId.value = g.id;
    guideSlugTouched.value = true;
    guideForm.product_id = g.product_id;
    guideForm.title = g.title;
    guideForm.slug = g.slug;
    guideForm.summary = g.summary || '';
    const initialContent = g.content || '';
    const htmlContent = /<[a-z][\s\S]*>/i.test(initialContent)
        ? initialContent
        : initialContent.replace(/\n/g, '<br>');
    guideForm.content = htmlContent;
    guideFormOpen.value = true;
    nextTick(() => {
        if (guideEditorRef.value) {
            guideEditorRef.value.innerHTML = htmlContent;
        }
    });
}

async function submitGuideForm() {
    syncGuideEditorContent();
    const textOnly = (guideEditorRef.value?.innerText || '').trim();
    if (!textOnly) {
        showToast('Isi panduan tidak boleh kosong');
        return;
    }

    const isEdit = Boolean(editingGuideId.value);
    const url = isEdit ? `/api/admin/guides/${editingGuideId.value}` : '/api/admin/guides';
    const method = isEdit ? 'PUT' : 'POST';

    try {
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(guideForm),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal menyimpan panduan');
            return;
        }
        guideFormOpen.value = false;
        showToast(data.message);
        await fetchDashboard();
        broadcastChange();
    } catch {
        showToast('Terjadi kesalahan jaringan');
    }
}

async function toggleGuide(g) {
    try {
        const res = await fetch(`/api/admin/guides/${g.id}/toggle`, {
            method: 'PATCH',
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok) return;
        g.is_active = data.guide.is_active;
        showToast(data.message);
        broadcastChange();
    } catch {
        showToast('Gagal mengubah status panduan');
    }
}

function deleteGuide(g) {
    requestDeleteConfirm({
        title: 'Hapus Panduan',
        message: `Hapus panduan "${g.title}"?`,
        onConfirm: async () => {
            try {
                const res = await fetch(`/api/admin/guides/${g.id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) return;
                showToast(data.message);
                await fetchDashboard();
                broadcastChange();
            } catch {
                showToast('Gagal menghapus panduan');
            }
        },
    });
}

async function toggleMemberVerify(m) {
    try {
        const res = await fetch(`/api/admin/members/${m.id}/verify`, {
            method: 'PATCH',
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal mengubah status member');
            return;
        }
        if (data.member) {
            m.isVerified = data.member.isVerified;
        }
        showToast(data.message);
        broadcastChange();
    } catch {
        showToast('Gagal mengubah status member');
    }
}

function deleteMember(m) {
    requestDeleteConfirm({
        title: 'Hapus Member',
        message: `Hapus akun member "${m.name}" (${m.email})?`,
        onConfirm: async () => {
            try {
                const res = await fetch(`/api/admin/members/${m.id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) {
                    showToast(data.message || 'Gagal menghapus member');
                    return;
                }
                showToast(data.message);
                await fetchDashboard();
                broadcastChange();
            } catch {
                showToast('Gagal menghapus member');
            }
        },
    });
}

async function toggleOrderPayment(o) {
    try {
        const res = await fetch(`/api/admin/orders/${o.dbId}/payment`, {
            method: 'PATCH',
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal mengubah status pembayaran');
            return;
        }
        showToast(data.message);
        await fetchDashboard();
        broadcastChange();
    } catch {
        showToast('Gagal mengubah status pembayaran');
    }
}

function openCreateAccountModal() {
    editingAccountId.value = null;
    accountForm.bank_name = '';
    accountForm.account_number = '';
    accountForm.account_holder = '';
    showAccountModal.value = true;
}

function openEditAccountModal(acc) {
    editingAccountId.value = acc.id;
    accountForm.bank_name = acc.bank_name || '';
    accountForm.account_number = acc.account_number || '';
    accountForm.account_holder = acc.account_holder || '';
    showAccountModal.value = true;
}

async function submitAccountForm() {
    try {
        const url = editingAccountId.value
            ? `/api/admin/payment-accounts/${editingAccountId.value}`
            : '/api/admin/payment-accounts';
        const method = editingAccountId.value ? 'PUT' : 'POST';
        const res = await fetch(url, {
            method,
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(accountForm),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal menyimpan rekening');
            return;
        }
        paymentAccounts.value = data.paymentAccounts || paymentAccounts.value;
        showAccountModal.value = false;
        showToast(data.message);
        broadcastChange();
    } catch {
        showToast('Terjadi kesalahan jaringan');
    }
}

async function togglePaymentAccount(acc) {
    try {
        const res = await fetch(`/api/admin/payment-accounts/${acc.id}/toggle`, {
            method: 'PATCH',
            headers: { Accept: 'application/json' },
        });
        const data = await res.json();
        if (!res.ok) return;
        paymentAccounts.value = data.paymentAccounts || paymentAccounts.value;
        showToast(data.message);
        broadcastChange();
    } catch {
        showToast('Gagal mengubah status rekening');
    }
}

function deletePaymentAccount(acc) {
    requestDeleteConfirm({
        title: 'Hapus Rekening Pembayaran',
        message: `Hapus rekening ${acc.bank_name} (${acc.account_number})?`,
        onConfirm: async () => {
            try {
                const res = await fetch(`/api/admin/payment-accounts/${acc.id}`, {
                    method: 'DELETE',
                    headers: { Accept: 'application/json' },
                });
                const data = await res.json();
                if (!res.ok) return;
                paymentAccounts.value = data.paymentAccounts || paymentAccounts.value;
                showToast(data.message);
                broadcastChange();
            } catch {
                showToast('Gagal menghapus rekening');
            }
        },
    });
}

async function submitSettings() {
    try {
        const res = await fetch('/api/admin/settings', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(settings),
        });
        const data = await res.json();
        if (!res.ok) {
            showToast(data.message || 'Gagal menyimpan pengaturan');
            return;
        }
        showToast(data.message);
        broadcastChange();
    } catch {
        showToast('Terjadi kesalahan jaringan');
    }
}

async function submitPassword() {
    passwordError.value = '';
    if (!passwordForm.current_password || !passwordForm.password || !passwordForm.password_confirmation) {
        passwordError.value = 'Semua kolom password wajib diisi.';
        return;
    }
    if (passwordForm.password.length < 6) {
        passwordError.value = 'Password baru minimal 6 karakter.';
        return;
    }
    if (passwordForm.password !== passwordForm.password_confirmation) {
        passwordError.value = 'Konfirmasi password baru tidak cocok.';
        return;
    }

    passwordSaving.value = true;
    try {
        const res = await fetch('/api/admin/password', {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
            body: JSON.stringify(passwordForm),
        });
        const data = await res.json();
        if (!res.ok) {
            passwordError.value = data.message || 'Gagal memperbarui password';
            return;
        }
        settings.hasCustomPassword = Boolean(data.hasCustomPassword ?? true);
        passwordForm.current_password = '';
        passwordForm.password = '';
        passwordForm.password_confirmation = '';
        showToast(data.message || 'Password berhasil diperbarui');
    } catch {
        passwordError.value = 'Terjadi kesalahan jaringan';
    } finally {
        passwordSaving.value = false;
    }
}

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

async function handleAdminLogout() {
    accountMenuOpen.value = false;
    await triggerLogout(false);
}

const accountFooterRef = ref(null);

function onClickOutsideAccountMenu(e) {
    if (accountMenuOpen.value && accountFooterRef.value && !accountFooterRef.value.contains(e.target)) {
        accountMenuOpen.value = false;
    }
}

onMounted(async () => {
    const user = await fetchAuthUser();
    if (!user) {
        router.replace({ path: '/login', query: { redirect: '/admin' } });
        return;
    }
    if (!user.isAdmin) {
        router.replace('/dasbor');
        return;
    }

    await fetchDashboard();
    startIdleWatch();
    document.addEventListener('click', onClickOutsideAccountMenu);

    if (typeof BroadcastChannel !== 'undefined') {
        channel = new BroadcastChannel('projekrisk-realtime');
        channel.onmessage = () => {
            fetchDashboard();
        };
    }

    pollTimer = setInterval(checkSyncVersion, 2500);
});

onUnmounted(() => {
    document.removeEventListener('click', onClickOutsideAccountMenu);
    if (channel) channel.close();
    if (pollTimer) clearInterval(pollTimer);
});
</script>

<template>
    <div class="admin-body-bg min-h-screen flex transition-colors duration-200">

        <div
            v-if="sidebarOpen"
            @click="sidebarOpen = false"
            class="fixed inset-0 z-40 bg-black/55 backdrop-blur-xs lg:hidden transition-opacity"
        ></div>

        <aside
            :class="[
                'fixed lg:sticky top-0 left-0 z-50 h-screen bg-forest text-white border-r border-white/10 flex flex-col justify-between transition-all duration-300 ease-in-out lg:translate-x-0 shrink-0',
                sidebarCollapsed ? 'w-64 lg:w-20' : 'w-64',
                sidebarOpen ? 'translate-x-0' : '-translate-x-full'
            ]"
        >
            <div class="flex flex-col h-full">

                <div :class="['h-16 border-b border-white/10 flex items-center shrink-0 transition-all', sidebarCollapsed ? 'px-4 lg:justify-center' : 'px-5 justify-between']">
                    <a
                        href="#ringkasan"
                        @click.prevent="switchPage('ringkasan')"
                        :class="['font-serif text-2xl tracking-tight text-white truncate', sidebarCollapsed ? 'lg:hidden' : '']"
                    >
                        {{ settings.brandName }}<span class="text-amberAccent">.</span>
                    </a>
                    <button
                        type="button"
                        @click="toggleDesktopSidebar"
                        :title="sidebarCollapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar'"
                        :aria-label="sidebarCollapsed ? 'Perluas Sidebar' : 'Kecilkan Sidebar'"
                        class="hidden lg:flex w-8 h-8 rounded-full border border-white/15 items-center justify-center text-white/70 hover:text-amberAccent hover:border-amberAccent transition shrink-0"
                    >
                        <svg :class="['w-4 h-4 transition-transform duration-300', sidebarCollapsed ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <button
                        type="button"
                        @click="sidebarOpen = false"
                        aria-label="Tutup menu"
                        class="lg:hidden w-8 h-8 rounded-full border border-white/15 flex items-center justify-center text-white/70 hover:text-white transition"
                    >
                        &times;
                    </button>
                </div>

                <nav class="p-3.5 space-y-1 text-sm font-medium flex-1 overflow-y-auto overflow-x-hidden">
                    <p :class="['px-3 pt-2 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/40', sidebarCollapsed ? 'lg:hidden' : '']">Utama</p>

                    <button
                        type="button"
                        @click="switchPage('ringkasan')"
                        title="Ringkasan"
                        :class="['nav-item w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-transparent text-white/75 hover:bg-white/5 hover:text-white transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '', activePage === 'ringkasan' ? 'active' : '']"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10.5L12 3l9 7.5V20a1 1 0 01-1 1h-5.5v-6.5h-5V21H4a1 1 0 01-1-1v-9.5z" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Ringkasan</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('member')"
                        title="Member"
                        :class="['nav-item w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-transparent text-white/75 hover:bg-white/5 hover:text-white transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '', activePage === 'member' ? 'active' : '']"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Member</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('transaksi')"
                        title="Transaksi"
                        :class="['nav-item relative w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-transparent text-white/75 hover:bg-white/5 hover:text-white transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '', activePage === 'transaksi' ? 'active' : '']"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Transaksi</span>
                        <span v-if="pendingTransactionsCount > 0" :class="['px-2 py-0.5 rounded-full bg-amberAccent text-white text-[11px] font-bold', sidebarCollapsed ? 'ml-auto lg:ml-0 lg:absolute lg:top-1 lg:right-2 lg:px-1.5 lg:text-[9px]' : 'ml-auto']">
                            {{ pendingTransactionsCount }}
                        </span>
                    </button>

                    <p :class="['px-3 pt-4 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/40', sidebarCollapsed ? 'lg:hidden' : '']">Konten Website</p>

                    <button
                        type="button"
                        @click="switchPage('produk')"
                        title="Katalog Produk"
                        :class="['nav-item w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-transparent text-white/75 hover:bg-white/5 hover:text-white transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '', activePage === 'produk' ? 'active' : '']"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h4a2 2 0 012 2v4a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v4a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h4a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Katalog Produk</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('layanan')"
                        title="Layanan Online"
                        :class="['nav-item w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-transparent text-white/75 hover:bg-white/5 hover:text-white transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '', activePage === 'layanan' ? 'active' : '']"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Layanan Online</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('ulasan')"
                        title="Ulasan"
                        :class="['nav-item w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-transparent text-white/75 hover:bg-white/5 hover:text-white transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '', activePage === 'ulasan' ? 'active' : '']"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.286 3.96a1 1 0 00.95.69h4.162c.969 0 1.371 1.24.588 1.81l-3.367 2.447a1 1 0 00-.364 1.118l1.287 3.96c.3.921-.755 1.688-1.54 1.118l-3.367-2.447a1 1 0 00-1.175 0l-3.367 2.447c-.784.57-1.838-.197-1.539-1.118l1.287-3.96a1 1 0 00-.364-1.118L2.98 9.387c-.783-.57-.38-1.81.588-1.81h4.162a1 1 0 00.95-.69l1.286-3.96z" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Ulasan</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('faq')"
                        title="FAQ"
                        :class="['nav-item w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-transparent text-white/75 hover:bg-white/5 hover:text-white transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '', activePage === 'faq' ? 'active' : '']"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">FAQ</span>
                    </button>

                    <button
                        type="button"
                        @click="switchPage('panduan')"
                        title="Panduan"
                        :class="['nav-item w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-transparent text-white/75 hover:bg-white/5 hover:text-white transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '', activePage === 'panduan' ? 'active' : '']"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Panduan</span>
                    </button>

                    <p :class="['px-3 pt-4 pb-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/40', sidebarCollapsed ? 'lg:hidden' : '']">Sistem</p>

                    <button
                        type="button"
                        @click="switchPage('pengaturan')"
                        title="Pengaturan"
                        :class="['nav-item w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-transparent text-white/75 hover:bg-white/5 hover:text-white transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '', activePage === 'pengaturan' ? 'active' : '']"
                    >
                        <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Pengaturan</span>
                    </button>

                    <div class="pt-3">
                        <router-link
                            to="/"
                            target="_blank"
                            title="Lihat Website"
                            :class="['w-full flex items-center gap-3 px-3.5 py-2.5 rounded-lg border border-white/10 text-white/75 hover:bg-white/5 hover:text-amberAccent transition', sidebarCollapsed ? 'lg:justify-center lg:px-0' : '']"
                        >
                            <svg class="w-[18px] h-[18px] shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M14 3h7v7m0-7L10 14M5 7v12a2 2 0 002 2h12" />
                            </svg>
                            <span :class="sidebarCollapsed ? 'lg:hidden' : ''">Lihat Website</span>
                        </router-link>
                    </div>
                </nav>

                <div ref="accountFooterRef" class="p-3 border-t border-white/10 shrink-0 relative">

                    <div
                        v-if="accountMenuOpen"
                        class="absolute bottom-full left-3 mb-2 z-50 w-56 rounded-xl bg-pine border border-white/15 p-1.5 shadow-2xl space-y-1"
                    >
                        <button
                            type="button"
                            @click="openPasswordPage"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs sm:text-sm font-medium transition text-left"
                            :class="activePage === 'password' ? 'bg-amberAccent text-white' : 'text-white/90 hover:bg-white/10 hover:text-amberAccent'"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <span>Ganti Password</span>
                        </button>
                        <button
                            type="button"
                            @click="handleAdminLogout"
                            class="w-full flex items-center gap-2.5 px-3 py-2 rounded-lg text-xs sm:text-sm font-medium text-red-300 hover:bg-red-500/20 hover:text-red-200 transition text-left"
                        >
                            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Logout</span>
                        </button>
                    </div>

                    <button
                        type="button"
                        @click="accountMenuOpen = !accountMenuOpen"
                        title="Menu Akun Admin"
                        :class="[
                            'w-full flex items-center gap-3 p-1.5 rounded-lg hover:bg-white/10 transition text-left',
                            sidebarCollapsed ? 'lg:justify-center' : ''
                        ]"
                    >
                        <div class="w-9 h-9 rounded-full bg-amberAccent text-white font-serif flex items-center justify-center text-sm shrink-0">
                            PR
                        </div>
                        <div :class="['min-w-0 flex-1', sidebarCollapsed ? 'lg:hidden' : '']">
                            <p class="text-sm font-medium text-white truncate">Admin {{ settings.brandName }}</p>
                            <p class="text-xs text-white/55 truncate">{{ settings.officialEmail }}</p>
                        </div>
                        <svg
                            :class="['w-4 h-4 text-white/60 shrink-0 transition-transform duration-200', sidebarCollapsed ? 'lg:hidden' : '', accountMenuOpen ? 'rotate-180 text-amberAccent' : '']"
                            fill="none"
                            stroke="currentColor"
                            stroke-width="2"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 15l7-7 7 7" />
                        </svg>
                    </button>
                </div>
            </div>
        </aside>

        <div class="flex-1 min-w-0 flex flex-col">

            <header class="sticky top-0 z-30 h-16 bg-white dark:bg-forest border-b border-line dark:border-white/10 px-4 sm:px-8 flex items-center justify-between gap-4 transition-colors">
                <div class="flex items-center gap-3 min-w-0">
                    <h1 class="font-serif text-xl sm:text-2xl text-pine dark:text-white truncate">{{ currentTitle }}</h1>
                </div>

                <div class="flex items-center gap-2.5 shrink-0 ml-auto">

                    <div class="hidden md:flex w-64 lg:w-72 relative">
                        <input
                            v-model="globalSearch"
                            @input="onGlobalSearchInput"
                            type="search"
                            placeholder="Cari pesanan atau produk..."
                            class="w-full h-10 pl-4 pr-10 rounded-full bg-soft dark:bg-white/10 border border-line dark:border-white/15 text-sm text-pine dark:text-white placeholder:text-muted dark:placeholder:text-white/50 focus:outline-none focus:border-amberAccent transition"
                        />
                        <svg class="w-4 h-4 text-muted dark:text-white/50 absolute right-3.5 top-1/2 -translate-y-1/2 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M10.5 18a7.5 7.5 0 1 1 0-15 7.5 7.5 0 0 1 0 15z" />
                        </svg>
                    </div>

                    <button
                        type="button"
                        @click="toggleTheme"
                        aria-label="Ubah tema"
                        class="w-10 h-10 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition shrink-0"
                    >
                        <svg v-if="!isDark" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M21 12.79A9 9 0 1 1 11.21 3a7 7 0 0 0 9.79 9.79z" />
                        </svg>
                        <svg v-else class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <circle cx="12" cy="12" r="4" />
                            <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32l1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32l1.41-1.41" />
                        </svg>
                    </button>

                    <button
                        type="button"
                        @click="sidebarOpen = true"
                        aria-label="Buka menu"
                        class="lg:hidden w-10 h-10 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition shrink-0"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                </div>
            </header>

            <main class="flex-1 w-full px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

                <section v-if="activePage === 'ringkasan'" class="space-y-6">

                    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-5">
                        <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg p-4 sm:p-5">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-xs sm:text-sm text-muted dark:text-white/65 font-medium">Total Pesanan</span>
                                <span class="px-2 py-0.5 rounded-full bg-preorderGreen/15 text-preorderGreen text-[11px] font-semibold">+14%</span>
                            </div>
                            <p class="font-serif text-3xl sm:text-4xl text-pine dark:text-white leading-none">{{ orders.length }}</p>
                            <p class="text-xs text-muted dark:text-white/55 mt-2">Bulan {{ stats.currentMonthLabel }}</p>
                        </div>

                        <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg p-4 sm:p-5">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-xs sm:text-sm text-muted dark:text-white/65 font-medium">Estimasi Omzet</span>
                                <span class="px-2 py-0.5 rounded-full bg-amberAccent/15 text-amberAccent text-[11px] font-semibold">Aktif</span>
                            </div>
                            <p class="font-serif text-3xl sm:text-4xl text-pine dark:text-white leading-none">{{ stats.revenueFormatted }}</p>
                            <p class="text-xs text-muted dark:text-white/55 mt-2">Dari pesanan tercatat</p>
                        </div>

                        <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg p-4 sm:p-5">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-xs sm:text-sm text-muted dark:text-white/65 font-medium">Katalog Produk</span>
                                <span class="px-2 py-0.5 rounded-full bg-soft dark:bg-white/10 text-pine dark:text-white/80 text-[11px] font-semibold">Publik</span>
                            </div>
                            <p class="font-serif text-3xl sm:text-4xl text-pine dark:text-white leading-none">{{ products.length }}</p>
                            <p class="text-xs text-muted dark:text-white/55 mt-2">Tampil di halaman utama</p>
                        </div>

                        <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg p-4 sm:p-5">
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <span class="text-xs sm:text-sm text-muted dark:text-white/65 font-medium">Layanan Online</span>
                                <span class="px-2 py-0.5 rounded-full bg-preorderGreen/15 text-preorderGreen text-[11px] font-semibold">Online</span>
                            </div>
                            <p class="font-serif text-3xl sm:text-4xl text-pine dark:text-white leading-none">{{ onlineServices.length }}</p>
                            <p class="text-xs text-muted dark:text-white/55 mt-2">{{ freeServicesCount }} gratis &middot; {{ paidServicesCount }} berlangganan</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
                        <div class="lg:col-span-7 bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg p-5 sm:p-6 flex flex-col justify-between">
                            <div class="flex items-center justify-between gap-2 mb-6">
                                <div>
                                    <h2 class="font-serif text-xl text-pine dark:text-white">Tren Pesanan 6 Bulan</h2>
                                    <p class="text-xs text-muted dark:text-white/60 mt-0.5">Jumlah permintaan aplikasi siap pakai &amp; kustom</p>
                                </div>
                                <span class="px-2.5 py-1 rounded-full bg-soft dark:bg-white/10 text-xs font-medium text-muted dark:text-white/75">Jul – Des</span>
                            </div>

                            <div class="grid grid-cols-6 gap-2.5 sm:gap-4 items-end h-44 pt-4 border-b border-line dark:border-white/10 pb-3">
                                <div class="flex flex-col items-center gap-2 h-full justify-end">
                                    <span class="text-[11px] font-semibold text-muted dark:text-white/60">8</span>
                                    <div class="w-full max-w-[38px] bg-soft dark:bg-white/10 hover:bg-amberAccent/80 rounded-t-md transition-all" style="height: 45%"></div>
                                    <span class="text-xs text-muted dark:text-white/60">Jul</span>
                                </div>
                                <div class="flex flex-col items-center gap-2 h-full justify-end">
                                    <span class="text-[11px] font-semibold text-muted dark:text-white/60">11</span>
                                    <div class="w-full max-w-[38px] bg-soft dark:bg-white/10 hover:bg-amberAccent/80 rounded-t-md transition-all" style="height: 60%"></div>
                                    <span class="text-xs text-muted dark:text-white/60">Agu</span>
                                </div>
                                <div class="flex flex-col items-center gap-2 h-full justify-end">
                                    <span class="text-[11px] font-semibold text-muted dark:text-white/60">9</span>
                                    <div class="w-full max-w-[38px] bg-soft dark:bg-white/10 hover:bg-amberAccent/80 rounded-t-md transition-all" style="height: 50%"></div>
                                    <span class="text-xs text-muted dark:text-white/60">Sep</span>
                                </div>
                                <div class="flex flex-col items-center gap-2 h-full justify-end">
                                    <span class="text-[11px] font-semibold text-muted dark:text-white/60">14</span>
                                    <div class="w-full max-w-[38px] bg-soft dark:bg-white/10 hover:bg-amberAccent/80 rounded-t-md transition-all" style="height: 75%"></div>
                                    <span class="text-xs text-muted dark:text-white/60">Okt</span>
                                </div>
                                <div class="flex flex-col items-center gap-2 h-full justify-end">
                                    <span class="text-[11px] font-semibold text-muted dark:text-white/60">16</span>
                                    <div class="w-full max-w-[38px] bg-soft dark:bg-white/10 hover:bg-amberAccent/80 rounded-t-md transition-all" style="height: 85%"></div>
                                    <span class="text-xs text-muted dark:text-white/60">Nov</span>
                                </div>
                                <div class="flex flex-col items-center gap-2 h-full justify-end">
                                    <span class="text-[11px] font-bold text-amberAccent">19</span>
                                    <div class="w-full max-w-[38px] bg-amberAccent rounded-t-md transition-all" style="height: 100%"></div>
                                    <span class="text-xs font-semibold text-pine dark:text-white">Des</span>
                                </div>
                            </div>
                        </div>

                        <div class="lg:col-span-5 bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg p-5 sm:p-6 flex flex-col justify-between gap-4">
                            <div>
                                <div class="flex items-center justify-between mb-4">
                                    <h2 class="font-serif text-xl text-pine dark:text-white">Status Layanan</h2>
                                    <button type="button" @click="switchPage('layanan')" class="text-xs font-semibold text-amberAccent hover:underline">Kelola &rarr;</button>
                                </div>
                                <div class="divide-y divide-line dark:divide-white/10">
                                    <div v-for="s in onlineServices" :key="s.id" class="py-3 flex items-center justify-between gap-3">
                                        <div class="min-w-0">
                                            <p class="font-serif text-base text-pine dark:text-white leading-tight">{{ s.name }}</p>
                                            <p class="text-xs text-muted dark:text-white/60">{{ s.type }}</p>
                                        </div>
                                        <span
                                            :class="[
                                                'px-2.5 py-0.5 rounded-full text-[11px] font-semibold',
                                                s.active ? 'bg-preorderGreen/20 text-preorderGreen' : 'bg-amberAccent/15 text-amberAccent'
                                            ]"
                                        >
                                            {{ s.active ? 'Aktif' : 'Pemeliharaan' }}
                                        </span>
                                    </div>
                                </div>
                            </div>
                            <button
                                type="button"
                                @click="switchPage('produk')"
                                class="w-full py-2.5 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                            >
                                Lihat Semua Katalog Produk
                            </button>
                        </div>
                    </div>

                    <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="px-5 py-4 border-b border-line dark:border-white/10 flex items-center justify-between gap-3">
                            <h2 class="font-serif text-xl text-pine dark:text-white">Pesanan Terbaru</h2>
                            <button type="button" @click="switchPage('transaksi')" class="text-sm font-semibold text-amberAccent hover:underline">Semua Transaksi &rarr;</button>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="w-full text-sm text-left">
                                <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                    <tr>
                                        <th class="px-5 py-3 font-medium">Klien</th>
                                        <th class="px-5 py-3 font-medium">Produk / Layanan</th>
                                        <th class="px-5 py-3 font-medium">Nominal</th>
                                        <th class="px-5 py-3 font-medium">Status</th>
                                        <th class="px-5 py-3 font-medium text-right">Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line dark:divide-white/10">
                                    <tr v-for="o in orders.slice(0, 4)" :key="o.id" class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                        <td class="px-5 py-3.5 font-medium text-pine dark:text-white">{{ o.client }}</td>
                                        <td class="px-5 py-3.5 text-muted dark:text-white/70">{{ o.product }}</td>
                                        <td class="px-5 py-3.5 font-medium text-pine dark:text-white">{{ o.price }}</td>
                                        <td class="px-5 py-3.5">
                                            <span :class="['px-2.5 py-0.5 rounded-full text-xs font-semibold', getStatusClass(o.status)]">{{ o.status }}</span>
                                        </td>
                                        <td class="px-5 py-3.5 text-right text-muted dark:text-white/60">{{ o.date }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </section>

                <section v-if="activePage === 'pesanan'" class="space-y-5">
                    <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="p-5 sm:px-6 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-serif text-xl text-pine dark:text-white">Daftar Pesanan</h2>
                                <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Kelola pesanan aplikasi siap pakai maupun kustom ({{ orders.length }} tercatat).</p>
                            </div>
                            <button
                                type="button"
                                @click="openCreateOrderModal"
                                class="self-start sm:self-auto px-4 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition shrink-0"
                            >
                                + Pesanan
                            </button>
                        </div>

                        <div class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="status in ['all', 'Baru', 'Proses', 'Selesai']"
                                    :key="status"
                                    type="button"
                                    @click="activeOrderFilter = status"
                                    :class="[
                                        'px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition',
                                        activeOrderFilter === status
                                            ? 'bg-forest dark:bg-amberAccent text-white'
                                            : 'bg-white dark:bg-forest border border-line dark:border-white/15 text-muted dark:text-white/75 hover:border-amberAccent'
                                    ]"
                                >
                                    {{ status === 'all' ? 'Semua' : status }}
                                </button>
                            </div>
                            <input
                                v-model="ordersSearch"
                                type="search"
                                placeholder="Cari kode, klien, produk..."
                                class="h-10 px-3.5 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent sm:w-64"
                            />
                        </div>

                        <table class="w-full text-sm text-left">
                            <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                <tr>
                                    <th class="px-4 sm:px-5 py-3.5 font-medium">Kode &amp; Klien</th>
                                    <th class="hidden md:table-cell px-5 py-3.5 font-medium">Produk</th>
                                    <th class="hidden md:table-cell px-5 py-3.5 font-medium">Nominal</th>
                                    <th class="px-4 sm:px-5 py-3.5 font-medium">Status</th>
                                    <th class="hidden lg:table-cell px-5 py-3.5 font-medium">Tanggal</th>
                                    <th class="hidden md:table-cell px-5 py-3.5 font-medium text-right">Aksi</th>
                                    <th class="md:hidden px-3 py-3.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line dark:divide-white/10">
                                <tr v-if="filteredOrders.length === 0">
                                    <td colspan="7" class="px-5 py-10 text-center text-muted dark:text-white/60">Tidak ada pesanan yang cocok.</td>
                                </tr>
                                <template v-for="o in paginatedOrders" :key="o.id">
                                    <tr class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                        <td class="px-4 sm:px-5 py-3.5">
                                            <span class="block text-xs font-medium text-muted dark:text-white/55">{{ o.id }}</span>
                                            <span class="font-medium text-pine dark:text-white">{{ o.client }}</span>
                                        </td>
                                        <td class="hidden md:table-cell px-5 py-3.5 text-muted dark:text-white/75">{{ o.product }}</td>
                                        <td class="hidden md:table-cell px-5 py-3.5 font-medium text-pine dark:text-white">{{ o.price }}</td>
                                        <td class="px-4 sm:px-5 py-3.5">
                                            <span :class="['px-2.5 py-0.5 rounded-full text-xs font-semibold', getStatusClass(o.status)]">{{ o.status }}</span>
                                        </td>
                                        <td class="hidden lg:table-cell px-5 py-3.5 text-muted dark:text-white/60">{{ o.date }}</td>
                                        <td class="hidden md:table-cell px-5 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="cycleOrderStatus(o)"
                                                    title="Ubah Status"
                                                    aria-label="Ubah Status"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent hover:border-amberAccent hover:bg-amberAccent/10 transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                                    </svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openEditOrderModal(o)"
                                                    title="Edit Pesanan"
                                                    aria-label="Edit Pesanan"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/80 hover:border-amberAccent hover:text-amberAccent transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="deleteOrder(o)"
                                                    title="Hapus Pesanan"
                                                    aria-label="Hapus Pesanan"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="md:hidden px-3 py-3.5 text-right">
                                            <button
                                                type="button"
                                                @click="toggleRow(`order-${o.id}`)"
                                                aria-label="Detail pesanan"
                                                class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70"
                                            >
                                                <svg :class="['w-4 h-4 transition-transform', isRowExpanded(`order-${o.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr class="md:hidden bg-soft/40 dark:bg-white/5 border-0">
                                        <td colspan="4" class="p-0 border-0">
                                            <div class="table-collapse-body" :data-open="isRowExpanded(`order-${o.id}`) ? 'true' : 'false'">
                                                <div class="table-collapse-inner">
                                                    <div class="px-4 py-3.5 space-y-2.5 text-xs">
                                                        <div class="grid grid-cols-2 gap-2">
                                                            <div>
                                                                <span class="text-muted dark:text-white/55 block">Produk</span>
                                                                <span class="font-medium text-pine dark:text-white">{{ o.product }}</span>
                                                            </div>
                                                            <div>
                                                                <span class="text-muted dark:text-white/55 block">Nominal</span>
                                                                <span class="font-medium text-pine dark:text-white">{{ o.price }}</span>
                                                            </div>
                                                            <div>
                                                                <span class="text-muted dark:text-white/55 block">Tanggal</span>
                                                                <span class="text-pine dark:text-white/80">{{ o.date }}</span>
                                                            </div>
                                                        </div>
                                                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-line dark:border-white/10">
                                                            <button type="button" @click="cycleOrderStatus(o)" title="Ubah Status" aria-label="Ubah Status" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" /></svg>
                                                            </button>
                                                            <button type="button" @click="openEditOrderModal(o)" title="Edit Pesanan" aria-label="Edit Pesanan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/85">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                            </button>
                                                            <button type="button" @click="deleteOrder(o)" title="Hapus Pesanan" aria-label="Hapus Pesanan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-rose-500">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <AdminPagination
                            v-model:page="tablePages.pesanan"
                            :total="filteredOrders.length"
                            :per-page="ADMIN_PAGE_SIZE"
                        />
                    </div>
                </section>

                <!-- 2B. HALAMAN MEMBER -->
                <section v-if="activePage === 'member'" class="space-y-5">
                    <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="p-5 sm:px-6 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-serif text-xl text-pine dark:text-white">Daftar Member</h2>
                                <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Kelola akun pengguna terdaftar dan status aktivasi email ({{ members.length }} member).</p>
                            </div>
                        </div>

                        <div class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <span class="text-xs text-muted dark:text-white/60">
                                {{ filteredMembers.length }} member ditemukan
                            </span>
                            <input
                                v-model="membersSearch"
                                type="search"
                                placeholder="Cari nama atau email member..."
                                class="h-10 px-3.5 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent sm:w-64"
                            />
                        </div>

                        <table class="w-full text-sm text-left">
                            <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                <tr>
                                    <th class="px-4 sm:px-6 py-3.5 font-medium">Member</th>
                                    <th class="px-4 sm:px-5 py-3.5 font-medium">Status Akun</th>
                                    <th class="hidden md:table-cell px-5 py-3.5 font-medium">Pesanan</th>
                                    <th class="hidden lg:table-cell px-5 py-3.5 font-medium">Terdaftar</th>
                                    <th class="hidden md:table-cell px-6 py-3.5 font-medium text-right">Aksi</th>
                                    <th class="md:hidden px-3 py-3.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line dark:divide-white/10">
                                <tr v-if="filteredMembers.length === 0">
                                    <td colspan="6" class="px-6 py-10 text-center text-muted dark:text-white/60">
                                        {{ membersSearch.trim() ? 'Tidak ada member yang cocok.' : 'Belum ada member terdaftar.' }}
                                    </td>
                                </tr>
                                <template v-for="m in paginatedMembers" :key="m.id">
                                    <tr class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                        <td class="px-4 sm:px-6 py-3.5">
                                            <span class="font-semibold text-pine dark:text-white block">{{ m.name }}</span>
                                            <span class="text-xs text-muted dark:text-white/60 block">{{ m.email }}</span>
                                        </td>
                                        <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                                            <span :class="['px-2.5 py-0.5 rounded-full text-[11px] font-semibold', m.isVerified ? 'bg-preorderGreen/20 text-preorderGreen' : 'bg-amberAccent/15 text-amberAccent']">
                                                {{ m.isVerified ? 'Aktif' : 'Belum Aktivasi' }}
                                            </span>
                                        </td>
                                        <td class="hidden md:table-cell px-5 py-3.5 text-muted dark:text-white/75 whitespace-nowrap">
                                            {{ m.ordersCount }} pesanan
                                        </td>
                                        <td class="hidden lg:table-cell px-5 py-3.5 text-muted dark:text-white/60 whitespace-nowrap">
                                            {{ m.joinedAt }}
                                        </td>
                                        <td class="hidden md:table-cell px-6 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="toggleMemberVerify(m)"
                                                    :title="m.isVerified ? 'Batalkan Aktivasi' : 'Aktifkan Akun'"
                                                    :aria-label="m.isVerified ? 'Batalkan Aktivasi' : 'Aktifkan Akun'"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent hover:border-amberAccent hover:bg-amberAccent/10 transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                    </svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="deleteMember(m)"
                                                    title="Hapus Member"
                                                    aria-label="Hapus Member"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70 hover:border-red-500 hover:text-red-500 transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="md:hidden px-3 py-3.5 text-right">
                                            <button
                                                type="button"
                                                @click="toggleRow(`member-${m.id}`)"
                                                aria-label="Detail member"
                                                class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70"
                                            >
                                                <svg :class="['w-4 h-4 transition-transform duration-300', isRowExpanded(`member-${m.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr class="md:hidden bg-soft/40 dark:bg-white/5">
                                        <td colspan="6" class="p-0 border-0">
                                            <div :class="['collapse-panel', isRowExpanded(`member-${m.id}`) ? 'open' : '']">
                                                <div class="collapse-panel-inner">
                                                    <div class="px-4 py-3 text-xs space-y-2 border-t border-line/60 dark:border-white/10">
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Pesanan</span>
                                                            <span class="text-pine dark:text-white font-medium">{{ m.ordersCount }} pesanan</span>
                                                        </div>
                                                        <div class="flex justify-between gap-4">
                                                            <span class="text-muted dark:text-white/55">Terdaftar</span>
                                                            <span class="text-pine dark:text-white/85">{{ m.joinedAt }}</span>
                                                        </div>
                                                        <div class="pt-1 flex items-center justify-end gap-2">
                                                            <button
                                                                type="button"
                                                                @click="toggleMemberVerify(m)"
                                                                :title="m.isVerified ? 'Batalkan Aktivasi' : 'Aktifkan Akun'"
                                                                class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent"
                                                            >
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                                </svg>
                                                            </button>
                                                            <button
                                                                type="button"
                                                                @click="deleteMember(m)"
                                                                title="Hapus Member"
                                                                class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-red-500"
                                                            >
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                                </svg>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <AdminPagination
                            v-model:page="tablePages.member"
                            :total="filteredMembers.length"
                            :per-page="ADMIN_PAGE_SIZE"
                        />
                    </div>
                </section>

                <!-- 2C. HALAMAN TRANSAKSI & PEMBAYARAN -->
                <section v-if="activePage === 'transaksi'" class="space-y-5">
                    <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <!-- Tab Switcher: Transaksi | Pembayaran -->
                        <div class="px-4 sm:px-6 border-b border-line dark:border-white/10 bg-soft/40 dark:bg-white/5 flex items-center gap-6">
                            <button
                                type="button"
                                @click="transaksiTab = 'transaksi'"
                                :class="[
                                    'py-3.5 text-sm font-semibold border-b-2 transition',
                                    transaksiTab === 'transaksi'
                                        ? 'border-amberAccent text-pine dark:text-white'
                                        : 'border-transparent text-muted dark:text-white/60 hover:text-pine dark:hover:text-white'
                                ]"
                            >
                                Transaksi ({{ orders.length }})
                            </button>
                            <button
                                type="button"
                                @click="transaksiTab = 'pembayaran'"
                                :class="[
                                    'py-3.5 text-sm font-semibold border-b-2 transition',
                                    transaksiTab === 'pembayaran'
                                        ? 'border-amberAccent text-pine dark:text-white'
                                        : 'border-transparent text-muted dark:text-white/60 hover:text-pine dark:hover:text-white'
                                ]"
                            >
                                Pembayaran ({{ paymentAccounts.length }} Rekening)
                            </button>
                        </div>

                        <!-- TAB 1: DAFTAR TRANSAKSI -->
                        <template v-if="transaksiTab === 'transaksi'">
                            <div class="p-5 sm:px-6 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h2 class="font-serif text-xl text-pine dark:text-white">Riwayat Transaksi</h2>
                                    <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Pantau dan konfirmasi status pembayaran pesanan pelanggan ({{ orders.filter(o => o.paymentStatus === 'Lunas').length }} lunas).</p>
                                </div>
                            </div>

                            <div class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div class="flex flex-wrap gap-2">
                                    <button
                                        v-for="st in ['all', 'Menunggu Pembayaran', 'Menunggu Verifikasi', 'Lunas']"
                                        :key="st"
                                        type="button"
                                        @click="transactionsFilter = st"
                                        :class="[
                                            'px-3.5 py-1.5 rounded-lg text-xs sm:text-sm font-medium transition',
                                            transactionsFilter === st
                                                ? 'bg-forest dark:bg-amberAccent text-white'
                                                : 'bg-white dark:bg-forest border border-line dark:border-white/15 text-muted dark:text-white/75 hover:border-amberAccent'
                                        ]"
                                    >
                                        {{ st === 'all' ? 'Semua' : st }}
                                    </button>
                                </div>
                                <input
                                    v-model="transactionsSearch"
                                    type="search"
                                    placeholder="Cari kode, referensi, klien..."
                                    class="h-10 px-3.5 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent sm:w-64"
                                />
                            </div>

                            <table class="w-full text-sm text-left">
                                <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                    <tr>
                                        <th class="px-4 sm:px-6 py-3.5 font-medium">Transaksi &amp; Klien</th>
                                        <th class="hidden md:table-cell px-5 py-3.5 font-medium">Metode</th>
                                        <th class="hidden sm:table-cell px-5 py-3.5 font-medium">Nominal</th>
                                        <th class="px-4 sm:px-5 py-3.5 font-medium">Status Bayar</th>
                                        <th class="hidden lg:table-cell px-5 py-3.5 font-medium">Waktu</th>
                                        <th class="hidden md:table-cell px-6 py-3.5 font-medium text-right">Aksi</th>
                                        <th class="md:hidden px-3 py-3.5 w-10"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line dark:divide-white/10">
                                    <tr v-if="filteredTransactions.length === 0">
                                        <td colspan="7" class="px-6 py-10 text-center text-muted dark:text-white/60">Tidak ada transaksi yang cocok.</td>
                                    </tr>
                                    <template v-for="t in paginatedTransactions" :key="t.id">
                                        <tr class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                            <td class="px-4 sm:px-6 py-3.5">
                                                <span class="block text-[11px] font-medium text-muted dark:text-white/55">{{ t.paymentReference || t.id }}</span>
                                                <span class="font-semibold text-pine dark:text-white block">{{ t.client }}</span>
                                                <span class="text-xs text-muted dark:text-white/60 block">{{ t.product }}</span>
                                                <span v-if="t.activeUntil" class="inline-block mt-1 text-[11px] font-medium text-preorderGreen">
                                                    Aktif s/d {{ t.activeUntil }}
                                                </span>
                                                <span v-else-if="t.durationLabel" class="inline-block mt-1 text-[11px] text-muted dark:text-white/55">
                                                    Durasi: {{ t.durationLabel }}
                                                </span>
                                            </td>
                                            <td class="hidden md:table-cell px-5 py-3.5 text-muted dark:text-white/75">{{ t.paymentMethod || '—' }}</td>
                                            <td class="hidden sm:table-cell px-5 py-3.5 font-semibold text-pine dark:text-white whitespace-nowrap">{{ t.totalAmountFormatted || t.price }}</td>
                                            <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                                                <span :class="['px-2.5 py-0.5 rounded-full text-[11px] font-semibold', t.paymentStatus === 'Lunas' ? 'bg-preorderGreen/20 text-preorderGreen' : 'bg-amberAccent/15 text-amberAccent']">
                                                    {{ t.paymentStatus || 'Menunggu Pembayaran' }}
                                                </span>
                                            </td>
                                            <td class="hidden lg:table-cell px-5 py-3.5 text-muted dark:text-white/60 whitespace-nowrap">{{ t.paidAt || t.date }}</td>
                                            <td class="hidden md:table-cell px-6 py-3.5 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center justify-end gap-1.5">
                                                    <button
                                                        v-if="t.paymentProofUrl"
                                                        type="button"
                                                        @click="openProofModal(t)"
                                                        title="Lihat Bukti Pembayaran"
                                                        aria-label="Lihat Bukti Pembayaran"
                                                        class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/80 hover:border-amberAccent hover:text-amberAccent transition"
                                                    >
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                        </svg>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="toggleOrderPayment(t)"
                                                        :title="t.paymentStatus === 'Lunas' ? 'Batalkan Lunas' : 'Validasi & Tandai Lunas'"
                                                        :aria-label="t.paymentStatus === 'Lunas' ? 'Batalkan Lunas' : 'Validasi & Tandai Lunas'"
                                                        class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent hover:border-amberAccent hover:bg-amberAccent/10 transition"
                                                    >
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                            <td class="md:hidden px-3 py-3.5 text-right">
                                                <button
                                                    type="button"
                                                    @click="toggleRow(`trx-${t.id}`)"
                                                    aria-label="Detail transaksi"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70"
                                                >
                                                    <svg :class="['w-4 h-4 transition-transform duration-300', isRowExpanded(`trx-${t.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                    </svg>
                                                </button>
                                            </td>
                                        </tr>
                                        <tr class="md:hidden bg-soft/40 dark:bg-white/5">
                                            <td colspan="7" class="p-0 border-0">
                                                <div :class="['collapse-panel', isRowExpanded(`trx-${t.id}`) ? 'open' : '']">
                                                    <div class="collapse-panel-inner">
                                                        <div class="px-4 py-3 text-xs space-y-2 border-t border-line/60 dark:border-white/10">
                                                            <div class="flex justify-between gap-4">
                                                                <span class="text-muted dark:text-white/55">Nominal</span>
                                                                <span class="text-pine dark:text-white font-semibold">{{ t.totalAmountFormatted || t.price }}</span>
                                                            </div>
                                                            <div class="flex justify-between gap-4">
                                                                <span class="text-muted dark:text-white/55">Metode</span>
                                                                <span class="text-pine dark:text-white/85">{{ t.paymentMethod || '—' }}</span>
                                                            </div>
                                                            <div class="flex justify-between gap-4">
                                                                <span class="text-muted dark:text-white/55">Waktu</span>
                                                                <span class="text-pine dark:text-white/85">{{ t.paidAt || t.date }}</span>
                                                            </div>
                                                            <div v-if="t.activeUntil || t.durationLabel" class="flex justify-between gap-4">
                                                                <span class="text-muted dark:text-white/55">Masa Aktif</span>
                                                                <span class="text-pine dark:text-white/85 font-medium">
                                                                    {{ t.activeUntil ? `s/d ${t.activeUntil}` : t.durationLabel }}
                                                                </span>
                                                            </div>
                                                            <div class="pt-1 flex justify-end gap-2">
                                                                <button
                                                                    v-if="t.paymentProofUrl"
                                                                    type="button"
                                                                    @click="openProofModal(t)"
                                                                    class="px-3 py-1.5 rounded-lg border border-line dark:border-white/15 text-xs font-semibold text-pine dark:text-white"
                                                                >
                                                                    Lihat Bukti
                                                                </button>
                                                                <button
                                                                    type="button"
                                                                    @click="toggleOrderPayment(t)"
                                                                    class="px-3 py-1.5 rounded-lg bg-amberAccent text-white text-xs font-semibold"
                                                                >
                                                                    {{ t.paymentStatus === 'Lunas' ? 'Batalkan Lunas' : 'Validasi Lunas' }}
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <AdminPagination
                                v-model:page="tablePages.transaksi"
                                :total="filteredTransactions.length"
                                :per-page="ADMIN_PAGE_SIZE"
                            />
                        </template>

                        <!-- TAB 2: DAFTAR NOMOR REKENING PEMBAYARAN -->
                        <template v-else>
                            <div class="p-5 sm:px-6 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <h2 class="font-serif text-xl text-pine dark:text-white">Daftar Rekening Pembayaran</h2>
                                    <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Kelola daftar nomor rekening bank atau kanal pembayaran yang ditampilkan ke pelanggan ({{ paymentAccounts.filter(a => a.is_active).length }} aktif).</p>
                                </div>
                                <button
                                    type="button"
                                    @click="openCreateAccountModal"
                                    class="self-start sm:self-auto px-4 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition shrink-0"
                                >
                                    + Tambah Rekening
                                </button>
                            </div>

                            <div class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <span class="text-xs text-muted dark:text-white/60">
                                    {{ filteredPaymentAccounts.length }} rekening ditemukan
                                </span>
                                <input
                                    v-model="paymentAccountsSearch"
                                    type="search"
                                    placeholder="Cari bank, nomor rekening, atas nama..."
                                    class="h-10 px-3.5 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent sm:w-64"
                                />
                            </div>

                            <table class="w-full text-sm text-left">
                                <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                    <tr>
                                        <th class="px-4 sm:px-6 py-3.5 font-medium">Bank / Kanal</th>
                                        <th class="px-4 sm:px-5 py-3.5 font-medium">Nomor Rekening</th>
                                        <th class="hidden md:table-cell px-5 py-3.5 font-medium">Atas Nama</th>
                                        <th class="px-4 sm:px-5 py-3.5 font-medium">Status</th>
                                        <th class="hidden md:table-cell px-6 py-3.5 font-medium text-right">Aksi</th>
                                        <th class="md:hidden px-3 py-3.5 w-10"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line dark:divide-white/10">
                                    <tr v-if="filteredPaymentAccounts.length === 0">
                                        <td colspan="6" class="px-6 py-10 text-center text-muted dark:text-white/60">
                                            {{ paymentAccountsSearch.trim() ? 'Tidak ada rekening yang cocok.' : 'Belum ada rekening pembayaran.' }}
                                        </td>
                                    </tr>
                                    <template v-for="acc in paginatedPaymentAccounts" :key="acc.id">
                                        <tr class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                            <td class="px-4 sm:px-6 py-3.5 font-semibold text-pine dark:text-white">{{ acc.bank_name }}</td>
                                            <td class="px-4 sm:px-5 py-3.5 font-mono text-xs sm:text-sm text-pine dark:text-white">{{ acc.account_number }}</td>
                                            <td class="hidden md:table-cell px-5 py-3.5 text-muted dark:text-white/75">{{ acc.account_holder }}</td>
                                            <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                                                <span :class="['px-2.5 py-0.5 rounded-full text-[11px] font-semibold', acc.is_active ? 'bg-preorderGreen/20 text-preorderGreen' : 'bg-soft dark:bg-white/10 text-muted dark:text-white/60']">
                                                    {{ acc.is_active ? 'Aktif' : 'Nonaktif' }}
                                                </span>
                                            </td>
                                            <td class="hidden md:table-cell px-6 py-3.5 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center justify-end gap-1.5">
                                                    <button type="button" @click="togglePaymentAccount(acc)" :title="acc.is_active ? 'Nonaktifkan' : 'Aktifkan'" :aria-label="acc.is_active ? 'Nonaktifkan' : 'Aktifkan'" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent hover:border-amberAccent hover:bg-amberAccent/10 transition">
                                                        <svg v-if="acc.is_active" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                        <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                                    </button>
                                                    <button type="button" @click="openEditAccountModal(acc)" title="Edit Rekening" aria-label="Edit Rekening" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/80 hover:border-amberAccent hover:text-amberAccent transition">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                    </button>
                                                    <button type="button" @click="deletePaymentAccount(acc)" title="Hapus Rekening" aria-label="Hapus Rekening" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70 hover:border-red-500 hover:text-red-500 transition">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                    </button>
                                                </div>
                                            </td>
                                            <td class="md:hidden px-3 py-3.5 text-right">
                                                <button type="button" @click="toggleRow(`acc-${acc.id}`)" aria-label="Detail rekening" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70">
                                                    <svg :class="['w-4 h-4 transition-transform duration-300', isRowExpanded(`acc-${acc.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                                </button>
                                            </td>
                                        </tr>
                                        <tr class="md:hidden bg-soft/40 dark:bg-white/5">
                                            <td colspan="6" class="p-0 border-0">
                                                <div :class="['collapse-panel', isRowExpanded(`acc-${acc.id}`) ? 'open' : '']">
                                                    <div class="collapse-panel-inner">
                                                        <div class="px-4 py-3 text-xs space-y-2 border-t border-line/60 dark:border-white/10">
                                                            <div class="flex justify-between gap-4">
                                                                <span class="text-muted dark:text-white/55">Atas Nama</span>
                                                                <span class="text-pine dark:text-white font-medium">{{ acc.account_holder }}</span>
                                                            </div>
                                                            <div class="pt-1 flex items-center justify-end gap-2">
                                                                <button type="button" @click="togglePaymentAccount(acc)" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                                </button>
                                                                <button type="button" @click="openEditAccountModal(acc)" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/80">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                                </button>
                                                                <button type="button" @click="deletePaymentAccount(acc)" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-red-500">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <AdminPagination
                                v-model:page="tablePages.pembayaran"
                                :total="filteredPaymentAccounts.length"
                                :per-page="ADMIN_PAGE_SIZE"
                            />
                        </template>
                    </div>
                </section>

                <!-- 3. HALAMAN KATALOG PRODUK -->
                <section v-if="activePage === 'produk'" class="space-y-5">
                    <!-- Sub-halaman Form Tambah / Edit Produk (Dalam Halaman, Bukan Modal) -->
                    <div v-if="productFormOpen" class="space-y-5">
                        <div class="flex flex-col items-start gap-3">
                            <button
                                type="button"
                                @click="productFormOpen = false"
                                class="px-3.5 py-2 rounded-lg border border-line dark:border-white/15 bg-white dark:bg-forest text-xs sm:text-sm font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                            >
                                &larr; Kembali
                            </button>
                            <div>
                                <h2 class="font-serif text-2xl text-pine dark:text-white leading-tight">
                                    {{ editingProductId ? `Edit Produk (${editingProductCode})` : 'Tambah Produk Baru' }}
                                </h2>
                                <p class="text-xs sm:text-sm text-muted dark:text-white/65">
                                    Lengkapi informasi produk agar tampil lengkap di halaman katalog dan detail produk.
                                </p>
                            </div>
                        </div>

                        <form @submit.prevent="submitProductForm" class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                            <!-- Tab Menu: Info Produk | Gambar | File -->
                            <div class="px-4 sm:px-6 border-b border-line dark:border-white/10 bg-soft/40 dark:bg-white/5 flex items-center gap-6 overflow-x-auto">
                                <button
                                    type="button"
                                    @click="productFormTab = 'info'"
                                    :class="[
                                        'py-3.5 text-sm font-semibold border-b-2 whitespace-nowrap transition',
                                        productFormTab === 'info'
                                            ? 'border-amberAccent text-pine dark:text-white'
                                            : 'border-transparent text-muted dark:text-white/60 hover:text-pine dark:hover:text-white'
                                    ]"
                                >
                                    Info Produk
                                </button>
                                <button
                                    type="button"
                                    @click="productFormTab = 'gambar'"
                                    :class="[
                                        'py-3.5 text-sm font-semibold border-b-2 whitespace-nowrap transition',
                                        productFormTab === 'gambar'
                                            ? 'border-amberAccent text-pine dark:text-white'
                                            : 'border-transparent text-muted dark:text-white/60 hover:text-pine dark:hover:text-white'
                                    ]"
                                >
                                    Gambar
                                </button>
                                <button
                                    type="button"
                                    @click="productFormTab = 'file'"
                                    :class="[
                                        'py-3.5 text-sm font-semibold border-b-2 whitespace-nowrap transition',
                                        productFormTab === 'file'
                                            ? 'border-amberAccent text-pine dark:text-white'
                                            : 'border-transparent text-muted dark:text-white/60 hover:text-pine dark:hover:text-white'
                                    ]"
                                >
                                    File
                                </button>
                            </div>

                            <!-- TAB 1: INFO PRODUK -->
                            <div v-show="productFormTab === 'info'" class="p-5 sm:p-6 space-y-5">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Nama Produk *</label>
                                        <input
                                            v-model="productForm.name"
                                            @input="onProductNameInput"
                                            type="text"
                                            required
                                            placeholder="Contoh: RiskHR Payroll"
                                            class="line-input w-full py-2.5 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Slug URL</label>
                                        <input
                                            v-model="productForm.slug"
                                            @input="slugTouched = true"
                                            type="text"
                                            placeholder="otomatis-dari-nama-produk"
                                            class="line-input w-full py-2.5 text-sm"
                                        />
                                        <p class="text-[11px] text-muted dark:text-white/55 mt-1 truncate">
                                            /produk/{{ productForm.slug || 'slug-produk' }}
                                        </p>
                                    </div>
                                </div>

                                <div class="relative">
                                    <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Kategori (Ketik Manual)</label>
                                    <input
                                        v-model="productForm.category"
                                        @focus="categoryDropdownOpen = true"
                                        @input="categoryDropdownOpen = true"
                                        @blur="closeCategoryDropdownDelayed"
                                        type="text"
                                        autocomplete="off"
                                        placeholder="Contoh: Aplikasi Kasir, Klinik, Sekolah..."
                                        class="line-input w-full py-2.5 text-sm"
                                    />
                                    <div
                                        v-if="categoryDropdownOpen && categorySuggestions.length > 0"
                                        class="absolute left-0 right-0 mt-1.5 z-40 rounded-xl bg-white dark:bg-forest border border-line dark:border-white/15 shadow-xl py-1.5 max-h-48 overflow-y-auto"
                                    >
                                        <button
                                            v-for="cat in categorySuggestions"
                                            :key="cat"
                                            type="button"
                                            @mousedown.prevent="selectCategorySuggestion(cat)"
                                            class="w-full px-3.5 py-2 text-sm text-left text-pine dark:text-white/85 hover:bg-soft dark:hover:bg-white/10 transition flex items-center justify-between"
                                        >
                                            <span>{{ cat }}</span>
                                            <span class="text-[11px] text-muted dark:text-white/50">Tersimpan</span>
                                        </button>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                    <div>
                                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Harga Utama *</label>
                                        <input
                                            v-model="productForm.price"
                                            type="text"
                                            required
                                            placeholder="Rp 2.500.000"
                                            class="line-input w-full py-2.5 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Harga Coret (Opsional)</label>
                                        <input
                                            v-model="productForm.original_price"
                                            type="text"
                                            placeholder="Rp 3.100.000"
                                            class="line-input w-full py-2.5 text-sm"
                                        />
                                    </div>
                                    <div>
                                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Label Badge</label>
                                        <ModernSelect
                                            v-model="productForm.badge"
                                            :options="[
                                                { value: 'TERBARU', label: 'TERBARU' },
                                                { value: 'PRE-ORDER', label: 'PRE-ORDER' },
                                                { value: '', label: 'Tanpa Badge' }
                                            ]"
                                        />
                                    </div>
                                </div>

                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <label class="block text-sm font-medium text-pine dark:text-white/90">Durasi / Masa Sewa (Opsional)</label>
                                        <div class="flex flex-wrap gap-1.5">
                                            <button
                                                type="button"
                                                @click="productForm.duration_label = ''; productForm.duration_days = ''"
                                                class="px-2.5 py-1 rounded-md border border-line dark:border-white/15 text-[11px] font-medium text-muted dark:text-white/75 hover:border-amberAccent transition"
                                            >
                                                Permanen
                                            </button>
                                            <button
                                                type="button"
                                                @click="productForm.duration_label = '1 Bulan'; productForm.duration_days = '30'"
                                                class="px-2.5 py-1 rounded-md border border-line dark:border-white/15 text-[11px] font-medium text-muted dark:text-white/75 hover:border-amberAccent transition"
                                            >
                                                1 Bulan
                                            </button>
                                            <button
                                                type="button"
                                                @click="productForm.duration_label = '6 Bulan'; productForm.duration_days = '180'"
                                                class="px-2.5 py-1 rounded-md border border-line dark:border-white/15 text-[11px] font-medium text-muted dark:text-white/75 hover:border-amberAccent transition"
                                            >
                                                6 Bulan
                                            </button>
                                            <button
                                                type="button"
                                                @click="productForm.duration_label = '1 Tahun'; productForm.duration_days = '365'"
                                                class="px-2.5 py-1 rounded-md border border-line dark:border-white/15 text-[11px] font-medium text-muted dark:text-white/75 hover:border-amberAccent transition"
                                            >
                                                1 Tahun
                                            </button>
                                        </div>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                        <input
                                            v-model="productForm.duration_label"
                                            type="text"
                                            placeholder="Label (misal: 1 Tahun, 1 Bulan)"
                                            class="line-input w-full py-2.5 text-sm"
                                        />
                                        <input
                                            v-model="productForm.duration_days"
                                            type="number"
                                            min="0"
                                            placeholder="Jumlah hari aktif (misal: 365)"
                                            class="line-input w-full py-2.5 text-sm"
                                        />
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Deskripsi Singkat *</label>
                                    <textarea
                                        v-model="productForm.tagline"
                                        rows="2"
                                        required
                                        placeholder="Ringkasan fungsi utama aplikasi (tampil di kartu dan bagian atas detail)..."
                                        class="line-input w-full py-2.5 text-sm resize-none"
                                    ></textarea>
                                </div>

                                <div>
                                    <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Deskripsi Lengkap (Halaman Detail)</label>
                                    <div class="rounded-lg border border-line dark:border-white/15 bg-soft/40 dark:bg-white/5 overflow-hidden">
                                        <!-- Toolbar Format Teks -->
                                        <div class="flex flex-wrap items-center gap-1.5 px-3 py-2 border-b border-line dark:border-white/10 bg-soft/70 dark:bg-white/5">
                                            <button
                                                type="button"
                                                @mousedown.prevent="execProductCommand('bold')"
                                                title="Tebal (Bold)"
                                                class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs font-bold text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                                            >
                                                B
                                            </button>
                                            <button
                                                type="button"
                                                @mousedown.prevent="execProductCommand('italic')"
                                                title="Miring (Italic)"
                                                class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs italic font-serif text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                                            >
                                                I
                                            </button>
                                            <button
                                                type="button"
                                                @mousedown.prevent="execProductCommand('underline')"
                                                title="Garis Bawah (Underline)"
                                                class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs underline text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                                            >
                                                U
                                            </button>
                                            <span class="w-px h-5 bg-line dark:bg-white/15 mx-1"></span>
                                            <button
                                                type="button"
                                                @mousedown.prevent="execProductCommand('insertUnorderedList')"
                                                title="Daftar Poin (Bullets)"
                                                class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition inline-flex items-center gap-1"
                                            >
                                                <span>&bull; Bullet</span>
                                            </button>
                                            <button
                                                type="button"
                                                @mousedown.prevent="execProductCommand('insertOrderedList')"
                                                title="Daftar Bernomor (Numbering)"
                                                class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition inline-flex items-center gap-1"
                                            >
                                                <span>1. Numbering</span>
                                            </button>
                                        </div>

                                        <!-- Area Editor -->
                                        <div
                                            ref="productEditorRef"
                                            contenteditable="true"
                                            data-placeholder="Penjelasan lengkap fitur, manfaat, dan dukungan aplikasi..."
                                            @input="syncProductEditorContent"
                                            class="rich-editor min-h-[180px] max-h-[420px] overflow-y-auto p-4 text-sm text-pine dark:text-white leading-relaxed focus:outline-none"
                                        ></div>
                                    </div>
                                </div>

                                <div class="pt-2 border-t border-line dark:border-white/10 space-y-4">
                                    <h3 class="font-serif text-lg text-pine dark:text-white">Informasi Umum Produk</h3>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                        <div>
                                            <label class="block text-xs font-medium text-muted dark:text-white/70 mb-1.5">Perangkat</label>
                                            <input
                                                v-model="productForm.devices"
                                                type="text"
                                                placeholder="Web, Desktop, & Mobile"
                                                class="line-input w-full py-2.5 text-sm"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-muted dark:text-white/70 mb-1.5">Cakupan</label>
                                            <input
                                                v-model="productForm.scope"
                                                type="text"
                                                placeholder="Siap pakai & kustom"
                                                class="line-input w-full py-2.5 text-sm"
                                            />
                                        </div>
                                        <div>
                                            <label class="block text-xs font-medium text-muted dark:text-white/70 mb-1.5">Dukungan</label>
                                            <input
                                                v-model="productForm.support"
                                                type="text"
                                                placeholder="Panduan & konsultasi"
                                                class="line-input w-full py-2.5 text-sm"
                                            />
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 2: GAMBAR & GALERI -->
                            <div v-show="productFormTab === 'gambar'" class="p-5 sm:p-6 space-y-5">
                                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                                    <div class="md:col-span-4">
                                        <div class="aspect-square w-full rounded-lg overflow-hidden border border-line dark:border-white/10 bg-soft dark:bg-white/5">
                                            <img
                                                :src="productForm.thumbnail || 'https://placehold.co/400x400/F5F5F4/111827?text=Pratinjau+Gambar'"
                                                :alt="productForm.name || 'Pratinjau'"
                                                @error="onProductImageError($event, productForm.name || 'Produk')"
                                                class="w-full h-full object-cover"
                                            />
                                        </div>
                                    </div>

                                    <div class="md:col-span-8 space-y-5">
                                        <div class="space-y-2.5">
                                            <label class="block text-xs font-medium text-muted dark:text-white/70">Upload Foto Utama</label>
                                            <label class="flex items-center justify-center gap-2 w-full px-3.5 py-2.5 rounded-lg border border-dashed border-line dark:border-white/25 bg-soft/40 dark:bg-white/5 hover:border-amberAccent text-xs sm:text-sm font-medium text-pine dark:text-white cursor-pointer transition">
                                                <svg class="w-4 h-4 text-amberAccent shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                                </svg>
                                                <span>{{ uploadingThumb ? 'Mengunggah...' : 'Pilih Foto dari Perangkat' }}</span>
                                                <input type="file" accept="image/*" class="hidden" :disabled="uploadingThumb" @change="uploadMainThumbnail" />
                                            </label>
                                            <input
                                                v-model="productForm.thumbnail"
                                                type="text"
                                                placeholder="Atau tempel URL gambar..."
                                                class="line-input w-full py-2 text-xs"
                                            />
                                        </div>

                                        <div class="pt-4 border-t border-line dark:border-white/10 space-y-2.5">
                                            <div class="flex items-center justify-between gap-2">
                                                <label class="text-xs font-medium text-muted dark:text-white/70">Galeri Foto Detail</label>
                                                <div class="flex items-center gap-3">
                                                    <label class="text-xs font-semibold text-amberAccent hover:underline cursor-pointer">
                                                        {{ uploadingGallery ? 'Mengunggah...' : '+ Upload Foto' }}
                                                        <input type="file" accept="image/*" multiple class="hidden" :disabled="uploadingGallery" @change="uploadGalleryImages" />
                                                    </label>
                                                    <button type="button" @click="addPreviewUrl" class="text-xs font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white">+ URL</button>
                                                </div>
                                            </div>
                                            <div v-for="(url, idx) in productForm.preview" :key="idx" class="flex items-center gap-2">
                                                <img
                                                    v-if="url"
                                                    :src="url"
                                                    @error="onProductImageError($event, 'Foto')"
                                                    class="w-9 h-9 rounded-md object-cover border border-line dark:border-white/10 shrink-0"
                                                />
                                                <input
                                                    v-model="productForm.preview[idx]"
                                                    type="text"
                                                    :placeholder="`URL foto ${idx + 1}`"
                                                    class="line-input flex-1 min-w-0 py-2 text-xs"
                                                />
                                                <button
                                                    type="button"
                                                    @click="removePreviewUrl(idx)"
                                                    aria-label="Hapus foto"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 text-xs text-muted hover:text-rose-500 hover:border-rose-500 transition shrink-0"
                                                >
                                                    &times;
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- TAB 3: FILE APLIKASI -->
                            <div v-show="productFormTab === 'file'" class="p-5 sm:p-6 space-y-4">
                                <div>
                                    <h3 class="font-serif text-lg text-pine dark:text-white">File Aplikasi</h3>
                                    <p class="text-xs sm:text-sm text-muted dark:text-white/60 mt-0.5">Unggah paket aplikasi (ZIP, RAR, APK, EXE, PDF) yang dapat diunduh pembeli setelah pembayaran lunas.</p>
                                </div>

                                <div
                                    v-if="productForm.app_file_path"
                                    class="flex items-center justify-between gap-3 p-3.5 rounded-lg bg-preorderGreen/10 border border-preorderGreen/30"
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <svg class="w-5 h-5 text-preorderGreen shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 21h10a2 2 0 002-2V9.414a1 1 0 00-.293-.707l-5.414-5.414A1 1 0 0012.586 3H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                                        </svg>
                                        <div class="min-w-0">
                                            <p class="text-xs sm:text-sm font-semibold text-pine dark:text-white truncate">{{ productForm.app_file_name || productForm.app_file_path }}</p>
                                            <p class="text-[11px] text-preorderGreen font-medium">Siap diunduh setelah lunas</p>
                                        </div>
                                    </div>
                                    <button
                                        type="button"
                                        @click="clearAppFile"
                                        title="Hapus file aplikasi"
                                        aria-label="Hapus file aplikasi"
                                        class="w-8 h-8 rounded-lg border border-line dark:border-white/15 flex items-center justify-center text-muted hover:text-rose-500 hover:border-rose-500 transition shrink-0"
                                    >
                                        &times;
                                    </button>
                                </div>

                                <label class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg border border-dashed border-line dark:border-white/25 hover:border-amberAccent text-xs sm:text-sm font-medium text-pine dark:text-white/85 cursor-pointer transition">
                                    <svg class="w-4 h-4 text-amberAccent shrink-0" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                                    </svg>
                                    <span>{{ uploadingAppFile ? 'Mengunggah...' : (productForm.app_file_path ? 'Ganti File Aplikasi' : 'Pilih & Unggah File Aplikasi') }}</span>
                                    <input type="file" @change="uploadAppFile" class="hidden" />
                                </label>
                            </div>

                            <!-- Footer Tombol Simpan -->
                            <div class="px-5 sm:px-6 py-4 bg-soft/40 dark:bg-white/5 border-t border-line dark:border-white/10 flex items-center justify-end gap-2.5">
                                <button
                                    type="button"
                                    @click="productFormOpen = false"
                                    class="px-4 py-2.5 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="px-6 py-2.5 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition"
                                >
                                    {{ editingProductId ? 'Simpan Perubahan' : 'Simpan Produk' }}
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Daftar Katalog Produk -->
                    <div v-else class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="p-5 sm:px-6 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-serif text-xl text-pine dark:text-white">Katalog Produk</h2>
                                <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Kelola produk yang tampil di Katalog Produk halaman utama ({{ products.length }} produk).</p>
                            </div>
                            <button
                                type="button"
                                @click="openCreateProductPage"
                                class="self-start sm:self-auto px-4 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition shrink-0"
                            >
                                + Tambah Produk
                            </button>
                        </div>
                        <div class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <span class="text-xs text-muted dark:text-white/60">
                                {{ filteredProducts.length }} produk ditemukan
                            </span>
                            <input
                                v-model="productsSearch"
                                type="search"
                                placeholder="Cari kode, nama, kategori..."
                                class="h-10 px-3.5 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent sm:w-64"
                            />
                        </div>
                        <table class="w-full text-sm text-left">
                                <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                    <tr>
                                        <th class="px-4 sm:px-5 py-3.5 font-medium">Produk</th>
                                        <th class="hidden md:table-cell px-5 py-3.5 font-medium">Badge</th>
                                        <th class="hidden sm:table-cell px-4 sm:px-5 py-3.5 font-medium">Harga</th>
                                        <th class="hidden lg:table-cell px-5 py-3.5 font-medium">Perangkat</th>
                                        <th class="hidden md:table-cell px-5 py-3.5 font-medium text-right">Aksi</th>
                                        <th class="md:hidden px-3 py-3.5 w-10"></th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line dark:divide-white/10">
                                    <tr v-if="filteredProducts.length === 0">
                                        <td colspan="6" class="px-5 py-10 text-center text-muted dark:text-white/60">
                                            {{ productsSearch.trim() ? 'Tidak ada produk yang cocok.' : 'Belum ada produk di katalog.' }}
                                        </td>
                                    </tr>
                                    <template v-for="p in paginatedProducts" :key="p.code">
                                        <tr class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                            <td class="px-4 sm:px-5 py-3.5">
                                                <div class="flex items-center gap-3 min-w-0">
                                                    <img
                                                        :src="p.thumbnail"
                                                        :alt="p.name"
                                                        @error="onProductImageError($event, p.name)"
                                                        class="w-11 h-11 rounded-lg object-cover border border-line dark:border-white/10 bg-soft shrink-0"
                                                    />
                                                    <div class="min-w-0">
                                                        <span class="block text-[11px] font-medium text-muted dark:text-white/50">{{ p.code }}</span>
                                                        <a
                                                            :href="`/produk/${p.slug}`"
                                                            target="_blank"
                                                            rel="noopener"
                                                            class="font-serif text-base text-pine dark:text-white hover:text-amberAccent hover:underline block truncate max-w-[180px] sm:max-w-none transition"
                                                        >
                                                            {{ p.name }}
                                                        </a>
                                                        <span class="sm:hidden text-xs font-bold text-latestBrown dark:text-amberAccent block mt-0.5">{{ p.price }}</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="hidden md:table-cell px-5 py-3.5">
                                                <span
                                                    v-if="p.badge"
                                                    :class="[
                                                        'px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase text-white',
                                                        p.badge === 'PRE-ORDER' ? 'bg-preorderGreen' : 'bg-latestBrown'
                                                    ]"
                                                >
                                                    {{ p.badge }}
                                                </span>
                                                <span v-else class="text-xs text-muted dark:text-white/40">—</span>
                                            </td>
                                            <td class="hidden sm:table-cell px-4 sm:px-5 py-3.5 whitespace-nowrap">
                                                <span v-if="p.originalPrice" class="text-[11px] text-muted dark:text-white/45 line-through block leading-tight">{{ p.originalPrice }}</span>
                                                <span class="font-bold text-pine dark:text-white">{{ p.price }}</span>
                                            </td>
                                            <td class="hidden lg:table-cell px-5 py-3.5 text-muted dark:text-white/75 text-xs">
                                                {{ p.devices || 'Web, Desktop, & Mobile' }}
                                            </td>
                                            <td class="hidden md:table-cell px-5 py-3.5 text-right whitespace-nowrap">
                                                <div class="inline-flex items-center justify-end gap-1.5">
                                                    <button
                                                        type="button"
                                                        @click="openEditProductPage(p)"
                                                        title="Edit Produk"
                                                        aria-label="Edit Produk"
                                                        class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/80 hover:border-amberAccent hover:text-amberAccent transition"
                                                    >
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                        </svg>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        @click="deleteProduct(p)"
                                                        title="Hapus Produk"
                                                        aria-label="Hapus Produk"
                                                        class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition"
                                                    >
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                        </svg>
                                                    </button>
                                                </div>
                                            </td>
                                            <td class="md:hidden px-3 py-3.5 text-right">
                                                <button
                                                    type="button"
                                                    @click="toggleRow(`prod-${p.code}`)"
                                                    aria-label="Detail produk"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70"
                                                >
                                                    <svg :class="['w-4 h-4 transition-transform', isRowExpanded(`prod-${p.code}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                    </svg>
                                                </button>
                                            </td>
                                        </tr>
                                        <tr class="md:hidden bg-soft/40 dark:bg-white/5 border-0">
                                            <td colspan="3" class="p-0 border-0">
                                                <div class="table-collapse-body" :data-open="isRowExpanded(`prod-${p.code}`) ? 'true' : 'false'">
                                                    <div class="table-collapse-inner">
                                                        <div class="px-4 py-3.5 space-y-2.5 text-xs">
                                                            <div class="flex flex-wrap items-center gap-2">
                                                                <span
                                                                    v-if="p.badge"
                                                                    :class="[
                                                                        'px-2 py-0.5 rounded-full text-[10px] font-bold uppercase text-white',
                                                                        p.badge === 'PRE-ORDER' ? 'bg-preorderGreen' : 'bg-latestBrown'
                                                                    ]"
                                                                >
                                                                    {{ p.badge }}
                                                                </span>
                                                                <span v-if="p.category" class="px-2 py-0.5 rounded-full bg-white dark:bg-white/10 border border-line dark:border-white/15 text-[10px] font-medium text-pine dark:text-white/80">{{ p.category }}</span>
                                                                <span class="text-muted dark:text-white/70">{{ p.devices || 'Web, Desktop, & Mobile' }}</span>
                                                            </div>
                                                            <p class="text-pine/85 dark:text-white/75 leading-relaxed">{{ p.tagline }}</p>
                                                            <div class="flex items-center justify-end gap-2 pt-2 border-t border-line dark:border-white/10">
                                                                <button type="button" @click="openEditProductPage(p)" title="Edit Produk" aria-label="Edit Produk" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/85">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                                </button>
                                                                <button type="button" @click="deleteProduct(p)" title="Hapus Produk" aria-label="Hapus Produk" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-rose-500">
                                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                                </button>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    </template>
                                </tbody>
                            </table>
                            <AdminPagination
                                v-model:page="tablePages.produk"
                                :total="filteredProducts.length"
                                :per-page="ADMIN_PAGE_SIZE"
                            />
                    </div>
                </section>

                <!-- 4. HALAMAN LAYANAN ONLINE -->
                <section v-if="activePage === 'layanan'" class="space-y-5">
                    <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="p-5 sm:px-6 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-serif text-xl text-pine dark:text-white">Layanan Online</h2>
                                <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Atur layanan online berbasis web Gratis &amp; Berlangganan ({{ onlineServices.filter(s => s.active).length }} aktif).</p>
                            </div>
                            <button
                                type="button"
                                @click="openCreateServiceModal"
                                class="self-start sm:self-auto px-4 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition shrink-0"
                            >
                                + Tambah Layanan
                            </button>
                        </div>
                        <div class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <span class="text-xs text-muted dark:text-white/60">
                                {{ filteredServices.length }} layanan ditemukan
                            </span>
                            <input
                                v-model="servicesSearch"
                                type="search"
                                placeholder="Cari layanan, tipe, deskripsi..."
                                class="h-10 px-3.5 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent sm:w-64"
                            />
                        </div>
                        <table class="w-full text-sm text-left">
                            <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                <tr>
                                    <th class="px-4 sm:px-5 py-3.5 font-medium">Layanan</th>
                                    <th class="hidden md:table-cell px-5 py-3.5 font-medium">Tipe</th>
                                    <th class="hidden lg:table-cell px-5 py-3.5 font-medium">Deskripsi</th>
                                    <th class="px-4 sm:px-5 py-3.5 font-medium">Status</th>
                                    <th class="hidden md:table-cell px-5 py-3.5 font-medium text-right">Aksi</th>
                                    <th class="md:hidden px-3 py-3.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line dark:divide-white/10">
                                <tr v-if="filteredServices.length === 0">
                                    <td colspan="6" class="px-5 py-10 text-center text-muted dark:text-white/60">
                                        {{ servicesSearch.trim() ? 'Tidak ada layanan yang cocok.' : 'Belum ada layanan online.' }}
                                    </td>
                                </tr>
                                <template v-for="s in paginatedServices" :key="s.id">
                                    <tr class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                        <td class="px-4 sm:px-5 py-3.5">
                                            <a
                                                :href="s.url && s.url !== '#' ? s.url : '/layanan'"
                                                target="_blank"
                                                rel="noopener"
                                                class="font-serif text-base text-pine dark:text-white hover:text-amberAccent hover:underline block transition"
                                            >
                                                {{ s.name }}
                                            </a>
                                            <span class="md:hidden text-[11px] text-muted dark:text-white/60">{{ s.type }}</span>
                                        </td>
                                        <td class="hidden md:table-cell px-5 py-3.5">
                                            <span
                                                :class="[
                                                    'px-2.5 py-0.5 rounded-full text-[11px] font-medium',
                                                    s.type === 'Gratis'
                                                        ? 'bg-soft dark:bg-white/10 text-pine dark:text-white border border-line dark:border-white/15'
                                                        : 'bg-amberAccent text-white'
                                                ]"
                                            >
                                                {{ s.type }}
                                            </span>
                                        </td>
                                        <td class="hidden lg:table-cell px-5 py-3.5 text-xs text-muted dark:text-white/75 max-w-md">{{ s.tagline }}</td>
                                        <td class="px-4 sm:px-5 py-3.5">
                                            <span
                                                :class="[
                                                    'px-2.5 py-0.5 rounded-full text-[11px] font-semibold',
                                                    s.active ? 'bg-preorderGreen/20 text-preorderGreen' : 'bg-amberAccent/15 text-amberAccent'
                                                ]"
                                            >
                                                {{ s.active ? 'Aktif' : 'Pemeliharaan' }}
                                            </span>
                                        </td>
                                        <td class="hidden md:table-cell px-5 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button
                                                    type="button"
                                                    @click="toggleService(s)"
                                                    :title="s.active ? 'Nonaktifkan Layanan' : 'Aktifkan Layanan'"
                                                    :aria-label="s.active ? 'Nonaktifkan Layanan' : 'Aktifkan Layanan'"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent hover:border-amberAccent hover:bg-amberAccent/10 transition"
                                                >
                                                    <svg v-if="s.active" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                                    </svg>
                                                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                                    </svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="openEditServiceModal(s)"
                                                    title="Edit Layanan"
                                                    aria-label="Edit Layanan"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/80 hover:border-amberAccent hover:text-amberAccent transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                                    </svg>
                                                </button>
                                                <button
                                                    type="button"
                                                    @click="deleteService(s)"
                                                    title="Hapus Layanan"
                                                    aria-label="Hapus Layanan"
                                                    class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                                    </svg>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="md:hidden px-3 py-3.5 text-right">
                                            <button
                                                type="button"
                                                @click="toggleRow(`srv-${s.id}`)"
                                                aria-label="Detail layanan"
                                                class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70"
                                            >
                                                <svg :class="['w-4 h-4 transition-transform', isRowExpanded(`srv-${s.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                                                </svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr class="md:hidden bg-soft/40 dark:bg-white/5 border-0">
                                        <td colspan="3" class="p-0 border-0">
                                            <div class="table-collapse-body" :data-open="isRowExpanded(`srv-${s.id}`) ? 'true' : 'false'">
                                                <div class="table-collapse-inner">
                                                    <div class="px-4 py-3.5 space-y-2.5 text-xs">
                                                        <p class="text-pine/85 dark:text-white/75 leading-relaxed">{{ s.tagline }}</p>
                                                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-line dark:border-white/10">
                                                            <button type="button" @click="toggleService(s)" :title="s.active ? 'Nonaktifkan' : 'Aktifkan'" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                            </button>
                                                            <button type="button" @click="openEditServiceModal(s)" title="Edit Layanan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/85">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                            </button>
                                                            <button type="button" @click="deleteService(s)" title="Hapus Layanan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-rose-500">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <AdminPagination
                            v-model:page="tablePages.layanan"
                            :total="filteredServices.length"
                            :per-page="ADMIN_PAGE_SIZE"
                        />
                    </div>
                </section>

                <!-- 5. HALAMAN ULASAN PELANGGAN -->
                <section v-if="activePage === 'ulasan'" class="space-y-5">
                    <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="p-5 sm:px-6 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-serif text-xl text-pine dark:text-white">Ulasan Pelanggan</h2>
                                <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Kelola testimoni pelanggan yang tampil di halaman utama ({{ reviews.filter(r => r.is_active).length }} aktif).</p>
                            </div>
                            <button
                                type="button"
                                @click="openCreateReviewModal"
                                class="self-start sm:self-auto px-4 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition shrink-0"
                            >
                                + Ulasan
                            </button>
                        </div>
                        <div class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <span class="text-xs text-muted dark:text-white/60">
                                {{ filteredReviews.length }} ulasan ditemukan
                            </span>
                            <input
                                v-model="reviewsSearch"
                                type="search"
                                placeholder="Cari pelanggan, peran, isi ulasan..."
                                class="h-10 px-3.5 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent sm:w-64"
                            />
                        </div>
                        <table class="w-full text-sm text-left">
                            <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                <tr>
                                    <th class="px-4 sm:px-6 py-3.5 font-medium">Pelanggan</th>
                                    <th class="hidden md:table-cell px-5 py-3.5 font-medium">Rating</th>
                                    <th class="hidden lg:table-cell px-5 py-3.5 font-medium">Ulasan</th>
                                    <th class="px-4 sm:px-5 py-3.5 font-medium">Status</th>
                                    <th class="hidden md:table-cell px-6 py-3.5 font-medium text-right">Aksi</th>
                                    <th class="md:hidden px-3 py-3.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line dark:divide-white/10">
                                <tr v-if="filteredReviews.length === 0">
                                    <td colspan="6" class="px-6 py-8 text-center text-muted dark:text-white/60">
                                        {{ reviewsSearch.trim() ? 'Tidak ada ulasan yang cocok.' : 'Belum ada ulasan pelanggan.' }}
                                    </td>
                                </tr>
                                <template v-for="r in paginatedReviews" :key="r.id">
                                    <tr class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                        <td class="px-4 sm:px-6 py-3.5">
                                            <span class="font-semibold text-pine dark:text-white block">{{ r.author_name }}</span>
                                            <span class="text-xs text-muted dark:text-white/60 block">{{ r.author_role }}</span>
                                            <span v-if="r.productName" class="inline-block mt-1 text-[11px] font-medium text-amberAccent">
                                                Produk: {{ r.productName }}
                                            </span>
                                        </td>
                                        <td class="hidden md:table-cell px-5 py-3.5 text-amberAccent font-semibold whitespace-nowrap">
                                            {{ r.rating }}.0 ★
                                        </td>
                                        <td class="hidden lg:table-cell px-5 py-3.5 text-xs text-muted dark:text-white/75 max-w-lg">
                                            &ldquo;{{ r.content }}&rdquo;
                                        </td>
                                        <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                                            <span
                                                :class="[
                                                    'px-2.5 py-0.5 rounded-full text-[11px] font-semibold',
                                                    r.is_active
                                                        ? 'bg-preorderGreen/20 text-preorderGreen'
                                                        : (r.isCustomerReview ? 'bg-amberAccent/15 text-amberAccent' : 'bg-soft dark:bg-white/10 text-muted dark:text-white/60')
                                                ]"
                                            >
                                                {{ r.is_active ? 'Tampil' : (r.isCustomerReview ? 'Menunggu Persetujuan' : 'Disembunyikan') }}
                                            </span>
                                        </td>
                                        <td class="hidden md:table-cell px-6 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button type="button" @click="toggleReview(r)" :title="r.is_active ? 'Sembunyikan' : 'Setujui & Tampilkan'" :aria-label="r.is_active ? 'Sembunyikan' : 'Setujui & Tampilkan'" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent hover:border-amberAccent hover:bg-amberAccent/10 transition">
                                                    <svg v-if="r.is_active" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                                </button>
                                                <button type="button" @click="openEditReviewModal(r)" title="Edit Ulasan" aria-label="Edit Ulasan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/80 hover:border-amberAccent hover:text-amberAccent transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                </button>
                                                <button type="button" @click="deleteReview(r)" title="Hapus Ulasan" aria-label="Hapus Ulasan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="md:hidden px-3 py-3.5 text-right">
                                            <button type="button" @click="toggleRow(`rev-${r.id}`)" aria-label="Detail ulasan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70">
                                                <svg :class="['w-4 h-4 transition-transform', isRowExpanded(`rev-${r.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr class="md:hidden bg-soft/40 dark:bg-white/5 border-0">
                                        <td colspan="3" class="p-0 border-0">
                                            <div class="table-collapse-body" :data-open="isRowExpanded(`rev-${r.id}`) ? 'true' : 'false'">
                                                <div class="table-collapse-inner">
                                                    <div class="px-4 py-3.5 space-y-2.5 text-xs">
                                                        <p v-if="r.productName" class="text-amberAccent font-medium">Produk: {{ r.productName }}</p>
                                                        <p class="text-amberAccent font-semibold">{{ r.rating }}.0 ★</p>
                                                        <p class="text-pine/85 dark:text-white/75 leading-relaxed">&ldquo;{{ r.content }}&rdquo;</p>
                                                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-line dark:border-white/10">
                                                            <button type="button" @click="toggleReview(r)" title="Ubah Visibilitas" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                            </button>
                                                            <button type="button" @click="openEditReviewModal(r)" title="Edit Ulasan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/85">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                            </button>
                                                            <button type="button" @click="deleteReview(r)" title="Hapus Ulasan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-rose-500">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <AdminPagination
                            v-model:page="tablePages.ulasan"
                            :total="filteredReviews.length"
                            :per-page="ADMIN_PAGE_SIZE"
                        />
                    </div>
                </section>

                <!-- 6. HALAMAN FAQ -->
                <section v-if="activePage === 'faq'" class="space-y-5">
                    <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="p-5 sm:px-6 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-serif text-xl text-pine dark:text-white">Pertanyaan Umum (FAQ)</h2>
                                <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Kelola daftar pertanyaan umum untuk pengunjung website ({{ faqs.filter(f => f.is_active).length }} aktif).</p>
                            </div>
                            <button
                                type="button"
                                @click="openCreateFaqModal"
                                class="self-start sm:self-auto px-4 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition shrink-0"
                            >
                                + FAQ
                            </button>
                        </div>
                        <div class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <span class="text-xs text-muted dark:text-white/60">
                                {{ filteredFaqs.length }} FAQ ditemukan
                            </span>
                            <input
                                v-model="faqsSearch"
                                type="search"
                                placeholder="Cari pertanyaan atau jawaban..."
                                class="h-10 px-3.5 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent sm:w-64"
                            />
                        </div>
                        <table class="w-full text-sm text-left">
                            <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                <tr>
                                    <th class="px-4 sm:px-6 py-3.5 font-medium">Pertanyaan</th>
                                    <th class="hidden md:table-cell px-5 py-3.5 font-medium">Jawaban</th>
                                    <th class="px-4 sm:px-5 py-3.5 font-medium">Status</th>
                                    <th class="hidden md:table-cell px-6 py-3.5 font-medium text-right">Aksi</th>
                                    <th class="md:hidden px-3 py-3.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line dark:divide-white/10">
                                <tr v-if="filteredFaqs.length === 0">
                                    <td colspan="5" class="px-6 py-8 text-center text-muted dark:text-white/60">
                                        {{ faqsSearch.trim() ? 'Tidak ada FAQ yang cocok.' : 'Belum ada FAQ.' }}
                                    </td>
                                </tr>
                                <template v-for="f in paginatedFaqs" :key="f.id">
                                    <tr class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                        <td class="px-4 sm:px-6 py-3.5 font-medium text-pine dark:text-white">{{ f.question }}</td>
                                        <td class="hidden md:table-cell px-5 py-3.5 text-xs text-muted dark:text-white/70 max-w-lg">{{ f.answer }}</td>
                                        <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                                            <span :class="['px-2.5 py-0.5 rounded-full text-[11px] font-semibold', f.is_active ? 'bg-preorderGreen/20 text-preorderGreen' : 'bg-soft dark:bg-white/10 text-muted dark:text-white/60']">
                                                {{ f.is_active ? 'Tampil' : 'Disembunyikan' }}
                                            </span>
                                        </td>
                                        <td class="hidden md:table-cell px-6 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button type="button" @click="toggleFaq(f)" :title="f.is_active ? 'Sembunyikan' : 'Tampilkan'" :aria-label="f.is_active ? 'Sembunyikan' : 'Tampilkan'" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent hover:border-amberAccent hover:bg-amberAccent/10 transition">
                                                    <svg v-if="f.is_active" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                                </button>
                                                <button type="button" @click="openEditFaqModal(f)" title="Edit FAQ" aria-label="Edit FAQ" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/80 hover:border-amberAccent hover:text-amberAccent transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                </button>
                                                <button type="button" @click="deleteFaq(f)" title="Hapus FAQ" aria-label="Hapus FAQ" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="md:hidden px-3 py-3.5 text-right">
                                            <button type="button" @click="toggleRow(`faq-${f.id}`)" aria-label="Detail FAQ" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70">
                                                <svg :class="['w-4 h-4 transition-transform', isRowExpanded(`faq-${f.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr class="md:hidden bg-soft/40 dark:bg-white/5 border-0">
                                        <td colspan="3" class="p-0 border-0">
                                            <div class="table-collapse-body" :data-open="isRowExpanded(`faq-${f.id}`) ? 'true' : 'false'">
                                                <div class="table-collapse-inner">
                                                    <div class="px-4 py-3.5 space-y-2.5 text-xs">
                                                        <p class="text-pine/85 dark:text-white/75 leading-relaxed">{{ f.answer }}</p>
                                                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-line dark:border-white/10">
                                                            <button type="button" @click="toggleFaq(f)" title="Ubah Visibilitas" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                            </button>
                                                            <button type="button" @click="openEditFaqModal(f)" title="Edit FAQ" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/85">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                            </button>
                                                            <button type="button" @click="deleteFaq(f)" title="Hapus FAQ" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-rose-500">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <AdminPagination
                            v-model:page="tablePages.faq"
                            :total="filteredFaqs.length"
                            :per-page="ADMIN_PAGE_SIZE"
                        />
                    </div>
                </section>

                <!-- 7. HALAMAN PANDUAN PRODUK -->
                <section v-if="activePage === 'panduan'" class="space-y-5">
                    <!-- Sub-halaman Form Tambah / Edit Panduan (Dalam Halaman, Bukan Modal) -->
                    <div v-if="guideFormOpen" class="space-y-5">
                        <div class="flex flex-col items-start gap-3">
                            <button
                                type="button"
                                @click="guideFormOpen = false"
                                class="px-3.5 py-2 rounded-lg border border-line dark:border-white/15 bg-white dark:bg-forest text-xs sm:text-sm font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                            >
                                &larr; Kembali
                            </button>
                            <div>
                                <h2 class="font-serif text-2xl text-pine dark:text-white leading-tight">
                                    {{ editingGuideId ? 'Edit Panduan Produk' : 'Tambah Panduan Produk' }}
                                </h2>
                                <p class="text-xs sm:text-sm text-muted dark:text-white/65">
                                    Tulis panduan penggunaan yang terhubung ke produk dengan format teks dan daftar terstruktur.
                                </p>
                            </div>
                        </div>

                        <form @submit.prevent="submitGuideForm" class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg p-5 sm:p-6 space-y-5">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Produk Terkait *</label>
                                    <ModernSelect
                                        v-model="guideForm.product_id"
                                        :options="productOptions"
                                        placeholder="Pilih produk..."
                                        searchable
                                        search-placeholder="Cari kode atau nama produk..."
                                    />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Judul Panduan *</label>
                                    <input
                                        v-model="guideForm.title"
                                        @input="onGuideTitleInput"
                                        type="text"
                                        required
                                        placeholder="Panduan Memulai..."
                                        class="line-input w-full py-2.5 text-sm"
                                    />
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Slug URL</label>
                                    <input
                                        v-model="guideForm.slug"
                                        @input="guideSlugTouched = true"
                                        type="text"
                                        placeholder="otomatis-dari-judul"
                                        class="line-input w-full py-2.5 text-sm"
                                    />
                                    <p class="text-[11px] text-muted dark:text-white/55 mt-1 truncate">
                                        /panduan/{{ guideForm.slug || 'slug-panduan' }}
                                    </p>
                                </div>
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Ringkasan Singkat</label>
                                <input
                                    v-model="guideForm.summary"
                                    type="text"
                                    placeholder="Gambaran singkat isi panduan (tampil di halaman detail produk)..."
                                    class="line-input w-full py-2.5 text-sm"
                                />
                            </div>

                            <div>
                                <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Isi Panduan Penggunaan *</label>
                                <div class="border border-line dark:border-white/15 rounded-lg overflow-hidden bg-soft/30 dark:bg-white/5">
                                    <!-- Toolbar Rich Text Editor -->
                                    <div class="flex flex-wrap items-center gap-1.5 px-3 py-2 border-b border-line dark:border-white/15 bg-soft/80 dark:bg-white/5">
                                        <button
                                            type="button"
                                            @mousedown.prevent="execGuideCommand('bold')"
                                            title="Tebal (Bold)"
                                            class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs font-bold text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                                        >
                                            B
                                        </button>
                                        <button
                                            type="button"
                                            @mousedown.prevent="execGuideCommand('italic')"
                                            title="Miring (Italic)"
                                            class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs italic font-serif text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                                        >
                                            I
                                        </button>
                                        <button
                                            type="button"
                                            @mousedown.prevent="execGuideCommand('underline')"
                                            title="Garis Bawah (Underline)"
                                            class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs underline text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition"
                                        >
                                            U
                                        </button>
                                        <span class="w-px h-5 bg-line dark:bg-white/15 mx-1"></span>
                                        <button
                                            type="button"
                                            @mousedown.prevent="execGuideCommand('insertUnorderedList')"
                                            title="Daftar Bullet"
                                            class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition inline-flex items-center gap-1"
                                        >
                                            <span>&bull; Bullet</span>
                                        </button>
                                        <button
                                            type="button"
                                            @mousedown.prevent="execGuideCommand('insertOrderedList')"
                                            title="Daftar Bernomor (Numbering)"
                                            class="px-2.5 py-1.5 rounded-md border border-line dark:border-white/15 bg-white dark:bg-forest text-xs font-medium text-pine dark:text-white hover:border-amberAccent hover:text-amberAccent transition inline-flex items-center gap-1"
                                        >
                                            <span>1. Numbering</span>
                                        </button>
                                    </div>

                                    <!-- Area Editor -->
                                    <div
                                        ref="guideEditorRef"
                                        contenteditable="true"
                                        data-placeholder="Tuliskan langkah-langkah penggunaan aplikasi di sini..."
                                        @input="syncGuideEditorContent"
                                        class="rich-editor min-h-[240px] max-h-[500px] overflow-y-auto p-4 text-sm text-pine dark:text-white leading-relaxed focus:outline-none"
                                    ></div>
                                </div>
                            </div>

                            <div class="flex items-center justify-end gap-2.5 pt-2 border-t border-line dark:border-white/10">
                                <button
                                    type="button"
                                    @click="guideFormOpen = false"
                                    class="px-4 py-2.5 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition"
                                >
                                    Batal
                                </button>
                                <button
                                    type="submit"
                                    class="px-6 py-2.5 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition"
                                >
                                    {{ editingGuideId ? 'Simpan Perubahan' : 'Simpan Panduan' }}
                                </button>
                            </div>
                        </form>
                    </div>

                    <!-- Daftar Tabel Panduan -->
                    <div v-else class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="p-5 sm:px-6 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h2 class="font-serif text-xl text-pine dark:text-white">Panduan Penggunaan Produk</h2>
                                <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Kelola dokumentasi panduan yang terhubung ke produk ({{ guides.filter(g => g.is_active).length }} aktif).</p>
                            </div>
                            <button
                                type="button"
                                @click="openCreateGuidePage"
                                class="self-start sm:self-auto px-4 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition shrink-0"
                            >
                                + Panduan
                            </button>
                        </div>
                        <div class="px-4 sm:px-6 py-3.5 bg-soft/40 dark:bg-white/5 border-b border-line dark:border-white/10 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <span class="text-xs text-muted dark:text-white/60">
                                {{ filteredGuides.length }} panduan ditemukan
                            </span>
                            <input
                                v-model="guidesSearch"
                                type="search"
                                placeholder="Cari judul, produk, ringkasan..."
                                class="h-10 px-3.5 rounded-lg bg-white dark:bg-forest border border-line dark:border-white/15 text-sm text-pine dark:text-white focus:outline-none focus:border-amberAccent sm:w-64"
                            />
                        </div>
                        <table class="w-full text-sm text-left">
                            <thead class="bg-soft/70 dark:bg-white/5 text-muted dark:text-white/60 border-b border-line dark:border-white/10">
                                <tr>
                                    <th class="px-4 sm:px-6 py-3.5 font-medium">Judul Panduan</th>
                                    <th class="hidden md:table-cell px-5 py-3.5 font-medium">Produk</th>
                                    <th class="hidden lg:table-cell px-5 py-3.5 font-medium">Ringkasan</th>
                                    <th class="px-4 sm:px-5 py-3.5 font-medium">Status</th>
                                    <th class="hidden md:table-cell px-6 py-3.5 font-medium text-right">Aksi</th>
                                    <th class="md:hidden px-3 py-3.5 w-10"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-line dark:divide-white/10">
                                <tr v-if="filteredGuides.length === 0">
                                    <td colspan="6" class="px-6 py-8 text-center text-muted dark:text-white/60">
                                        {{ guidesSearch.trim() ? 'Tidak ada panduan yang cocok.' : 'Belum ada panduan produk.' }}
                                    </td>
                                </tr>
                                <template v-for="g in paginatedGuides" :key="g.id">
                                    <tr class="hover:bg-soft/50 dark:hover:bg-white/5 transition">
                                        <td class="px-4 sm:px-6 py-3.5">
                                            <a
                                                :href="`/panduan/${g.slug}`"
                                                target="_blank"
                                                rel="noopener"
                                                class="font-medium text-pine dark:text-white hover:text-amberAccent hover:underline block transition"
                                            >
                                                {{ g.title }}
                                            </a>
                                            <span class="md:hidden text-[11px] text-muted dark:text-white/60">{{ g.product_name }}</span>
                                        </td>
                                        <td class="hidden md:table-cell px-5 py-3.5 text-xs text-pine dark:text-white/80 font-medium whitespace-nowrap">
                                            {{ g.product_name }}
                                        </td>
                                        <td class="hidden lg:table-cell px-5 py-3.5 text-xs text-muted dark:text-white/70 max-w-md">
                                            {{ g.summary || '-' }}
                                        </td>
                                        <td class="px-4 sm:px-5 py-3.5 whitespace-nowrap">
                                            <span :class="['px-2.5 py-0.5 rounded-full text-[11px] font-semibold', g.is_active ? 'bg-preorderGreen/20 text-preorderGreen' : 'bg-soft dark:bg-white/10 text-muted dark:text-white/60']">
                                                {{ g.is_active ? 'Tampil' : 'Disembunyikan' }}
                                            </span>
                                        </td>
                                        <td class="hidden md:table-cell px-6 py-3.5 text-right whitespace-nowrap">
                                            <div class="inline-flex items-center justify-end gap-1.5">
                                                <button type="button" @click="toggleGuide(g)" :title="g.is_active ? 'Sembunyikan' : 'Tampilkan'" :aria-label="g.is_active ? 'Sembunyikan' : 'Tampilkan'" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent hover:border-amberAccent hover:bg-amberAccent/10 transition">
                                                    <svg v-if="g.is_active" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                    <svg v-else class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" /></svg>
                                                </button>
                                                <button type="button" @click="openEditGuidePage(g)" title="Edit Panduan" aria-label="Edit Panduan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/80 hover:border-amberAccent hover:text-amberAccent transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                </button>
                                                <button type="button" @click="deleteGuide(g)" title="Hapus Panduan" aria-label="Hapus Panduan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted hover:border-rose-500 hover:text-rose-500 transition">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                </button>
                                            </div>
                                        </td>
                                        <td class="md:hidden px-3 py-3.5 text-right">
                                            <button type="button" @click="toggleRow(`guide-${g.id}`)" aria-label="Detail Panduan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-muted dark:text-white/70">
                                                <svg :class="['w-4 h-4 transition-transform', isRowExpanded(`guide-${g.id}`) ? 'rotate-180' : '']" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" /></svg>
                                            </button>
                                        </td>
                                    </tr>
                                    <tr class="md:hidden bg-soft/40 dark:bg-white/5 border-0">
                                        <td colspan="3" class="p-0 border-0">
                                            <div class="table-collapse-body" :data-open="isRowExpanded(`guide-${g.id}`) ? 'true' : 'false'">
                                                <div class="table-collapse-inner">
                                                    <div class="px-4 py-3.5 space-y-2.5 text-xs">
                                                        <p class="text-pine/85 dark:text-white/75 leading-relaxed">{{ g.summary || g.content }}</p>
                                                        <div class="flex items-center justify-end gap-2 pt-2 border-t border-line dark:border-white/10">
                                                            <button type="button" @click="toggleGuide(g)" title="Ubah Visibilitas" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-amberAccent">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" /><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" /></svg>
                                                            </button>
                                                            <button type="button" @click="openEditGuidePage(g)" title="Edit Panduan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-pine dark:text-white/85">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" /></svg>
                                                            </button>
                                                            <button type="button" @click="deleteGuide(g)" title="Hapus Panduan" class="w-8 h-8 rounded-lg border border-line dark:border-white/15 inline-flex items-center justify-center text-rose-500">
                                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                                                            </button>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                        <AdminPagination
                            v-model:page="tablePages.panduan"
                            :total="filteredGuides.length"
                            :per-page="ADMIN_PAGE_SIZE"
                        />
                    </div>
                </section>

                <!-- 6. HALAMAN PENGATURAN -->
                <section v-if="activePage === 'pengaturan'" class="space-y-5">
                    <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="p-5 sm:px-6 border-b border-line dark:border-white/10">
                            <h2 class="font-serif text-xl text-pine dark:text-white">Pengaturan Website</h2>
                            <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Konfigurasi identitas studio dan nomor WhatsApp tujuan pemesanan.</p>
                        </div>

                        <form @submit.prevent="submitSettings" class="p-5 sm:p-6 space-y-5">
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label for="set-brand" class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Nama Brand</label>
                                    <input
                                        v-model="settings.brandName"
                                        type="text"
                                        id="set-brand"
                                        class="line-input w-full py-2.5 text-sm"
                                    />
                                </div>
                                <div>
                                    <label for="set-wa" class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Nomor WhatsApp Admin</label>
                                    <input
                                        v-model="settings.whatsappNumber"
                                        type="tel"
                                        id="set-wa"
                                        class="line-input w-full py-2.5 text-sm"
                                    />
                                </div>
                                <div>
                                    <label for="set-email" class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Email Resmi</label>
                                    <input
                                        v-model="settings.officialEmail"
                                        type="email"
                                        id="set-email"
                                        class="line-input w-full py-2.5 text-sm"
                                    />
                                </div>
                            </div>

                            <div class="flex items-center justify-between gap-4 py-3.5 px-4 rounded-lg bg-soft/60 dark:bg-white/5 border border-line dark:border-white/10">
                                <div>
                                    <p class="text-sm font-medium text-pine dark:text-white">Terima Pesanan Kustom</p>
                                    <p class="text-xs text-muted dark:text-white/60">Tampilkan formulir konsultasi di halaman utama.</p>
                                </div>
                                <button
                                    type="button"
                                    role="switch"
                                    :aria-checked="settings.acceptCustomOrders"
                                    aria-label="Terima Pesanan Kustom"
                                    @click="settings.acceptCustomOrders = !settings.acceptCustomOrders"
                                    :class="[
                                        'relative inline-flex h-6 w-11 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none',
                                        settings.acceptCustomOrders ? 'bg-amberAccent' : 'bg-line dark:bg-white/20'
                                    ]"
                                >
                                    <span
                                        :class="[
                                            'pointer-events-none inline-block h-5 w-5 transform rounded-full bg-white shadow-sm ring-0 transition duration-200 ease-in-out',
                                            settings.acceptCustomOrders ? 'translate-x-5' : 'translate-x-0'
                                        ]"
                                    ></span>
                                </button>
                            </div>

                            <div class="pt-2 flex justify-end border-t border-line dark:border-white/10">
                                <button type="submit" class="px-6 py-2.5 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">
                                    Simpan Perubahan
                                </button>
                            </div>
                        </form>
                    </div>
                </section>

                <!-- 7. HALAMAN GANTI PASSWORD -->
                <section v-if="activePage === 'password'" class="space-y-5">
                    <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-lg overflow-hidden">
                        <div class="p-5 sm:px-6 border-b border-line dark:border-white/10">
                            <h2 class="font-serif text-xl text-pine dark:text-white">Ganti Password Admin</h2>
                            <p class="text-xs sm:text-sm text-muted dark:text-white/65 mt-0.5">Perbarui kata sandi akun administrator secara berkala untuk menjaga keamanan panel.</p>
                        </div>

                        <form @submit.prevent="submitPassword" class="p-5 sm:p-6 space-y-5">
                            <div
                                v-if="!settings.hasCustomPassword"
                                class="px-4 py-3 rounded-lg bg-amberAccent/10 border border-amberAccent/30 text-xs sm:text-sm text-pine dark:text-white"
                            >
                                Password bawaan awal adalah <code class="font-semibold text-amberAccent">admin123</code>. Segera ubah demi keamanan akun.
                            </div>

                            <div
                                v-if="passwordError"
                                class="px-4 py-3 rounded-lg bg-red-500/10 border border-red-500/30 text-xs sm:text-sm text-red-600 dark:text-red-400"
                            >
                                {{ passwordError }}
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label for="pwd-current" class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Password Saat Ini</label>
                                    <div class="relative">
                                        <input
                                            v-model="passwordForm.current_password"
                                            :type="showPasswordFields.current ? 'text' : 'password'"
                                            id="pwd-current"
                                            required
                                            placeholder="Masukkan password saat ini"
                                            class="line-input w-full py-2.5 pr-8 text-sm"
                                        />
                                        <button
                                            type="button"
                                            @click="showPasswordFields.current = !showPasswordFields.current"
                                            aria-label="Lihat password saat ini"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted dark:text-white/60 hover:text-amberAccent transition"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label for="pwd-new" class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Password Baru</label>
                                    <div class="relative">
                                        <input
                                            v-model="passwordForm.password"
                                            :type="showPasswordFields.next ? 'text' : 'password'"
                                            id="pwd-new"
                                            required
                                            minlength="6"
                                            placeholder="Minimal 6 karakter"
                                            class="line-input w-full py-2.5 pr-8 text-sm"
                                        />
                                        <button
                                            type="button"
                                            @click="showPasswordFields.next = !showPasswordFields.next"
                                            aria-label="Lihat password baru"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted dark:text-white/60 hover:text-amberAccent transition"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <div>
                                    <label for="pwd-confirm" class="block text-sm font-medium text-pine dark:text-white/90 mb-1.5">Konfirmasi Password Baru</label>
                                    <div class="relative">
                                        <input
                                            v-model="passwordForm.password_confirmation"
                                            :type="showPasswordFields.confirm ? 'text' : 'password'"
                                            id="pwd-confirm"
                                            required
                                            minlength="6"
                                            placeholder="Ulangi password baru"
                                            class="line-input w-full py-2.5 pr-8 text-sm"
                                        />
                                        <button
                                            type="button"
                                            @click="showPasswordFields.confirm = !showPasswordFields.confirm"
                                            aria-label="Lihat konfirmasi password"
                                            class="absolute right-2.5 top-1/2 -translate-y-1/2 text-muted dark:text-white/60 hover:text-amberAccent transition"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <div class="pt-2 flex justify-end border-t border-line dark:border-white/10">
                                <button
                                    type="submit"
                                    :disabled="passwordSaving"
                                    class="px-6 py-2.5 rounded-lg bg-amberAccent hover:bg-amber-600 disabled:opacity-60 text-white text-sm font-semibold transition"
                                >
                                    {{ passwordSaving ? 'Menyimpan...' : 'Simpan Password Baru' }}
                                </button>
                            </div>
                        </form>
                    </div>
                </section>
            </main>
        </div>

        <!-- Modal Tambah / Edit Pesanan -->
        <div
            v-if="showOrderModal"
            @click.self="showOrderModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/55 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] overflow-y-auto p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button type="button" @click="showOrderModal = false" aria-label="Tutup" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">{{ editingOrderId ? 'Edit Pesanan' : 'Catat Pesanan Baru' }}</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-5">{{ editingOrderId ? 'Perbarui detail pesanan klien.' : 'Tambahkan pesanan yang masuk dari WhatsApp.' }}</p>

                <form @submit.prevent="submitOrderForm" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nama Klien / Instansi *</label>
                        <input v-model="orderForm.client" type="text" required placeholder="Contoh: Toko Sinar Jaya" class="line-input w-full py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Produk / Layanan *</label>
                        <input v-model="orderForm.product" type="text" required placeholder="RiskPOS Kasir & Stok" class="line-input w-full py-2.5 text-sm" />
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nominal *</label>
                            <input v-model="orderForm.price" type="text" required placeholder="Rp 2.000.000" class="line-input w-full py-2.5 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Status</label>
                            <ModernSelect v-model="orderForm.status" :options="['Baru', 'Proses', 'Selesai']" />
                        </div>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showOrderModal = false" class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">Simpan Pesanan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah / Edit Layanan -->
        <div
            v-if="showServiceModal"
            @click.self="showServiceModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/55 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] overflow-y-auto p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button type="button" @click="showServiceModal = false" aria-label="Tutup" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">{{ editingServiceId ? 'Edit Layanan' : 'Tambah Layanan Online' }}</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-5">Layanan web gratis atau berlangganan.</p>

                <form @submit.prevent="submitServiceForm" class="space-y-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nama Layanan *</label>
                            <input v-model="serviceForm.name" type="text" required placeholder="RiskInvoice" class="line-input w-full py-2.5 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Tipe *</label>
                            <ModernSelect v-model="serviceForm.type" :options="['Gratis', 'Berlangganan']" />
                        </div>
                    </div>
                    <div v-if="serviceForm.type === 'Gratis'">
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">URL Layanan</label>
                        <input v-model="serviceForm.url" type="text" placeholder="https://..." class="line-input w-full py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Deskripsi Singkat *</label>
                        <textarea v-model="serviceForm.tagline" rows="2" required placeholder="Kegunaan layanan..." class="line-input w-full py-2.5 text-sm resize-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showServiceModal = false" class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah / Edit Ulasan -->
        <div
            v-if="showReviewModal"
            @click.self="showReviewModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/55 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] overflow-y-auto p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button type="button" @click="showReviewModal = false" aria-label="Tutup" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">{{ editingReviewId ? 'Edit Ulasan' : 'Tambah Ulasan' }}</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-5">Testimoni pelanggan yang tampil di halaman utama.</p>

                <form @submit.prevent="submitReviewForm" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nama Pelanggan *</label>
                        <input v-model="reviewForm.author_name" type="text" required placeholder="Budi Santoso" class="line-input w-full py-2.5 text-sm" />
                    </div>
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-2">
                            <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Jabatan / Instansi *</label>
                            <input v-model="reviewForm.author_role" type="text" required placeholder="Pemilik Toko" class="line-input w-full py-2.5 text-sm" />
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Rating</label>
                            <ModernSelect
                                v-model="reviewForm.rating"
                                :options="[
                                    { value: 5, label: '5 ★' },
                                    { value: 4, label: '4 ★' },
                                    { value: 3, label: '3 ★' }
                                ]"
                            />
                        </div>
                    </div>
                    <div>
                        <div class="flex items-center justify-between gap-2 mb-1">
                            <label class="block text-sm font-medium text-pine dark:text-white/90">Isi Ulasan *</label>
                            <span class="text-[11px] text-muted dark:text-white/55">{{ (reviewForm.content || '').length }}/250 karakter</span>
                        </div>
                        <textarea v-model="reviewForm.content" rows="3" maxlength="250" required placeholder="Pengalaman menggunakan aplikasi..." class="line-input w-full py-2.5 text-sm resize-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showReviewModal = false" class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah / Edit FAQ -->
        <div
            v-if="showFaqModal"
            @click.self="showFaqModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/55 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] overflow-y-auto p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button type="button" @click="showFaqModal = false" aria-label="Tutup" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">{{ editingFaqId ? 'Edit FAQ' : 'Tambah FAQ' }}</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-5">Pertanyaan umum untuk pengunjung website.</p>

                <form @submit.prevent="submitFaqForm" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Pertanyaan *</label>
                        <input v-model="faqForm.question" type="text" required placeholder="Contoh: Berapa lama proses pembuatan?" class="line-input w-full py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Jawaban *</label>
                        <textarea v-model="faqForm.answer" rows="3" required placeholder="Jawaban singkat dan jelas..." class="line-input w-full py-2.5 text-sm resize-none"></textarea>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showFaqModal = false" class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Tambah / Edit Rekening Pembayaran -->
        <div
            v-if="showAccountModal"
            @click.self="showAccountModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/55 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-md max-h-[90vh] overflow-y-auto p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button type="button" @click="showAccountModal = false" aria-label="Tutup" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">{{ editingAccountId ? 'Edit Rekening' : 'Tambah Rekening' }}</h3>
                <p class="text-sm text-muted dark:text-white/70 mb-5">Nomor rekening bank atau kanal pembayaran untuk pelanggan.</p>

                <form @submit.prevent="submitAccountForm" class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nama Bank / Kanal *</label>
                        <input v-model="accountForm.bank_name" type="text" required placeholder="Contoh: Bank BCA" class="line-input w-full py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Nomor Rekening *</label>
                        <input v-model="accountForm.account_number" type="text" required placeholder="Contoh: 1234567890" class="line-input w-full py-2.5 text-sm" />
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-pine dark:text-white/90 mb-1">Atas Nama *</label>
                        <input v-model="accountForm.account_holder" type="text" required placeholder="Contoh: PT Projekrisk Digital Studio" class="line-input w-full py-2.5 text-sm" />
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" @click="showAccountModal = false" class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition">Simpan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Modal Bukti Pembayaran -->
        <div
            v-if="showProofModal && activeProofOrder"
            @click.self="showProofModal = false"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/65 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-lg w-full sm:max-w-lg max-h-[90vh] overflow-y-auto p-6 shadow-2xl relative">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto mb-4 sm:hidden"></div>
                <button type="button" @click="showProofModal = false" aria-label="Tutup" class="absolute top-4 right-4 w-8 h-8 rounded-full border border-line dark:border-white/15 flex items-center justify-center text-muted dark:text-white/70 hover:text-pine dark:hover:text-white transition">&times;</button>
                <h3 class="font-serif text-2xl text-pine dark:text-white mb-1">Bukti Pembayaran</h3>
                <p class="text-xs sm:text-sm text-muted dark:text-white/70 mb-4">
                    {{ activeProofOrder.id }} &middot; {{ activeProofOrder.client }} &middot; {{ activeProofOrder.totalAmountFormatted || activeProofOrder.price }}
                </p>

                <div class="rounded-lg border border-line dark:border-white/10 bg-soft/40 dark:bg-white/5 p-3 mb-5 text-center space-y-3">
                    <template v-if="!activeProofOrder.paymentProofUrl.toLowerCase().endsWith('.pdf')">
                        <img
                            :src="activeProofOrder.paymentProofUrl"
                            alt="Bukti transfer"
                            @click="proofFullscreen = true"
                            class="max-h-80 mx-auto rounded object-contain cursor-zoom-in"
                            title="Klik untuk lihat ukuran penuh"
                        />
                        <div class="flex items-center justify-center gap-3">
                            <button
                                type="button"
                                @click="proofFullscreen = true"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-line dark:border-white/15 hover:border-amberAccent text-xs font-semibold text-pine dark:text-white transition"
                            >
                                <svg class="w-3.5 h-3.5 text-amberAccent" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4" />
                                </svg>
                                <span>Lihat Ukuran Penuh</span>
                            </button>
                            <a
                                :href="activeProofOrder.paymentProofUrl"
                                target="_blank"
                                rel="noopener"
                                class="inline-flex items-center gap-1 text-xs font-semibold text-amberAccent hover:underline"
                            >
                                Buka di Tab Baru &rarr;
                            </a>
                        </div>
                    </template>
                    <a
                        v-else
                        :href="activeProofOrder.paymentProofUrl"
                        target="_blank"
                        class="inline-flex px-4 py-2 rounded-lg bg-amberAccent text-white text-xs font-semibold"
                    >
                        Buka File PDF Bukti Pembayaran &rarr;
                    </a>
                </div>

                <div class="flex items-center justify-end gap-2">
                    <button type="button" @click="showProofModal = false" class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-sm font-medium text-muted dark:text-white/70">
                        Tutup
                    </button>
                    <button
                        type="button"
                        @click="toggleOrderPayment(activeProofOrder); showProofModal = false"
                        class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-sm font-semibold transition"
                    >
                        {{ activeProofOrder.paymentStatus === 'Lunas' ? 'Batalkan Lunas' : 'Validasi & Tandai Lunas' }}
                    </button>
                </div>
            </div>
        </div>

        <!-- Lightbox Ukuran Penuh Bukti Pembayaran -->
        <div
            v-if="showProofModal && proofFullscreen && activeProofOrder"
            @click.self="proofFullscreen = false"
            class="fixed inset-0 z-[60] flex items-center justify-center p-4 bg-black/90 backdrop-blur-xs"
        >
            <button
                type="button"
                @click="proofFullscreen = false"
                aria-label="Tutup Ukuran Penuh"
                class="fixed top-4 right-4 w-10 h-10 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-xl transition"
            >
                &times;
            </button>
            <img
                :src="activeProofOrder.paymentProofUrl"
                alt="Bukti transfer ukuran penuh"
                class="max-w-full max-h-[92vh] rounded-lg object-contain shadow-2xl"
            />
        </div>

        <!-- Modal Konfirmasi Hapus -->
        <div
            v-if="confirmDeleteModal.open"
            @click.self="closeDeleteConfirm"
            class="modal-backdrop fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 bg-black/55 backdrop-blur-xs"
        >
            <div class="bg-white dark:bg-forest border border-line dark:border-white/10 rounded-t-2xl sm:rounded-xl w-full sm:max-w-sm p-6 shadow-2xl relative space-y-4">
                <div class="w-10 h-1 bg-line dark:bg-white/20 rounded-full mx-auto sm:hidden"></div>
                <div class="flex items-start gap-3">
                    <div class="w-10 h-10 rounded-full bg-red-500/15 text-red-600 dark:text-red-400 flex items-center justify-center shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <h3 class="font-serif text-xl text-pine dark:text-white leading-tight">{{ confirmDeleteModal.title }}</h3>
                        <p class="text-xs sm:text-sm text-muted dark:text-white/70 mt-1 leading-relaxed">{{ confirmDeleteModal.message }}</p>
                    </div>
                </div>
                <div class="flex items-center justify-end gap-2 pt-2 border-t border-line dark:border-white/10">
                    <button
                        type="button"
                        :disabled="confirmDeleteModal.loading"
                        @click="closeDeleteConfirm"
                        class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-xs sm:text-sm font-medium text-muted dark:text-white/75 hover:text-pine dark:hover:text-white transition"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        :disabled="confirmDeleteModal.loading"
                        @click="executeDeleteConfirm"
                        class="px-5 py-2 rounded-lg bg-red-600 hover:bg-red-700 disabled:opacity-60 text-white text-xs sm:text-sm font-semibold transition"
                    >
                        {{ confirmDeleteModal.loading ? 'Menghapus...' : 'Ya, Hapus' }}
                    </button>
                </div>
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
                    Tidak ada aktivitas terdeteksi. Demi keamanan, Anda akan logout otomatis dalam
                    <span class="font-bold text-amberAccent">{{ idleCountdown }} detik</span>.
                </p>
                <div class="flex items-center justify-end gap-2 pt-2">
                    <button
                        type="button"
                        @click="triggerLogout(true)"
                        class="px-4 py-2 rounded-lg border border-line dark:border-white/15 text-xs sm:text-sm font-medium text-muted dark:text-white/75"
                    >
                        Logout Sekarang
                    </button>
                    <button
                        type="button"
                        @click="stayLoggedIn"
                        class="px-5 py-2 rounded-lg bg-amberAccent hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold transition"
                    >
                        Tetap Masuk
                    </button>
                </div>
            </div>
        </div>

        <!-- Toast Notifikasi -->
        <div
            id="toast"
            :class="[
                'fixed bottom-5 right-5 z-50 bg-forest dark:bg-amberAccent text-white px-4 py-2.5 rounded-lg text-sm font-medium shadow-lg border border-white/10',
                toastVisible ? '' : 'hidden'
            ]"
        >
            <span>{{ toastMessage }}</span>
        </div>
    </div>
</template>
