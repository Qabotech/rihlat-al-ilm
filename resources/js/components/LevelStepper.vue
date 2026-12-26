<script setup>
// Visual level track: completed / current / upcoming. Uses flex + logical
// order, so it reads right-to-left automatically under dir="rtl".
import { useI18n } from 'vue-i18n';
import Icon from './Icon.vue';

defineProps({ levels: { type: Array, default: () => [] } });
const { t } = useI18n();
</script>

<template>
    <ol class="flex flex-col gap-3 sm:flex-row sm:items-start sm:gap-0">
        <li v-for="(lvl, i) in levels" :key="lvl.level_number" class="relative flex items-center gap-3 sm:flex-1 sm:flex-col sm:text-center">
            <!-- connector line (towards the next step, in reading direction) -->
            <span v-if="i < levels.length - 1"
                  class="absolute hidden h-1 sm:block sm:top-6 sm:start-1/2 sm:w-full"
                  :class="lvl.state === 'completed' ? 'bg-brand-500' : 'bg-gray-200'" />
            <span v-if="i < levels.length - 1"
                  class="absolute start-6 top-12 h-3 w-1 sm:hidden"
                  :class="lvl.state === 'completed' ? 'bg-brand-500' : 'bg-gray-200'" />

            <span class="badge-icon relative z-10 border-4"
                  :class="{
                      'bg-brand-500 border-brand-100': lvl.state === 'completed',
                      'bg-gold-500 border-gold-100 text-brand-900 ring-4 ring-gold-300/50': lvl.state === 'current',
                      'bg-white border-gray-200 !text-gray-400': lvl.state === 'upcoming',
                  }">
                <Icon v-if="lvl.state === 'completed'" name="check" :size="20" />
                <span v-else class="font-bold">{{ lvl.level_number }}</span>
            </span>
            <span class="sm:mt-2 sm:px-1">
                <span class="block text-sm font-semibold" :class="lvl.state === 'upcoming' ? 'text-gray-500' : 'text-brand-800'">{{ lvl.title }}</span>
                <span class="block text-xs" :class="{ 'text-brand-500': lvl.state === 'completed', 'text-gold-700': lvl.state === 'current', 'text-gray-400': lvl.state === 'upcoming' }">
                    {{ t(`dashboard.${lvl.state}`) }}
                </span>
            </span>
        </li>
    </ol>
</template>
