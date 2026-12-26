<script setup>
// Each certificate links directly to an authenticated PDF route (no popups:
// works in a WebView; the native shell intercepts the download).
import { useI18n } from 'vue-i18n';
import { useFetch } from '../../lib/useFetch';
import { downloadUrl } from '../../lib/api';
import { formatDate } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';

const { t } = useI18n();
const { data, loading } = useFetch('/student/certificates');
</script>

<template>
    <h1 class="section-title">{{ t('certificates.title') }}</h1>
    <Spinner v-if="loading && !data" />
    <div v-else-if="data">
        <div class="grid gap-5 sm:grid-cols-2">
            <article v-for="c in data.certificates" :key="c.id" class="card">
                <div class="flex items-start gap-4">
                    <span class="badge-icon bg-gold-500 !text-brand-900"><Icon name="award" /></span>
                    <div class="min-w-0 flex-1">
                        <h2 class="font-bold text-brand-700">{{ c.course_title }} — {{ t('common.level', { n: c.level }) }}</h2>
                        <p class="muted">{{ t('certificates.issuedOn', { date: formatDate(c.issued_at) }) }}</p>
                        <p class="text-xs text-gray-400" dir="ltr">{{ c.number }}</p>
                    </div>
                </div>
                <a :href="downloadUrl(c.download_url)" class="btn-primary mt-4 w-full" download>
                    <Icon name="download" :size="18" /> {{ t('certificates.download') }}
                </a>
            </article>
        </div>
        <div v-if="!data.certificates.length" class="card text-center">
            <span class="badge-icon mx-auto mb-3 bg-gold-500 !text-brand-900"><Icon name="award" /></span>
            <p class="muted">{{ t('certificates.empty') }}</p>
        </div>
    </div>
</template>
