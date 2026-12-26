<script setup>
// Minimal chrome for AcceptTerms / Pending / Locked / legal pages.
import { computed } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../stores/auth';
import Logo from '../components/Logo.vue';
import LanguageSwitcher from '../components/LanguageSwitcher.vue';
import AppFooter from '../components/AppFooter.vue';
import Icon from '../components/Icon.vue';

const { t } = useI18n();
const auth = useAuthStore();
const router = useRouter();
const staff = computed(() => auth.isStaff);

async function logout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <div class="flex min-h-screen flex-col">
        <header class="hero-surface">
            <div class="mx-auto flex max-w-4xl items-center justify-between gap-2 px-4 py-3">
                <RouterLink :to="auth.isAuthenticated ? auth.homeRoute : { name: 'login' }" class="flex min-h-[44px] items-center gap-2 text-white">
                    <Logo :size="32" />
                    <span class="font-bold">{{ staff ? 'Rihlat Al-Ilm' : t('brand.name') }}</span>
                </RouterLink>
                <div class="flex items-center gap-2">
                    <LanguageSwitcher v-if="!staff" light />
                    <button v-if="auth.isAuthenticated" type="button" class="btn-outline-light btn-sm min-h-[44px]" @click="logout">
                        <Icon name="logout" :size="16" />
                        <span class="hidden sm:inline">{{ staff ? 'Sign out' : t('common.logout') }}</span>
                    </button>
                </div>
            </div>
        </header>
        <main class="mx-auto w-full max-w-4xl flex-1 px-4 py-6">
            <slot />
        </main>
        <AppFooter :staff="staff" />
    </div>
</template>
