<script setup>
import { useAuthStore } from '../../stores/auth';
import { formatDate } from '../../i18n';
import StatusPill from '../../components/StatusPill.vue';

const auth = useAuthStore();
const docs = [
    { slug: 'terms', label: 'Terms of Service' },
    { slug: 'privacy', label: 'Privacy Policy' },
];
</script>

<template>
    <h1 class="section-title">Profile</h1>
    <div class="grid gap-5 md:grid-cols-2">
        <section class="card">
            <h2 class="card-title">Account</h2>
            <p class="font-semibold">{{ auth.user?.name }}</p>
            <p class="muted">{{ auth.user?.email }}</p>
            <p class="mt-2 text-sm">Role: <b class="capitalize">{{ auth.user?.role }}</b></p>
            <p class="mt-2 text-xs text-gray-400">The staff panel is English only.</p>
        </section>
        <section v-if="auth.isTeacher" class="card">
            <h2 class="card-title">Teacher subscription</h2>
            <StatusPill :status="auth.teacher?.subscription_status || 'inactive'" english />
            <p v-if="auth.teacher?.subscription_expires_at" class="muted mt-2">Valid until {{ formatDate(auth.teacher.subscription_expires_at) }}</p>
        </section>
        <section class="card md:col-span-2">
            <h2 class="card-title">Legal documents</h2>
            <ul class="space-y-2 text-sm">
                <li v-for="d in docs" :key="d.slug" class="flex flex-wrap justify-between gap-2">
                    <RouterLink :to="{ name: 'legal', params: { slug: d.slug } }" class="font-semibold text-brand-600 underline decoration-gold-500">{{ d.label }}</RouterLink>
                    <span v-if="auth.acceptanceFor(d.slug)" class="text-gray-600">Accepted on {{ formatDate(auth.acceptanceFor(d.slug).accepted_at) }} — version {{ auth.acceptanceFor(d.slug).version }}</span>
                    <span v-else class="text-brick-500">Not accepted yet</span>
                </li>
            </ul>
        </section>
    </div>
</template>
