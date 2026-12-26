<script setup>
// Parent portal chrome: green header with gold accents, desktop tabs, and a
// bottom tab bar on phones (thumb-friendly in a WebView). Bilingual + RTL.
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../stores/auth';
import Logo from '../components/Logo.vue';
import Icon from '../components/Icon.vue';
import LanguageSwitcher from '../components/LanguageSwitcher.vue';
import AppFooter from '../components/AppFooter.vue';
import TermsBanner from '../components/TermsBanner.vue';

const { t } = useI18n();
const auth = useAuthStore();
const router = useRouter();

const tabs = [
    { name: 'student.dashboard', icon: 'home', label: 'nav.dashboard' },
    { name: 'student.courses', icon: 'courses', label: 'nav.courses' },
    { name: 'student.books', icon: 'book', label: 'nav.books' },
    { name: 'student.certificates', icon: 'award', label: 'nav.certificates' },
    { name: 'student.profile', icon: 'user', label: 'nav.profile' },
];

async function logout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <div class="flex min-h-screen flex-col pb-20 md:pb-0">
        <header class="hero-surface sticky top-0 z-30 shadow-md">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-2 px-4 py-3">
                <RouterLink :to="{ name: 'student.dashboard' }" class="flex min-h-[44px] items-center gap-2 text-white">
                    <Logo :size="34" />
                    <span class="text-lg font-bold">{{ t('brand.name') }}</span>
                </RouterLink>
                <nav class="hidden items-center gap-1 md:flex">
                    <RouterLink v-for="tab in tabs" :key="tab.name" :to="{ name: tab.name }"
                                class="inline-flex min-h-[44px] items-center gap-1 rounded-full px-4 text-sm text-white/85 hover:text-gold-400"
                                active-class="!text-gold-500 bg-white/10" :exact-active-class="tab.name === 'student.dashboard' ? '!text-gold-500 bg-white/10' : ''">
                        <Icon :name="tab.icon" :size="16" /> {{ t(tab.label) }}
                    </RouterLink>
                </nav>
                <div class="flex items-center gap-2">
                    <LanguageSwitcher light />
                    <button type="button" class="btn-outline-light btn-sm hidden min-h-[44px] md:inline-flex" @click="logout">
                        <Icon name="logout" :size="16" /> {{ t('common.logout') }}
                    </button>
                </div>
            </div>
        </header>

        <TermsBanner />

        <main class="mx-auto w-full max-w-6xl flex-1 px-4 py-6">
            <RouterView />
        </main>

        <AppFooter />

        <!-- Bottom tab bar (phones) -->
        <nav class="fixed inset-x-0 bottom-0 z-30 grid grid-cols-5 border-t border-black/10 bg-white md:hidden" :aria-label="t('nav.menu')">
            <RouterLink v-for="tab in tabs" :key="tab.name" :to="{ name: tab.name }"
                        class="flex min-h-[60px] flex-col items-center justify-center gap-0.5 text-[11px] text-gray-500"
                        :exact-active-class="'!text-brand-500 font-bold'">
                <Icon :name="tab.icon" :size="22" />
                <span class="truncate px-1">{{ t(tab.label) }}</span>
            </RouterLink>
        </nav>
    </div>
</template>
