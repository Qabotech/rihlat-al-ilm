<script setup>
import { ref } from 'vue';
import api, { downloadUrl } from '../../lib/api';
import { formatDate } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';

const certs = ref(null);
async function load() {
    certs.value = (await api.get('/teacher/certificates')).data.certificates;
}
load();

async function remove(c) {
    if (!window.confirm(`Delete certificate ${c.number}?`)) return;
    await api.delete(`/teacher/certificates/${c.id}`);
    load();
}
</script>

<template>
    <h1 class="section-title">Certificates</h1>
    <p class="muted mb-4">Issue new certificates from a student's page. PDFs default to the parent's language and include the Terms reference line.</p>
    <Spinner v-if="!certs" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>No.</th><th>Child</th><th>Course · level</th><th>Language</th><th>Issued</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="c in certs" :key="c.id">
                        <td class="text-xs">{{ c.number }}</td>
                        <td><RouterLink :to="{ name: 'teacher.student', params: { id: c.student_id } }" class="font-semibold text-brand-600">{{ c.child_name }}</RouterLink></td>
                        <td>{{ c.course_title }} · L{{ c.level }}</td>
                        <td>{{ c.locale === 'ar' ? 'Arabic' : 'English' }}</td>
                        <td>{{ formatDate(c.issued_at) }}<div class="text-xs text-gray-400">{{ c.issued_by }}</div></td>
                        <td class="flex gap-2">
                            <a :href="downloadUrl(c.download_url)" class="btn-outline btn-sm" download><Icon name="download" :size="16" /> PDF</a>
                            <button class="btn-ghost btn-sm text-brick-500" @click="remove(c)" aria-label="Delete"><Icon name="trash" :size="16" /></button>
                        </td>
                    </tr>
                    <tr v-if="!certs.length"><td colspan="6" class="py-6 text-center text-gray-400">No certificates issued yet.</td></tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
