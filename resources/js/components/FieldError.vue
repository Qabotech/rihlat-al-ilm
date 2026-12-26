<script setup>
defineProps({ errors: { type: Object, default: () => ({}) }, field: String });
</script>

<template>
    <p v-if="errors?.[field]" class="input-error">{{ errors[field][0] }}</p>
</template>
