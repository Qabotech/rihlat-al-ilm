<script setup>
import { useI18n } from 'vue-i18n';
import { useFetch } from '../../lib/useFetch';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';

const { t } = useI18n();
const { data, loading } = useFetch('/student/courses');
</script>

<template>
    <h1 class="section-title">{{ t('courses.title') }}</h1>
    <Spinner v-if="loading && !data" />
    <div v-else-if="data" class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        <article v-for="c in data.courses" :key="c.id" class="card relative"
                 :class="c.id === data.enrolled_course_id ? 'ring-4 ring-gold-400' : ''">
            <span v-if="c.id === data.enrolled_course_id" class="pill absolute end-5 top-5 bg-gold-500 text-brand-900">{{ t('courses.enrolled') }}</span>
            <span class="badge-icon mb-3" :class="c.id === data.enrolled_course_id ? 'bg-brand-500' : 'bg-ocean-500'"><Icon name="courses" /></span>
            <h2 class="text-lg font-bold text-brand-700">{{ c.title }}</h2>
            <p class="mt-1 text-sm text-gray-600">{{ c.description }}</p>
            <p class="mt-3 text-xs font-semibold text-gold-700">{{ t('courses.levels', { n: c.levels?.length || c.level_max }) }}</p>
            <ol class="mt-2 space-y-1 text-sm text-gray-600">
                <li v-for="l in c.levels" :key="l.id" class="flex gap-2">
                    <span class="font-bold text-brand-500">{{ l.level_number }}.</span> {{ l.title }}
                </li>
            </ol>
        </article>
        <p v-if="!data.courses.length" class="muted">{{ t('courses.empty') }}</p>
    </div>
</template>
