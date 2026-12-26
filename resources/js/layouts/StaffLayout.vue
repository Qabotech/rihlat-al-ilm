<script setup>
// Teacher / super-admin chrome. ENGLISH ONLY — no language switcher.
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../stores/auth';
import Logo from '../components/Logo.vue';
import Icon from '../components/Icon.vue';
import AppFooter from '../components/AppFooter.vue';
import TermsBanner from '../components/TermsBanner.vue';

const auth = useAuthStore();
const router = useRouter();
const open = ref(false);

const links = computed(() => [
    ...(auth.isAdmin ? [
        { section: 'Academy' },
        { name: 'admin.overview', icon: 'chart', label: 'Overview' },
        { name: 'admin.teachers', icon: 'users', label: 'Teachers' },
        { name: 'admin.users', icon: 'user', label: 'All users' },
        { name: 'admin.acceptances', icon: 'shield', label: 'Legal audit' },
        { section: 'Teaching' },
    ] : []),
    { name: 'teacher.students', icon: 'users', label: auth.isAdmin ? 'All students' : 'My students' },
    { name: 'teacher.payments', icon: 'wallet', label: 'Payments' },
    { name: 'teacher.stats', icon: 'chart', label: 'Stats' },
    { name: 'teacher.certificates', icon: 'award', label: 'Certificates' },
    { name: 'teacher.courses', icon: 'courses', label: 'Courses' },
    { name: 'teacher.books', icon: 'book', label: 'Books' },
    { name: 'teacher.profile', icon: 'user', label: 'Profile' },
]);

async function logout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <div class="flex min-h-screen flex-col" lang="en" dir="ltr">
        <header class="hero-surface sticky top-0 z-30 shadow-md">
            <div class="mx-auto flex max-w-7xl items-center justify-between gap-2 px-4 py-3">
                <div class="flex items-center gap-2">
                    <button type="button" class="btn-ghost btn-sm min-h-[44px] min-w-[44px] px-2 text-white lg:hidden" @click="open = !open" aria-label="Menu">
                        <Icon :name="open ? 'x' : 'menu'" />
                    </button>
                    <RouterLink :to="auth.homeRoute" class="flex min-h-[44px] items-center gap-2 text-white">
                        <Logo :size="32" />
                        <span class="font-bold">Rihlat Al-Ilm</span>
                        <span class="pill bg-gold-500 text-brand-900">{{ auth.isAdmin ? 'Admin' : 'Teacher' }}</span>
                    </RouterLink>
                </div>
                <div class="flex items-center gap-3">
                    <span class="hidden text-sm text-white/80 sm:inline">{{ auth.user?.name }}</span>
                    <button type="button" class="btn-outline-light btn-sm min-h-[44px]" @click="logout">
                        <Icon name="logout" :size="16" /> <span class="hidden sm:inline">Sign out</span>
                    </button>
                </div>
            </div>
        </header>

        <TermsBanner staff />

        <div class="mx-auto flex w-full max-w-7xl flex-1 gap-6 px-4 py-6">
            <aside :class="['fixed inset-y-0 start-0 z-40 w-64 overflow-y-auto bg-white p-4 shadow-card transition-transform lg:static lg:z-auto lg:block lg:translate-x-0 lg:rounded-card lg:shadow-none lg:bg-transparent lg:p-0',
                            open ? 'translate-x-0' : '-translate-x-full']">
                <nav class="flex flex-col gap-1" @click="open = false">
                    <template v-for="(l, i) in links" :key="l.name || `s${i}`">
                        <p v-if="l.section" class="mt-3 px-4 text-xs font-bold uppercase tracking-wide text-gray-400">{{ l.section }}</p>
                        <RouterLink v-else :to="{ name: l.name }"
                                    class="flex min-h-[44px] items-center gap-3 rounded-full px-4 text-sm font-semibold text-gray-600 hover:bg-brand-50 hover:text-brand-600"
                                    exact-active-class="!bg-brand-500 !text-white">
                            <Icon :name="l.icon" :size="18" /> {{ l.label }}
                        </RouterLink>
                    </template>
                </nav>
            </aside>
            <div v-if="open" class="fixed inset-0 z-30 bg-black/30 lg:hidden" @click="open = false" />

            <main class="min-w-0 flex-1">
                <RouterView />
            </main>
        </div>

        <AppFooter staff />
    </div>
</template>
