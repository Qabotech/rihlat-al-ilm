<script setup>
import { useI18n } from 'vue-i18n';

const props = defineProps({ status: { type: String, default: 'pending' }, english: { type: Boolean, default: false } });
const { t } = useI18n();
const labels = { active: 'Active', pending: 'Pending', expired: 'Expired', inactive: 'Inactive' };
</script>

<template>
    <span :class="`pill-${props.status}`">{{ props.english ? labels[props.status] ?? props.status : t(`status.${props.status}`) }}</span>
</template>
