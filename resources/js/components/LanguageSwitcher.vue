<script setup>
// AR ⇄ EN toggle. Saves to localStorage and, for any signed-in user, to users.locale.
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../stores/auth';
import Icon from './Icon.vue';

const props = defineProps({ light: { type: Boolean, default: false } });
const { t, locale } = useI18n();
const auth = useAuthStore();

function toggle() {
    auth.saveLocale(locale.value === 'ar' ? 'en' : 'ar');
}
</script>

<template>
    <button type="button" @click="toggle"
            :class="['btn btn-sm min-h-[44px] border-2', props.light ? 'border-gold-500 text-gold-500 hover:bg-white/10' : 'border-brand-500 text-brand-600 hover:bg-brand-50']"
            :aria-label="t('common.language')">
        <Icon name="globe" :size="18" />
        <span :lang="locale === 'ar' ? 'en' : 'ar'">{{ t('common.switchTo') }}</span>
    </button>
</template>
