<script setup>
// Super-admin dashboard: academy-wide numbers.
import { ref } from 'vue';
import api from '../../lib/api';
import { formatMoney } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const data = ref(null);
api.get('/admin/overview').then(({ data: d }) => (data.value = d));
</script>

<template>
    <section class="hero-surface mb-6 rounded-card p-6 text-white shadow-card">
        <h1 class="text-2xl font-bold text-gold-500">{{ t('staff.overview.title') }}</h1>
        <p class="text-white/80">{{ t('staff.overview.intro') }}</p>
    </section>
    <Spinner v-if="!data" />
    <div v-else class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card flex items-center gap-3"><span class="badge-icon bg-brand-500"><Icon name="wallet" /></span><div><p class="muted">{{ t('staff.stats.revenue') }}</p><p class="text-2xl font-bold text-brand-600">{{ formatMoney(data.totals.revenue, data.currency) }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-ocean-500"><Icon name="users" /></span><div><p class="muted">{{ t('staff.cols.students') }}</p><p class="text-2xl font-bold text-brand-600">{{ data.totals.students }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-gold-500 !text-brand-900"><Icon name="user" /></span><div><p class="muted">{{ t('staff.overview.teachersActive') }}</p><p class="text-2xl font-bold text-brand-600">{{ data.users.teacher || 0 }} <span class="text-base text-gray-400">({{ data.teachers_active }})</span></p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-brick-500"><Icon name="clock" /></span><div><p class="muted">{{ t('staff.overview.unconfirmedPayments') }}</p><p class="text-2xl font-bold text-brick-500">{{ formatMoney(data.totals.unconfirmed, data.currency) }}</p></div></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card"><p class="muted">{{ t('staff.overview.activeSubs') }}</p><p class="text-xl font-bold text-brand-600">{{ data.totals.active }}</p></div>
            <div class="card"><p class="muted">{{ t('status.pending') }}</p><p class="text-xl font-bold text-gold-700">{{ data.totals.pending }}</p></div>
            <div class="card"><p class="muted">{{ t('status.expired') }}</p><p class="text-xl font-bold text-brick-500">{{ data.totals.expired }}</p></div>
            <div class="card"><p class="muted">{{ t('staff.overview.unassigned') }}</p><p class="text-xl font-bold text-ocean-500">{{ data.unassigned_students }}</p></div>
        </div>
        <div class="grid gap-4 sm:grid-cols-3">
            <RouterLink :to="{ name: 'admin.teachers' }" class="card flex items-center justify-between hover:ring-2 hover:ring-gold-400"><span class="font-bold text-brand-600">{{ t('staff.overview.manageTeachers') }}</span><Icon name="chevron" class="rtl:rotate-180" /></RouterLink>
            <RouterLink :to="{ name: 'teacher.students' }" class="card flex items-center justify-between hover:ring-2 hover:ring-gold-400"><span class="font-bold text-brand-600">{{ t('staff.nav.allStudents') }}</span><Icon name="chevron" class="rtl:rotate-180" /></RouterLink>
            <RouterLink :to="{ name: 'admin.acceptances' }" class="card flex items-center justify-between hover:ring-2 hover:ring-gold-400"><span class="font-bold text-brand-600">{{ t('staff.overview.legalAudit') }}</span><Icon name="chevron" class="rtl:rotate-180" /></RouterLink>
        </div>
    </div>
</template>
