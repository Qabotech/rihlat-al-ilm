<script setup>
import { useI18n } from 'vue-i18n';
import { useFetch } from '../../lib/useFetch';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';

const { t } = useI18n();
const { data, loading } = useFetch('/student/books');
</script>

<template>
    <h1 class="section-title">{{ t('books.title') }}</h1>
    <Spinner v-if="loading && !data" />
    <div v-else-if="data" class="space-y-8">
        <section>
            <h2 class="mb-3 text-lg font-bold text-brick-500">{{ t('books.requiredTitle') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article v-for="b in data.required" :key="b.id" class="card flex gap-4">
                    <span class="badge-icon bg-brick-500"><Icon name="book" /></span>
                    <div class="min-w-0">
                        <h3 class="font-bold text-brand-800">{{ b.title }}</h3>
                        <p v-if="b.author" class="muted">{{ t('books.by', { author: b.author }) }}</p>
                        <p class="mt-1 text-xs"><span class="pill bg-brick-100 text-brick-700">{{ t('common.required') }}</span>
                            <span v-if="b.level" class="ms-2 text-gray-500">{{ t('common.level', { n: b.level }) }}</span></p>
                        <a v-if="b.link_url" :href="b.link_url" target="_blank" rel="noopener noreferrer" class="btn-outline btn-sm mt-3"><Icon name="link" :size="16" /> {{ t('books.open') }}</a>
                    </div>
                </article>
            </div>
            <p v-if="!data.required.length" class="muted">{{ t('books.emptyRequired') }}</p>
        </section>
        <section>
            <h2 class="mb-3 text-lg font-bold text-ocean-500">{{ t('books.libraryTitle') }}</h2>
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                <article v-for="b in data.library" :key="b.id" class="card flex gap-4">
                    <span class="badge-icon bg-ocean-500"><Icon name="book" /></span>
                    <div class="min-w-0">
                        <h3 class="font-bold text-brand-800">{{ b.title }}</h3>
                        <p v-if="b.author" class="muted">{{ t('books.by', { author: b.author }) }}</p>
                        <p class="mt-1 text-xs text-gray-500">
                            <span v-if="b.course_title">{{ b.course_title }}</span>
                            <span v-if="b.level" class="ms-2">{{ t('common.level', { n: b.level }) }}</span>
                        </p>
                        <a v-if="b.link_url" :href="b.link_url" target="_blank" rel="noopener noreferrer" class="btn-outline btn-sm mt-3"><Icon name="link" :size="16" /> {{ t('books.open') }}</a>
                    </div>
                </article>
            </div>
            <p v-if="!data.library.length" class="muted">{{ t('books.emptyLibrary') }}</p>
        </section>
    </div>
</template>
