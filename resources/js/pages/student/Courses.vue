<script setup>
// The teacher's courses. Courses the child takes are highlighted with their
// level in each, that level's price and how many of its sessions are done.
import { computed } from 'vue';
import { useI18n } from 'vue-i18n';
import { useFetch } from '../../lib/useFetch';
import { formatMoney } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';

const { t } = useI18n();
const { data, loading } = useFetch('/student/courses');

const enrolmentFor = (id) => (data.value?.enrollments || []).find((e) => e.course_id === id);
// The child's courses first, then the rest of the teacher's courses.
const courses = computed(() => [...(data.value?.courses || [])].sort((a, b) => Number(!!enrolmentFor(b.id)) - Number(!!enrolmentFor(a.id))));
const money = (v) => formatMoney(v, data.value?.currency || 'EUR');
const pct = (e) => Math.min(100, Math.round((e.sessions_at_level / e.min_sessions) * 100));
</script>

<template>
    <h1 class="section-title">{{ t('courses.title') }}</h1>
    <Spinner v-if="loading && !data" />
    <div v-else-if="data" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        <article v-for="c in courses" :key="c.id" class="card relative" :class="enrolmentFor(c.id) ? 'ring-4 ring-gold-400' : ''">
            <span v-if="enrolmentFor(c.id)" class="pill absolute end-5 top-5 bg-gold-500 text-brand-900">{{ t('courses.enrolled') }}</span>
            <span class="badge-icon mb-3" :class="enrolmentFor(c.id) ? 'bg-brand-500' : 'bg-ocean-500'"><Icon name="courses" /></span>
            <h2 class="text-lg font-bold text-brand-700">{{ c.title }}</h2>
            <p class="mt-1 text-sm text-gray-600">{{ c.description }}</p>

            <div v-if="enrolmentFor(c.id)" class="mt-3 rounded-2xl bg-brand-50 p-3 text-sm">
                <p class="font-bold text-brand-700">{{ t('courses.yourLevel', { n: enrolmentFor(c.id).current_level, title: enrolmentFor(c.id).level_title }) }}</p>
                <p v-if="enrolmentFor(c.id).price != null" class="text-brand-700">{{ t('courses.levelPrice', { price: money(enrolmentFor(c.id).price) }) }}</p>
                <template v-if="enrolmentFor(c.id).min_sessions">
                    <p class="mt-1 text-xs text-gray-600">{{ t('courses.sessionsProgress', { done: enrolmentFor(c.id).sessions_at_level, needed: enrolmentFor(c.id).min_sessions }) }}</p>
                    <div class="mt-1 h-2 overflow-hidden rounded-full bg-white"><div class="h-full rounded-full bg-brand-500" :style="{ width: pct(enrolmentFor(c.id)) + '%' }" /></div>
                </template>
            </div>

            <p class="mt-3 text-xs font-semibold text-gold-700">{{ t('courses.levels', { n: c.levels?.length || c.level_max }) }}</p>
            <ol class="mt-2 space-y-1 text-sm text-gray-600">
                <li v-for="l in c.levels" :key="l.id" class="flex flex-wrap gap-x-2" :class="enrolmentFor(c.id)?.current_level === l.level_number ? 'font-semibold text-brand-700' : ''">
                    <span class="font-bold text-brand-500">{{ l.level_number }}.</span> {{ l.title }}
                    <span v-if="l.price != null || l.min_sessions" class="ms-auto text-xs text-gray-500">
                        <template v-if="l.price != null">{{ money(l.price) }}</template><template v-if="l.price != null && l.min_sessions"> · </template><template v-if="l.min_sessions">{{ t('courses.minSessions', { n: l.min_sessions }) }}</template>
                    </span>
                </li>
            </ol>
        </article>
        <p v-if="!data.courses.length" class="muted">{{ t('courses.empty') }}</p>
    </div>
</template>
