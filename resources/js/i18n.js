// vue-i18n setup + the single place that switches language and direction.
import { createI18n } from 'vue-i18n';
import ar from './locales/ar.json';
import en from './locales/en.json';

export const SUPPORTED = ['ar', 'en'];
export const STORAGE_KEY = 'rihlat.locale';

function initialLocale() {
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (SUPPORTED.includes(saved)) return saved;
    } catch (_) { /* storage may be blocked in some WebViews */ }
    return (navigator.language || 'ar').toLowerCase().startsWith('en') ? 'en' : 'ar';
}

export const i18n = createI18n({
    legacy: false,
    globalInjection: true,
    locale: initialLocale(),
    fallbackLocale: 'en',
    messages: { ar, en },
});

/** Apply a locale to vue-i18n and <html lang dir>. `persist` writes localStorage. */
export function applyLocale(locale, { persist = true } = {}) {
    const l = SUPPORTED.includes(locale) ? locale : 'ar';
    i18n.global.locale.value = l;
    document.documentElement.lang = l;
    document.documentElement.dir = l === 'ar' ? 'rtl' : 'ltr';
    if (persist) {
        try { localStorage.setItem(STORAGE_KEY, l); } catch (_) { /* ignore */ }
    }
    return l;
}

/** The parent's own choice (ignores a temporary forced-English staff view). */
export function storedLocale() {
    try {
        const saved = localStorage.getItem(STORAGE_KEY);
        if (SUPPORTED.includes(saved)) return saved;
    } catch (_) { /* ignore */ }
    return i18n.global.locale.value;
}

/**
 * Western (Latin) digits in both languages, by design: the academy's records,
 * prices and certificate numbers read the same in AR and EN. Swap
 * "ar-u-nu-latn" for "ar" to switch Arabic UI to Arabic-Indic digits.
 */
export function intlLocale(locale = i18n.global.locale.value) {
    return locale === 'ar' ? 'ar-u-nu-latn' : 'en-GB';
}

export function formatDate(value, opts = { year: 'numeric', month: 'long', day: 'numeric' }) {
    if (!value) return '';
    return new Intl.DateTimeFormat(intlLocale(), opts).format(new Date(value));
}

export function formatMoney(amount, currency = 'SAR') {
    try {
        return new Intl.NumberFormat(intlLocale(), { style: 'currency', currency }).format(amount ?? 0);
    } catch (_) {
        return `${amount} ${currency}`;
    }
}
