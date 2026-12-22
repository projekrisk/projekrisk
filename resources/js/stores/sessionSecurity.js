import { onUnmounted, ref } from 'vue';
import { logoutUser } from './auth';

const ACTIVITY_KEY = 'projekrisk_last_activity';
const ACTIVITY_EVENTS = ['mousemove', 'mousedown', 'keydown', 'scroll', 'touchstart', 'click'];

export function useIdleLogout({
    router,
    timeoutMinutes = 15,
    warningSeconds = 60,
    onBeforeLogout = null,
} = {}) {
    const idleWarningVisible = ref(false);
    const idleCountdown = ref(warningSeconds);

    let lastActivity = Date.now();
    let checkTimer = null;
    let loggingOut = false;

    function recordActivity() {
        if (idleWarningVisible.value) return;
        lastActivity = Date.now();
        try {
            localStorage.setItem(ACTIVITY_KEY, String(lastActivity));
        } catch {

        }
    }

    function stayLoggedIn() {
        idleWarningVisible.value = false;
        idleCountdown.value = warningSeconds;
        lastActivity = Date.now();
        try {
            localStorage.setItem(ACTIVITY_KEY, String(lastActivity));
        } catch {

        }
    }

    async function triggerLogout(isTimeout = true) {
        if (loggingOut) return;
        loggingOut = true;
        stopIdleWatch();
        if (onBeforeLogout) {
            onBeforeLogout();
        }
        await logoutUser();
        if (router) {
            router.replace(isTimeout ? '/login?timeout=1' : '/login');
        }
    }

    function tick() {
        let syncedLast = lastActivity;
        try {
            const stored = Number(localStorage.getItem(ACTIVITY_KEY) || 0);
            if (stored > syncedLast) {
                syncedLast = stored;
                lastActivity = stored;
                if (idleWarningVisible.value) {
                    idleWarningVisible.value = false;
                }
            }
        } catch {

        }

        const totalMs = Math.max(2, timeoutMinutes) * 60 * 1000;
        const warnMs = warningSeconds * 1000;
        const elapsed = Date.now() - syncedLast;

        if (elapsed >= totalMs) {
            triggerLogout(true);
            return;
        }

        if (elapsed >= totalMs - warnMs) {
            idleWarningVisible.value = true;
            idleCountdown.value = Math.max(1, Math.ceil((totalMs - elapsed) / 1000));
        } else {
            idleWarningVisible.value = false;
        }
    }

    function startIdleWatch() {
        stopIdleWatch();
        lastActivity = Date.now();
        try {
            localStorage.setItem(ACTIVITY_KEY, String(lastActivity));
        } catch {

        }
        ACTIVITY_EVENTS.forEach((evt) => window.addEventListener(evt, recordActivity, { passive: true }));
        checkTimer = setInterval(tick, 1000);
    }

    function stopIdleWatch() {
        ACTIVITY_EVENTS.forEach((evt) => window.removeEventListener(evt, recordActivity));
        if (checkTimer) {
            clearInterval(checkTimer);
            checkTimer = null;
        }
    }

    onUnmounted(() => {
        stopIdleWatch();
    });

    return {
        idleWarningVisible,
        idleCountdown,
        startIdleWatch,
        stopIdleWatch,
        stayLoggedIn,
        triggerLogout,
    };
}
