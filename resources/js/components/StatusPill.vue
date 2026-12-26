<script setup>
import { useI18n } from 'vue-i18n';

const props = defineProps({ status: { type: String, default: 'pending' } });
const { t } = useI18n();
</script>

<template>
    <span :class="`pill-${props.status}`">{{ t(`status.${props.status}`) }}</span>
</template>
