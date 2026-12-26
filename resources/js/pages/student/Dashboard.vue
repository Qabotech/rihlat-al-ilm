<script setup>
// Level track stepper, sessions (total + per course + dated list), subscription.
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../../stores/auth';
import { useFetch } from '../../lib/useFetch';
import { formatDate } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';
import LevelStepper from '../../components/LevelStepper.vue';
import StatusPill from '../../components/StatusPill.vue';

const { t } = useI18n();
const auth = useAuthStore();
const { data, loading, error, reload } = useFetch('/student/dashboard');
</script>

<template>
    <Spinner v-if="loading && !data" />
    <div v-else-if="error" class="card text-center">
        <p class="text-brick-500">{{ error }}</p>
        <button class="btn-outline mt-3" @click="reload">{{ t('common.retry') }}</button>
    </div>
    <div v-else-if="data" class="space-y-6">
        <!-- Greeting hero (ULI style) -->
        <section class="hero-surface rounded-card p-6 text-white shadow-card">
            <p class="text-sm text-gold-100/90">{{ t('dashboard.hello', { name: auth.user?.name }) }}</p>
            <h1 class="mt-1 text-2xl font-bold text-gold-500 sm:text-3xl">{{ t('dashboard.childProgress', { child: data.child_name }) }}</h1>
            <p v-if="data.course" class="mt-1 text-white/85">{{ data.course.title }}</p>
            <div class="mt-4 flex flex-wrap gap-3 text-sm">
                <span class="rounded-full border border-gold-500 px-4 py-1 text-gold-400">{{ t('dashboard.currentLevel') }}: <b class="text-gold-400">{{ data.current_level }}</b></span>
                <span v-if="data.teacher_name" class="rounded-full border border-white/30 px-4 py-1">{{ t('dashboard.teacher') }}: {{ data.teacher_name }}</span>
            </div>
        </section>

        <!-- Level track -->
        <section class="card">
            <h2 class="card-title">{{ t('dashboard.levelTrack') }}</h2>
            <LevelStepper v-if="data.level_track.length" :levels="data.level_track" />
            <p v-else class="muted">{{ t('dashboard.noCourse') }}</p>
        </section>

        <div class="grid gap-6 md:grid-cols-3">
            <!-- Sessions count -->
            <section class="card flex items-center gap-4">
                <span class="badge-icon bg-brand-500"><Icon name="calendar" /></span>
                <div>
                    <p class="muted">{{ t('dashboard.sessionsAttended') }}</p>
                    <p class="text-3xl font-bold text-brand-600">{{ data.sessions.total }}</p>
                </div>
            </section>

            <!-- Per course -->
            <section class="card">
                <h2 class="mb-2 text-sm font-bold text-gray-500">{{ t('dashboard.perCourse') }}</h2>
                <ul class="space-y-1 text-sm">
                    <li v-for="c in data.sessions.per_course" :key="c.course_id" class="flex justify-between gap-2">
                        <span>{{ c.course_title }}</span><b class="text-brand-600">{{ c.count }}</b>
                    </li>
                    <li v-if="!data.sessions.per_course.length" class="muted">{{ t('dashboard.noSessions') }}</li>
                </ul>
            </section>

            <!-- Subscription -->
            <section class="card">
                <div class="mb-2 flex items-center justify-between gap-2">
                    <h2 class="text-sm font-bold text-gray-500">{{ t('dashboard.subscription') }}</h2>
                    <StatusPill v-if="data.subscription" :status="data.subscription.status" />
                </div>
                <p v-if="data.subscription?.end_at" class="font-semibold text-brand-700">{{ t('dashboard.expiresOn', { date: formatDate(data.subscription.end_at) }) }}</p>
                <p v-if="data.subscription?.start_at" class="muted">{{ t('dashboard.startedOn', { date: formatDate(data.subscription.start_at) }) }}</p>
                <RouterLink :to="{ name: 'student.payments' }" class="btn-ghost btn-sm mt-2 px-0">
                    {{ t('nav.payments') }} <Icon name="chevron" :size="16" />
                </RouterLink>
            </section>
        </div>

        <!-- Dated sessions list -->
        <section class="card">
            <h2 class="card-title">{{ t('dashboard.recentSessions') }}</h2>
            <ul v-if="data.sessions.list.length" class="divide-y divide-gray-100">
                <li v-for="s in data.sessions.list" :key="s.id" class="flex items-start gap-3 py-3">
                    <span class="badge-icon h-10 w-10 bg-ocean-500 text-sm font-bold">{{ s.session_number }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-brand-800">{{ t('dashboard.session', { n: s.session_number }) }} · {{ s.course_title }}</p>
                        <p class="muted">{{ formatDate(s.held_at, { weekday: 'long', year: 'numeric', month: 'long', day: 'numeric' }) }}</p>
                        <p v-if="s.notes" class="mt-1 text-sm text-gray-600">{{ s.notes }}</p>
                    </div>
                </li>
            </ul>
            <p v-else class="muted">{{ t('dashboard.noSessions') }}</p>
        </section>
    </div>
</template>
