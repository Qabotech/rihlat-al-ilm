<script setup>
// Read-only view of the append-only legal_acceptances table.
import { ref } from 'vue';
import api from '../../lib/api';
import { formatDate } from '../../i18n';
import Spinner from '../../components/Spinner.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const rows = ref(null);
api.get('/admin/legal-acceptances').then(({ data }) => (rows.value = data.acceptances));
</script>

<template>
    <h1 class="section-title">{{ t('staff.overview.legalAudit') }}</h1>
    <p class="muted mb-4">{{ t('staff.audit.intro') }}</p>
    <Spinner v-if="!rows" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ t('staff.cols.when') }}</th><th>{{ t('staff.cols.user') }}</th><th>{{ t('staff.cols.document') }}</th><th>{{ t('staff.cols.language') }}</th><th>{{ t('staff.cols.ip') }}</th><th>{{ t('staff.cols.userAgent') }}</th></tr></thead>
                <tbody>
                    <tr v-for="r in rows" :key="r.id">
                        <td class="whitespace-nowrap">{{ formatDate(r.accepted_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</td>
                        <td><div class="font-semibold">{{ r.user?.name || t('staff.audit.deletedUser') }}</div><div class="text-xs text-gray-400">{{ r.user?.email }} · {{ r.user?.role ? t(`staff.common.roles.${r.user.role}`) : '' }}</div></td>
                        <td><code class="rounded bg-ocean-100 px-2 py-0.5 text-xs text-ocean-700">{{ r.document }}</code></td>
                        <td>{{ r.locale }}</td>
                        <td class="text-xs" dir="ltr">{{ r.ip_address }}</td>
                        <td class="max-w-[220px] truncate text-xs text-gray-500" dir="ltr" :title="r.user_agent">{{ r.user_agent }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
