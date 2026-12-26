<script setup>
import { ref } from 'vue';
import api, { downloadUrl } from '../../lib/api';
import { formatDate } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const langName = (x) => (x === 'ar' ? t('staff.common.arabic') : t('staff.common.english'));
const certs = ref(null);
async function load() {
    certs.value = (await api.get('/teacher/certificates')).data.certificates;
}
load();

async function remove(c) {
    if (!window.confirm(t('staff.certs.deleteConfirm', { number: c.number }))) return;
    await api.delete(`/teacher/certificates/${c.id}`);
    load();
}
</script>

<template>
    <h1 class="section-title">{{ t('staff.nav.certificates') }}</h1>
    <p class="muted mb-4">{{ t('staff.certs.intro') }}</p>
    <Spinner v-if="!certs" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ t('staff.cols.number') }}</th><th>{{ t('staff.cols.child') }}</th><th>{{ t('staff.cols.courseLevel') }}</th><th>{{ t('staff.cols.language') }}</th><th>{{ t('staff.cols.issued') }}</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="c in certs" :key="c.id">
                        <td class="text-xs" dir="ltr">{{ c.number }}</td>
                        <td><RouterLink :to="{ name: 'teacher.student', params: { id: c.student_id } }" class="font-semibold text-brand-600">{{ c.child_name }}</RouterLink></td>
                        <td>{{ c.course_title }} · {{ t('staff.common.levelShort', { n: c.level }) }}</td>
                        <td>{{ langName(c.locale) }}</td>
                        <td>{{ formatDate(c.issued_at) }}<div class="text-xs text-gray-400">{{ c.issued_by }}</div></td>
                        <td class="flex gap-2">
                            <a :href="downloadUrl(c.download_url)" class="btn-outline btn-sm" download><Icon name="download" :size="16" /> PDF</a>
                            <button class="btn-ghost btn-sm text-brick-500" @click="remove(c)" :aria-label="t('staff.common.delete')"><Icon name="trash" :size="16" /></button>
                        </td>
                    </tr>
                    <tr v-if="!certs.length"><td colspan="6" class="py-6 text-center text-gray-400">{{ t('staff.certs.empty') }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
