<script setup>
// Full legal document in the reader's language (rendered from Markdown on
// the server; never hardcoded in Vue). Staff always see English.
import { computed, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { useI18n } from 'vue-i18n';
import api from '../../lib/api';
import { formatDate } from '../../i18n';
import { useAuthStore } from '../../stores/auth';
import Spinner from '../../components/Spinner.vue';

const { t, locale } = useI18n();
const route = useRoute();
const auth = useAuthStore();
const doc = ref(null);
const loading = ref(true);

async function load() {
    loading.value = true;
    try {
        doc.value = (await api.get(`/legal/${route.params.slug}`, { params: { locale: locale.value } })).data;
    } finally {
        loading.value = false;
    }
}
watch(() => [route.params.slug, locale.value], load, { immediate: true });

const dir = computed(() => (doc.value?.locale === 'ar' ? 'rtl' : 'ltr'));
</script>

<template>
    <Spinner v-if="loading" />
    <article v-else-if="doc" class="card" :dir="dir" :lang="doc.locale">
        <div class="mb-4 flex flex-wrap items-center gap-2 text-xs text-gray-500">
            <span class="pill bg-ocean-100 text-ocean-700" dir="ltr">{{ doc.tag }}</span>
            <span>{{ formatDate(doc.published_at) }}</span>
        </div>
        <div class="legal-prose" v-html="doc.html" />
        <p class="mt-6 border-t pt-4 text-xs text-gray-400">{{ auth.isStaff ? 'Draft documents — to be reviewed by legal counsel before production use.' : t('legal.notLegalAdvice') }}</p>
    </article>
</template>
