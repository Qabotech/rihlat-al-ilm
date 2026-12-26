<script setup>
// Simple dialog (no window.open / popups — safe inside WebViews).
// Closes only from the ✕ button: a stray click on the backdrop must not lose a half-filled form.
defineProps({ open: Boolean, title: String });
const emit = defineEmits(['close']);
</script>

<template>
    <Teleport to="body">
        <div v-if="open" class="fixed inset-0 z-50 flex items-end justify-center bg-black/40 sm:items-center">
            <div class="max-h-[92vh] w-full overflow-y-auto rounded-t-card bg-white p-5 shadow-card sm:max-w-lg sm:rounded-card sm:p-6" role="dialog" aria-modal="true">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="text-lg font-bold text-brand-600">{{ title }}</h2>
                    <button type="button" class="btn-ghost btn-sm min-h-[44px] min-w-[44px] px-2" @click="emit('close')" aria-label="Close">✕</button>
                </div>
                <slot />
            </div>
        </div>
    </Teleport>
</template>
