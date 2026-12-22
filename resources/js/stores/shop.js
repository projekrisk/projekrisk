import { computed, reactive } from 'vue';

function loadArray(key) {
    try {
        const raw = localStorage.getItem(key);
        return raw ? JSON.parse(raw) : [];
    } catch {
        return [];
    }
}

export const shopStore = reactive({
    cart: loadArray('projekrisk_cart'),
    wishlistCodes: loadArray('projekrisk_wishlist'),
});

export function saveCart() {
    try {
        localStorage.setItem('projekrisk_cart', JSON.stringify(shopStore.cart));
    } catch {

    }
}

export function saveWishlist() {
    try {
        localStorage.setItem('projekrisk_wishlist', JSON.stringify(shopStore.wishlistCodes));
    } catch {

    }
}

export function isInWishlist(code) {
    return shopStore.wishlistCodes.includes(code);
}

export function isInCart(code) {
    return shopStore.cart.some((item) => item.code === code);
}

export function toggleWishlistItem(product) {
    const idx = shopStore.wishlistCodes.indexOf(product.code);
    let added = false;
    if (idx === -1) {
        shopStore.wishlistCodes.push(product.code);
        added = true;
    } else {
        shopStore.wishlistCodes.splice(idx, 1);
    }
    saveWishlist();
    return added;
}

export function addCartItem(product) {
    const existing = shopStore.cart.find((item) => item.code === product.code);
    if (existing) {
        return false;
    }
    shopStore.cart.push({
        code: product.code,
        slug: product.slug,
        name: product.name,
        thumbnail: product.thumbnail,
        price: product.price,
        qty: 1,
    });
    saveCart();
    return true;
}

export function removeCartItem(index) {
    shopStore.cart.splice(index, 1);
    saveCart();
}

export const totalCartCount = computed(() =>
    shopStore.cart.reduce((sum, item) => sum + item.qty, 0)
);

export const totalWishlistCount = computed(() => shopStore.wishlistCodes.length);
