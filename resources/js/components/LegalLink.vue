<script setup>
// In-app link to a legal document (no popup; opens the in-app reader route).
defineProps({ slug: String, label: String });
</script>

<template>
    <RouterLink :to="{ name: 'legal', params: { slug } }" class="font-semibold text-brand-600 underline decoration-gold-500 underline-offset-4 hover:text-brand-700">
        {{ label }}
    </RouterLink>
</template>
