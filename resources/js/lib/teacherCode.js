// A teacher's join code can arrive in a QR link (/register?teacher=CODE or any
// page with ?teacher=). We keep it for this browser session so it survives a
// detour through the login page or the terms screen.
const KEY = 'rihlat.teacherCode';

export const normalizeCode = (v) => String(v || '').toUpperCase().replace(/[^A-Z0-9]/g, '');

export function rememberCode(code) {
    const c = normalizeCode(code);
    if (!c) return;
    try { sessionStorage.setItem(KEY, c); } catch (_) { /* storage blocked */ }
}

export function rememberedCode() {
    try { return sessionStorage.getItem(KEY) || ''; } catch (_) { return ''; }
}

export function forgetCode() {
    try { sessionStorage.removeItem(KEY); } catch (_) { /* ignore */ }
}
