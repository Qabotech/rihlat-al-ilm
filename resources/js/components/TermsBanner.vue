<script setup>
// Non-blocking banner shown while a scheduled (upcoming) version of the
// Terms/Privacy has not been accepted yet. Outdated CURRENT versions are
// handled by the blocking gate instead.
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../stores/auth';

defineProps({ staff: { type: Boolean, default: false } });
const { t } = useI18n();
const auth = useAuthStore();
const show = computed(() => Object.keys(auth.legal?.upcoming || {}).length > 0);
</script>

<template>
    <div v-if="show" class="bg-gold-100 text-gold-700" role="status">
        <div class="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-2 text-sm">
            <span>{{ staff ? 'Our Terms have been updated — please review.' : t('legal.bannerUpdated') }}</span>
            <RouterLink :to="{ name: 'accept-terms', query: { upcoming: 1 } }" class="btn-outline btn-sm">
                {{ staff ? 'Review' : t('legal.review') }}
            </RouterLink>
        </div>
    </div>
</template>
