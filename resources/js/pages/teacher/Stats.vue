<script setup>
// Per-student and aggregate stats: revenue, active vs pending, level distribution.
import { computed, ref } from 'vue';
import api from '../../lib/api';
import { useAuthStore } from '../../stores/auth';
import { formatMoney } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';
import StatusPill from '../../components/StatusPill.vue';

const auth = useAuthStore();
const data = ref(null);
const teachers = ref([]);
const teacherId = ref('');

async function load() {
    data.value = (await api.get('/teacher/stats', { params: teacherId.value ? { teacher_id: teacherId.value } : {} })).data;
}
load();
if (auth.isAdmin) api.get('/teacher/lookups').then(({ data: d }) => (teachers.value = d.teachers));

const maxLevel = computed(() => Math.max(1, ...(data.value?.level_distribution || []).map((l) => l.count)));
const maxMonth = computed(() => Math.max(1, ...(data.value?.revenue_by_month || []).map((m) => m.amount)));
const statusParts = computed(() => {
    const t = data.value?.totals;
    if (!t || !t.students) return [];
    return [
        { key: 'active', n: t.active, cls: 'bg-brand-500' },
        { key: 'pending', n: t.pending, cls: 'bg-gold-500' },
        { key: 'expired', n: t.expired, cls: 'bg-brick-500' },
    ].map((p) => ({ ...p, pct: (p.n / t.students) * 100 }));
});
</script>

<template>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <h1 class="section-title mb-0">Stats</h1>
        <select v-if="auth.isAdmin" v-model="teacherId" class="input max-w-xs" @change="load">
            <option value="">Whole academy</option>
            <option v-for="t in teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
        </select>
    </div>
    <Spinner v-if="!data" />
    <div v-else class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card flex items-center gap-3"><span class="badge-icon bg-brand-500"><Icon name="wallet" /></span><div><p class="muted">Revenue</p><p class="text-2xl font-bold text-brand-600">{{ formatMoney(data.totals.revenue, data.currency) }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-ocean-500"><Icon name="users" /></span><div><p class="muted">Students</p><p class="text-2xl font-bold text-brand-600">{{ data.totals.students }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-gold-500 !text-brand-900"><Icon name="calendar" /></span><div><p class="muted">Sessions</p><p class="text-2xl font-bold text-brand-600">{{ data.totals.sessions }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-brick-500"><Icon name="clock" /></span><div><p class="muted">Unconfirmed</p><p class="text-2xl font-bold text-brick-500">{{ formatMoney(data.totals.unconfirmed, data.currency) }}</p></div></div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="card">
                <h2 class="card-title">Active vs pending</h2>
                <div class="flex h-6 w-full overflow-hidden rounded-full bg-gray-100">
                    <div v-for="p in statusParts" :key="p.key" :class="p.cls" :style="{ width: p.pct + '%' }" />
                </div>
                <ul class="mt-3 flex flex-wrap gap-4 text-sm">
                    <li v-for="p in statusParts" :key="p.key" class="flex items-center gap-2"><span :class="['h-3 w-3 rounded-full', p.cls]" /> {{ p.key }}: <b>{{ p.n }}</b></li>
                </ul>
            </section>

            <section class="card">
                <h2 class="card-title">Level distribution</h2>
                <ul class="space-y-2">
                    <li v-for="l in data.level_distribution" :key="l.level" class="flex items-center gap-3 text-sm">
                        <span class="w-16 shrink-0 text-gray-500">Level {{ l.level }}</span>
                        <span class="h-5 rounded-full bg-ocean-500" :style="{ width: (l.count / maxLevel) * 70 + '%' }" />
                        <b>{{ l.count }}</b>
                    </li>
                </ul>
            </section>
        </div>

        <section class="card">
            <h2 class="card-title">Revenue by month</h2>
            <div class="flex h-40 items-end gap-2">
                <div v-for="m in data.revenue_by_month" :key="m.month" class="flex flex-1 flex-col items-center gap-1">
                    <span class="text-xs font-semibold text-brand-700">{{ Math.round(m.amount) }}</span>
                    <span class="w-full max-w-[48px] rounded-t-xl bg-brand-500" :style="{ height: (m.amount / maxMonth) * 100 + 'px' }" />
                    <span class="text-[10px] text-gray-500">{{ m.month }}</span>
                </div>
                <p v-if="!data.revenue_by_month.length" class="muted">No confirmed payments in the last 12 months.</p>
            </div>
        </section>

        <section class="card">
            <h2 class="card-title">Per student</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Child</th><th v-if="auth.isAdmin">Teacher</th><th>Course</th><th>Level</th><th>Sessions</th><th>Paid</th><th>Status</th></tr></thead>
                    <tbody>
                        <tr v-for="s in data.students" :key="s.id">
                            <td><RouterLink :to="{ name: 'teacher.student', params: { id: s.id } }" class="font-semibold text-brand-600">{{ s.child_name }}</RouterLink></td>
                            <td v-if="auth.isAdmin">{{ s.teacher || '—' }}</td>
                            <td>{{ s.course || '—' }}</td><td>{{ s.current_level }}</td><td>{{ s.sessions }}</td>
                            <td>{{ formatMoney(s.paid, data.currency) }}</td><td><StatusPill :status="s.status" english /></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</template>
