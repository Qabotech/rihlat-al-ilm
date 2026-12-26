// Who is signed in, their legal status, and subscription state.
import { defineStore } from 'pinia';
import api, { ensureCsrf, isNativeShell, setToken } from '../lib/api';
import { applyLocale, storedLocale } from '../i18n';

export const useAuthStore = defineStore('auth', {
    state: () => ({
        loaded: false,
        user: null,
        legal: { outstanding: {}, current: {}, accepted: [] },
        student: null,
        teacher: null,
    }),

    getters: {
        isAuthenticated: (s) => Boolean(s.user),
        role: (s) => s.user?.role,
        isStudent: (s) => s.user?.role === 'student',
        isTeacher: (s) => s.user?.role === 'teacher',
        isAdmin: (s) => s.user?.role === 'admin',
        isStaff: (s) => ['teacher', 'admin'].includes(s.user?.role),
        termsOutdated: (s) => Object.keys(s.legal?.outstanding || {}).length > 0,
        studentActive: (s) => s.student?.subscription_status === 'active',
        teacherActive: (s) => s.user?.role === 'admin' || s.teacher?.subscription_status === 'active',
        homeRoute() {
            if (!this.user) return { name: 'login' };
            if (this.isAdmin) return { name: 'admin.overview' };
            if (this.isTeacher) return { name: 'teacher.students' };
            return { name: 'student.dashboard' };
        },
        acceptanceFor: (s) => (slug) => s.legal.accepted?.find((a) => a.slug === slug),
    },

    actions: {
        setProfile(data) {
            this.user = data.user;
            this.legal = data.legal || { outstanding: {}, current: {}, accepted: [] };
            this.student = data.student || null;
            this.teacher = data.teacher || null;
            // Students: the account's language wins (survives logout/login).
            if (this.isStudent && data.user.locale) applyLocale(data.user.locale);
        },

        async fetchMe() {
            try {
                const { data } = await api.get('/me', { skipAuthRedirect: true });
                this.setProfile(data);
            } catch (_) {
                this.user = null;
            } finally {
                this.loaded = true;
            }
        },

        async login(email, password) {
            await ensureCsrf();
            const payload = { email, password };
            if (isNativeShell()) payload.device_name = 'webview';
            const { data } = await api.post('/auth/login', payload);
            if (data.token) setToken(data.token);
            this.setProfile(data);
            this.loaded = true;
        },

        async register(form) {
            await ensureCsrf();
            const payload = { ...form };
            if (isNativeShell()) payload.device_name = 'webview';
            const { data } = await api.post('/auth/register', payload);
            if (data.token) setToken(data.token);
            this.setProfile(data);
            this.loaded = true;
        },

        async logout() {
            try { await api.post('/auth/logout'); } catch (_) { /* already signed out */ }
            setToken(null);
            this.$reset();
            this.loaded = true;
            applyLocale(storedLocale());
        },

        async acceptDocuments(documents) {
            await api.post('/legal/accept', { documents });
            await this.fetchMe();
        },

        /** Persist the parent's language on their account (staff stay English). */
        async saveLocale(locale) {
            applyLocale(locale);
            if (this.isStudent) {
                try {
                    await api.patch('/me/locale', { locale });
                    this.user.locale = locale;
                } catch (_) { /* local choice still applies */ }
            }
        },

        markOutstanding(outstanding) {
            if (outstanding) this.legal.outstanding = outstanding;
        },
    },
});
