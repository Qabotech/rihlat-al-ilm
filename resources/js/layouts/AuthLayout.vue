<script setup>
// ULI hero: deep green surface, gold title, tagline, centered card.
import { useI18n } from 'vue-i18n';
import Logo from '../components/Logo.vue';
import LanguageSwitcher from '../components/LanguageSwitcher.vue';

const { t, locale } = useI18n();
</script>

<template>
    <div class="hero-surface flex min-h-screen flex-col">
        <header class="flex items-center justify-between px-4 py-4 sm:px-8">
            <div class="flex items-center gap-2 text-white">
                <Logo :size="36" />
                <span class="text-lg font-bold">{{ t('brand.name') }}</span>
            </div>
            <LanguageSwitcher light />
        </header>
        <main class="flex flex-1 flex-col items-center justify-center px-4 pb-10">
            <div class="mb-6 text-center">
                <Logo :size="72" class="mx-auto mb-3" />
                <h1 class="text-3xl font-bold text-gold-500 sm:text-4xl">{{ t('brand.name') }}</h1>
                <p class="mt-1 text-base text-gold-100/90">{{ t('brand.tagline') }}</p>
            </div>
            <div class="w-full max-w-md">
                <slot />
            </div>
        </main>
        <footer class="flex flex-wrap justify-center gap-4 pb-6 text-sm">
            <RouterLink :to="{ name: 'legal', params: { slug: 'terms' } }" class="inline-flex min-h-[44px] items-center text-gold-400">{{ t('legal.terms') }}</RouterLink>
            <RouterLink :to="{ name: 'legal', params: { slug: 'privacy' } }" class="inline-flex min-h-[44px] items-center text-gold-400">{{ t('legal.privacy') }}</RouterLink>
            <a :href="`/guide/parent?lang=${locale}`" class="inline-flex min-h-[44px] items-center text-gold-400">{{ t('footer.guide') }}</a>
            <a :href="`/guide/teacher?lang=${locale}`" class="inline-flex min-h-[44px] items-center text-gold-400">{{ t('footer.teacherGuide') }}</a>
        </footer>
    </div>
</template>
