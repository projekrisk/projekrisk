import { reactive } from 'vue';

export const authState = reactive({
    user: null,
    loaded: false,
});

export async function fetchAuthUser() {
    try {
        const res = await fetch('/api/auth/me', {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
        if (!res.ok) {
            authState.user = null;
            return null;
        }
        const data = await res.json();
        authState.user = data.user || null;
        return authState.user;
    } catch {
        authState.user = null;
        return null;
    } finally {
        authState.loaded = true;
    }
}

export async function loginWithEmail(payload) {
    const res = await fetch('/api/auth/login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) {
        const err = new Error(data.message || 'Gagal masuk ke akun.');
        err.requiresVerification = Boolean(data.requiresVerification);
        err.email = data.email || payload.email;
        throw err;
    }
    authState.user = data.user;
    authState.loaded = true;
    return data;
}

export async function registerWithEmail(payload) {
    const res = await fetch('/api/auth/register', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) {
        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
        throw new Error(firstErr || data.message || 'Gagal mendaftar.');
    }
    if (data.user) {
        authState.user = data.user;
        authState.loaded = true;
    }
    return data;
}

export async function resendVerificationEmail(email) {
    const res = await fetch('/api/auth/resend-verification', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ email }),
    });
    const data = await res.json();
    if (!res.ok) {
        throw new Error(data.message || 'Gagal mengirim ulang email aktivasi.');
    }
    return data;
}

export async function requestPasswordReset(email) {
    const res = await fetch('/api/auth/forgot-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ email }),
    });
    const data = await res.json();
    if (!res.ok) {
        throw new Error(data.message || 'Gagal mengirim tautan reset password.');
    }
    return data;
}

export async function resetPasswordWithToken(payload) {
    const res = await fetch('/api/auth/reset-password', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', Accept: 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify(payload),
    });
    const data = await res.json();
    if (!res.ok) {
        const firstErr = data.errors ? Object.values(data.errors).flat()[0] : null;
        throw new Error(firstErr || data.message || 'Gagal mengatur ulang password.');
    }
    return data;
}

export async function logoutUser() {
    try {
        await fetch('/api/auth/logout', {
            method: 'POST',
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });
    } finally {
        authState.user = null;
    }
}
