// Routes + guards. Server middleware is the real enforcement; these guards
// only make the UI land on the right screen first time.
import { createRouter, createWebHistory } from 'vue-router';
import { rememberCode } from '../lib/teacherCode';
import { useAuthStore } from '../stores/auth';
import { onApiEvent } from '../lib/api';
import { applyLocale, storedLocale } from '../i18n';

const S = (p) => () => import(`../pages/student/${p}.vue`);
const T = (p) => () => import(`../pages/teacher/${p}.vue`);
const A = (p) => () => import(`../pages/admin/${p}.vue`);
const X = (p) => () => import(`../pages/shared/${p}.vue`);

const routes = [
    // ---- Guest / public (bilingual) --------------------------------------
    { path: '/', redirect: '/login' },
    { path: '/login', name: 'login', component: X('Login'), meta: { guest: true, layout: 'auth' } },
    { path: '/register', name: 'register', component: X('Register'), meta: { guest: true, layout: 'auth' } },
    { path: '/legal/:slug(terms|privacy)', name: 'legal', component: X('LegalPage'), meta: { public: true, layout: 'plain' } },

    // ---- Authenticated, exempt from the terms gate ----------------------
    { path: '/accept-terms', name: 'accept-terms', component: X('AcceptTerms'), meta: { auth: true, termsExempt: true, layout: 'plain' } },

    // ---- Student / parent (bilingual) -----------------------------------
    { path: '/student/pending', name: 'student.pending', component: S('Pending'), meta: { auth: true, role: 'student', layout: 'plain', allowInactive: true } },
    {
        path: '/student',
        meta: { auth: true, role: 'student', layout: 'student' },
        children: [
            { path: '', name: 'student.dashboard', component: S('Dashboard') },
            { path: 'courses', name: 'student.courses', component: S('Courses') },
            { path: 'books', name: 'student.books', component: S('Books') },
            { path: 'certificates', name: 'student.certificates', component: S('Certificates') },
            { path: 'payments', name: 'student.payments', component: S('Payments') },
            { path: 'profile', name: 'student.profile', component: S('Profile'), meta: { allowInactive: true } },
        ],
    },

    // ---- Teacher (English only; super-admin can use it too) -------------
    { path: '/teacher/locked', name: 'teacher.locked', component: T('Locked'), meta: { auth: true, role: 'staff', layout: 'plain', allowInactive: true } },
    {
        path: '/teacher',
        meta: { auth: true, role: 'staff', layout: 'staff' },
        children: [
            { path: '', name: 'teacher.students', component: T('Students') },
            { path: 'students/:id(\\d+)', name: 'teacher.student', component: T('StudentDetail'), props: true },
            { path: 'payments', name: 'teacher.payments', component: T('Payments') },
            { path: 'stats', name: 'teacher.stats', component: T('Stats') },
            { path: 'certificates', name: 'teacher.certificates', component: T('Certificates') },
            { path: 'courses', name: 'teacher.courses', component: T('Courses') },
            { path: 'books', name: 'teacher.books', component: T('Books') },
            { path: 'profile', name: 'teacher.profile', component: T('Profile'), meta: { allowInactive: true } },
        ],
    },

    // ---- Super-admin (English only) --------------------------------------
    {
        path: '/admin',
        meta: { auth: true, role: 'admin', layout: 'staff' },
        children: [
            { path: '', name: 'admin.overview', component: A('Overview') },
            { path: 'teachers', name: 'admin.teachers', component: A('Teachers') },
            { path: 'users', name: 'admin.users', component: A('Users') },
            { path: 'acceptances', name: 'admin.acceptances', component: A('Acceptances') },
        ],
    },

    { path: '/:pathMatch(.*)*', name: 'not-found', component: X('NotFound'), meta: { public: true, layout: 'plain' } },
];

const router = createRouter({
    history: createWebHistory(),
    routes,
    scrollBehavior: () => ({ top: 0 }),
});

router.beforeEach(async (to) => {
    // QR links carry ?teacher=CODE; keep it for the sign-up / waiting screen.
    if (typeof to.query.teacher === 'string') rememberCode(to.query.teacher);

    const auth = useAuthStore();
    if (!auth.loaded) await auth.fetchMe();

    // Language: every signed-in user (parent, teacher, admin) gets the
    // locale saved on their account; guests keep this device's choice.
    if (auth.isAuthenticated) {
        applyLocale(auth.user.locale || storedLocale(), { persist: true });
    } else {
        applyLocale(storedLocale(), { persist: false });
    }

    if (to.meta.public) return true;

    if (to.meta.guest) {
        return auth.isAuthenticated ? auth.homeRoute : true;
    }

    if (to.meta.auth && !auth.isAuthenticated) {
        return { name: 'login', query: { redirect: to.fullPath } };
    }

    // Legal gate (mirrors EnsureTermsAccepted).
    if (auth.termsOutdated && !to.meta.termsExempt) {
        return { name: 'accept-terms', query: { redirect: to.fullPath } };
    }
    if (to.name === 'accept-terms' && !auth.termsOutdated) return auth.homeRoute;

    // Role routing.
    const role = to.meta.role;
    if (role === 'student' && !auth.isStudent) return auth.homeRoute;
    if (role === 'staff' && !auth.isStaff) return auth.homeRoute;
    if (role === 'admin' && !auth.isAdmin) return auth.homeRoute;

    // Subscription screens (mirrors EnsureStudentSubscribed / EnsureTeacherSubscribed).
    if (!to.meta.allowInactive) {
        if (role === 'student' && !auth.studentActive) return { name: 'student.pending' };
        if (role === 'staff' && !auth.teacherActive) return { name: 'teacher.locked' };
    }
    if (to.name === 'student.pending' && auth.studentActive) return { name: 'student.dashboard' };
    if (to.name === 'teacher.locked' && auth.teacherActive) return { name: 'teacher.students' };

    return true;
});

// ---- Server-driven redirects (axios interceptor) ------------------------
onApiEvent('unauthenticated', () => {
    const auth = useAuthStore();
    auth.$reset();
    auth.loaded = true;
    const current = router.currentRoute.value;
    if (!current.meta.guest && !current.meta.public) router.push({ name: 'login' });
});
onApiEvent('termsOutdated', (outstanding) => {
    const auth = useAuthStore();
    auth.markOutstanding(outstanding);
    if (router.currentRoute.value.name !== 'accept-terms') {
        router.push({ name: 'accept-terms', query: { redirect: router.currentRoute.value.fullPath } });
    }
});
onApiEvent('studentBlocked', async () => {
    await useAuthStore().fetchMe();
    router.push({ name: 'student.pending' });
});
onApiEvent('teacherLocked', async () => {
    await useAuthStore().fetchMe();
    router.push({ name: 'teacher.locked' });
});

export default router;
