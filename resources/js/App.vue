<script setup>
// Root: picks the layout from the matched route's meta.layout.
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import AuthLayout from './layouts/AuthLayout.vue';
import PlainLayout from './layouts/PlainLayout.vue';
import StudentLayout from './layouts/StudentLayout.vue';
import StaffLayout from './layouts/StaffLayout.vue';

const route = useRoute();
const layouts = { auth: AuthLayout, plain: PlainLayout, student: StudentLayout, staff: StaffLayout };
const layout = computed(() => layouts[route.meta.layout] || PlainLayout);
</script>

<template>
    <component :is="layout" v-if="route.matched.length">
        <RouterView v-if="['auth', 'plain'].includes(route.meta.layout)" />
    </component>
</template>
