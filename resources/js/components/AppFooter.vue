<script setup>
// ULI-style green footer with gold Terms & Privacy links (all roles).
import { useI18n } from 'vue-i18n';
import Logo from './Logo.vue';

defineProps({ staff: { type: Boolean, default: false } });
const { t } = useI18n();
const year = new Date().getFullYear();
</script>

<template>
    <footer class="mt-12 bg-brand-500 text-white">
        <div class="mx-auto flex max-w-6xl flex-col items-center gap-3 px-4 py-6 text-sm sm:flex-row sm:justify-between">
            <div class="flex items-center gap-2">
                <Logo :size="28" />
                <span class="font-semibold">{{ staff ? 'Rihlat Al-Ilm' : t('brand.name') }}</span>
                <span class="text-white/70">· rihlat-al-ilm.com</span>
            </div>
            <nav class="flex flex-wrap items-center justify-center gap-4">
                <RouterLink :to="{ name: 'legal', params: { slug: 'terms' } }" class="inline-flex min-h-[44px] items-center text-gold-400 hover:text-gold-300">
                    {{ staff ? 'Terms of Service' : t('legal.terms') }}
                </RouterLink>
                <RouterLink :to="{ name: 'legal', params: { slug: 'privacy' } }" class="inline-flex min-h-[44px] items-center text-gold-400 hover:text-gold-300">
                    {{ staff ? 'Privacy Policy' : t('legal.privacy') }}
                </RouterLink>
                <!-- Server-rendered help guide (plain link, not a SPA route) -->
                <a :href="staff ? '/guide/teacher' : '/guide/parent'" class="inline-flex min-h-[44px] items-center text-gold-400 hover:text-gold-300">
                    {{ staff ? 'Teachers\' guide' : t('footer.guide') }}
                </a>
                <span class="text-white/70">{{ staff ? `© ${year} Rihlat Al-Ilm` : t('footer.rights', { year }) }}</span>
            </nav>
        </div>
    </footer>
</template>
