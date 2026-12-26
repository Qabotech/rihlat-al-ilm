// Axios client for /api with Sanctum cookie auth + optional bearer token, and
// the interceptor that routes 401 / 403 / 409 to the right screen.
import axios from 'axios';
import { i18n } from '../i18n';

export const TOKEN_KEY = 'rihlat.token';

const api = axios.create({
    baseURL: '/api',
    withCredentials: true,   // Sanctum SPA cookie
    withXSRFToken: true,     // send XSRF-TOKEN cookie as X-XSRF-TOKEN header
    headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
});

/**
 * Bearer token for the native WebView wrapper. The wrapper may inject it as
 * window.RIHLAT_TOKEN or store it in localStorage under "rihlat.token".
 */
export function getToken() {
    try {
        return window.RIHLAT_TOKEN || localStorage.getItem(TOKEN_KEY);
    } catch (_) {
        return window.RIHLAT_TOKEN || null;
    }
}
export function setToken(token) {
    try {
        token ? localStorage.setItem(TOKEN_KEY, token) : localStorage.removeItem(TOKEN_KEY);
    } catch (_) { /* ignore */ }
}

/** The IANA time zone of this device, e.g. "Europe/Berlin". */
export function deviceTimezone() {
    try {
        return Intl.DateTimeFormat().resolvedOptions().timeZone || null;
    } catch (_) {
        return null;
    }
}

/** True when running inside the native wrapper (it sets this flag). */
export const isNativeShell = () => Boolean(window.RihlatNative || window.RIHLAT_TOKEN);

api.interceptors.request.use((config) => {
    config.headers['X-Locale'] = i18n.global.locale.value;
    // The device's time zone: the server reads typed times and writes dates in it.
    const tz = deviceTimezone();
    if (tz) config.headers['X-Timezone'] = tz;
    const token = getToken();
    if (token) config.headers.Authorization = `Bearer ${token}`;
    return config;
});

let csrfReady = false;
export async function ensureCsrf() {
    if (csrfReady || getToken()) return;
    await axios.get('/sanctum/csrf-cookie', { withCredentials: true });
    csrfReady = true;
}

// Handlers are registered by the router (avoids a circular import).
const handlers = { unauthenticated: null, termsOutdated: null, studentBlocked: null, teacherLocked: null };
export function onApiEvent(name, fn) { handlers[name] = fn; }

api.interceptors.response.use(
    (res) => res,
    async (error) => {
        const res = error.response;
        if (!res) {
            error.userMessage = i18n.global.t('common.errorNetwork');
            return Promise.reject(error);
        }
        const code = res.data?.code;

        // CSRF token expired: refresh once and retry.
        if (res.status === 419 && !error.config.__retried) {
            csrfReady = false;
            await ensureCsrf();
            error.config.__retried = true;
            return api.request(error.config);
        }
        // The startup /me probe is allowed to 401 (guest) without redirecting.
        if (res.status === 401 && !error.config.skipAuthRedirect) handlers.unauthenticated?.();
        if (res.status === 409 && code === 'terms_outdated') handlers.termsOutdated?.(res.data.outstanding);
        if (res.status === 403 && ['subscription_pending', 'subscription_expired', 'no_student_profile'].includes(code)) {
            handlers.studentBlocked?.(code);
        }
        if (res.status === 403 && code === 'teacher_subscription_inactive') handlers.teacherLocked?.();

        error.userMessage = res.data?.message || i18n.global.t('common.errorGeneric');
        error.fieldErrors = res.data?.errors || {};
        return Promise.reject(error);
    },
);

/**
 * Direct authenticated download URL (certificate PDFs). In the browser the
 * Sanctum cookie authenticates a plain <a href>. The native WebView wrapper
 * intercepts /api/.../download URLs and fetches them with its bearer token,
 * then hands the file to the OS share/download sheet (see README).
 */
export function downloadUrl(url) {
    return url;
}

export default api;
