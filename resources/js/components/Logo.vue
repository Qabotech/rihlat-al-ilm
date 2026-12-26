<script setup>
// Brand mark: open book in a gold-ringed green circle (ULI-style emblem).
defineProps({ size: { type: Number, default: 40 } });
</script>

<template>
    <svg :width="size" :height="size" viewBox="0 0 64 64" aria-hidden="true">
        <circle cx="32" cy="32" r="30" fill="#38783a" stroke="#f3b603" stroke-width="3" />
        <path d="M14 22c6-3 12-3 18 1v22c-6-4-12-4-18-1z" fill="#f3b603" />
        <path d="M50 22c-6-3-12-3-18 1v22c6-4 12-4 18-1z" fill="#fdefbf" />
        <circle cx="32" cy="15" r="3" fill="#f3b603" />
    </svg>
</template>
