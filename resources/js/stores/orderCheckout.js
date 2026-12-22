import { shopStore } from './shop';

const PENDING_CHECKOUT_KEY = 'projekrisk_pending_checkout';

export function parseRupiahNumber(priceText) {
    if (!priceText) return 0;
    const digits = String(priceText).replace(/\D+/g, '');
    return digits ? parseInt(digits, 10) : 0;
}

export function formatRupiahNumber(amount) {
    return 'Rp ' + Number(amount || 0).toLocaleString('id-ID');
}

export function savePendingCheckout({ items, notes = '', clearCart = false, selectedAccountId = null, autoSubmit = false }) {
    const normalizedItems = (items || []).map((item) => {
        const qty = Number(item.qty || 1);
        const unitNumeric = parseRupiahNumber(item.price);
        return {
            name: item.name,
            price: item.price || 'Konsultasi',
            unitNumeric,
            qty,
            slug: item.slug || '',
            thumbnail: item.thumbnail || '',
            durationLabel: item.durationLabel || null,
            durationDays: item.durationDays || null,
        };
    });

    const subtotal = normalizedItems.reduce((sum, i) => sum + i.unitNumeric * i.qty, 0);
    const uniqueCode = subtotal > 0 ? Math.floor(Math.random() * 900) + 100 : 0;

    const payload = {
        items: normalizedItems,
        notes,
        clearCart: Boolean(clearCart),
        subtotal,
        uniqueCode,
        totalAmount: subtotal > 0 ? subtotal + uniqueCode : 0,
        selectedAccountId,
        autoSubmit: Boolean(autoSubmit),
        createdAt: Date.now(),
    };

    try {
        localStorage.setItem(PENDING_CHECKOUT_KEY, JSON.stringify(payload));
    } catch {

    }

    return payload;
}

export function getPendingCheckout() {
    try {
        const raw = localStorage.getItem(PENDING_CHECKOUT_KEY);
        if (!raw) return null;
        const parsed = JSON.parse(raw);
        if (!parsed || !Array.isArray(parsed.items) || parsed.items.length === 0) {
            return null;
        }
        return parsed;
    } catch {
        return null;
    }
}

export function updatePendingCheckout(partial) {
    const current = getPendingCheckout();
    if (!current) return null;
    const updated = { ...current, ...partial };
    try {
        localStorage.setItem(PENDING_CHECKOUT_KEY, JSON.stringify(updated));
    } catch {

    }
    return updated;
}

export function clearPendingCheckout() {
    try {
        localStorage.removeItem(PENDING_CHECKOUT_KEY);
    } catch {

    }
}

export async function createDashboardOrder({
    router,
    showToast,
    product,
    price = 'Konsultasi',
    notes = '',
    clearCart = false,
    items = null,
}) {
    const checkoutItems = Array.isArray(items) && items.length > 0
        ? items
        : [{ name: product, price, qty: 1 }];

    savePendingCheckout({
        items: checkoutItems,
        notes,
        clearCart,
    });

    if (showToast) {
        showToast('Mengarahkan ke halaman checkout...');
    }

    router.push('/checkout');
    return true;
}

export function clearCartIfRequested(shouldClear) {
    if (shouldClear) {
        shopStore.cart.splice(0, shopStore.cart.length);
    }
}
