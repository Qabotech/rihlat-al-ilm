<script setup>
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../../stores/auth';

const { t } = useI18n();
const auth = useAuthStore();
</script>

<template>
    <div class="card text-center">
        <p class="text-6xl font-bold text-gold-500">404</p>
        <p class="my-3 text-lg text-brand-700">{{ t('errors.notFound') }}</p>
        <RouterLink :to="auth.homeRoute" class="btn-primary">{{ t('errors.goHome') }}</RouterLink>
    </div>
</template>
