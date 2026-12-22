import { ref } from 'vue';

const STORAGE_KEY = 'projekrisk_theme';

export const isDarkMode = ref(false);

export function applyTheme(dark) {
    isDarkMode.value = Boolean(dark);
    if (isDarkMode.value) {
        document.documentElement.classList.add('dark');
    } else {
        document.documentElement.classList.remove('dark');
    }
    try {
        localStorage.setItem(STORAGE_KEY, isDarkMode.value ? 'dark' : 'light');
    } catch {

    }
}

export function initTheme() {
    let saved = null;
    try {
        saved = localStorage.getItem(STORAGE_KEY);
    } catch {
        saved = null;
    }

    if (saved === 'dark') {
        applyTheme(true);
    } else if (saved === 'light') {
        applyTheme(false);
    } else {
        applyTheme(document.documentElement.classList.contains('dark'));
    }
}

export function toggleThemeMode() {
    applyTheme(!isDarkMode.value);
}
