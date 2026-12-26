<script setup>
// All payments for visible students, per-student totals and aggregate.
import { ref } from 'vue';
import api from '../../lib/api';
import { formatDate, formatMoney } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import PaymentConfirmation from './PaymentConfirmation.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const data = ref(null);
const confirming = ref(null);
const months = ref(3);
const busy = ref(false);
const receipt = ref(null);

async function load() {
    data.value = (await api.get('/teacher/payments')).data;
    months.value = data.value.default_months;
}
load();

async function confirm() {
    busy.value = true;
    try {
        const { data: res } = await api.post(`/teacher/payments/${confirming.value.id}/confirm`, { months: months.value });
        receipt.value = { ...res, child_name: confirming.value.child_name };
        confirming.value = null;
        load();
    } catch (e) {
        alert(e.userMessage);
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <h1 class="section-title">{{ t('staff.nav.payments') }}</h1>
    <Spinner v-if="!data" />
    <div v-else class="space-y-6">
        <div class="grid gap-4 sm:grid-cols-3">
            <div class="card flex items-center gap-3"><span class="badge-icon bg-brand-500"><Icon name="wallet" /></span>
                <div><p class="muted">{{ t('staff.payments.confirmedRevenue') }}</p><p class="text-2xl font-bold text-brand-600">{{ formatMoney(data.aggregate.confirmed_total, data.currency) }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-gold-500 !text-brand-900"><Icon name="clock" /></span>
                <div><p class="muted">{{ t('staff.payments.awaiting') }}</p><p class="text-2xl font-bold text-gold-700">{{ formatMoney(data.aggregate.unconfirmed_total, data.currency) }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-ocean-500"><Icon name="doc" /></span>
                <div><p class="muted">{{ t('staff.payments.count') }}</p><p class="text-2xl font-bold text-brand-600">{{ data.aggregate.count }}</p></div></div>
        </div>

        <section class="card">
            <h2 class="card-title">{{ t('staff.payments.all') }}</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>{{ t('staff.cols.child') }}</th><th>{{ t('staff.cols.amount') }}</th><th>{{ t('staff.cols.paidOn') }}</th><th>{{ t('staff.cols.note') }}</th><th>{{ t('staff.cols.status') }}</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="p in data.payments" :key="p.id">
                            <td><RouterLink :to="{ name: 'teacher.student', params: { id: p.student_id } }" class="font-semibold text-brand-600">{{ p.child_name }}</RouterLink></td>
                            <td class="font-bold">{{ formatMoney(p.amount, p.currency) }}</td>
                            <td>{{ formatDate(p.paid_at) }}</td>
                            <td class="text-gray-500">{{ p.note }}</td>
                            <td><span :class="p.confirmed ? 'pill-active' : 'pill-pending'">{{ p.confirmed ? t('staff.common.confirmed') : t('staff.common.pending') }}</span></td>
                            <td><button v-if="!p.confirmed" class="btn-primary btn-sm" @click="confirming = p">{{ t('staff.common.confirm') }}</button></td>
                        </tr>
                        <tr v-if="!data.payments.length"><td colspan="6" class="py-6 text-center text-gray-400">{{ t('staff.detail.noPayments') }}</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="mt-3 text-xs text-gray-500">{{ t('staff.common.termsLine') }}</p>
        </section>

        <section class="card">
            <h2 class="card-title">{{ t('staff.payments.perStudent') }}</h2>
            <ul class="divide-y divide-gray-100">
                <li v-for="r in data.per_student" :key="r.student_id" class="flex justify-between py-2">
                    <span>{{ r.child_name }} <span class="text-xs text-gray-400">({{ r.count }})</span></span>
                    <b>{{ formatMoney(r.total, data.currency) }}</b>
                </li>
            </ul>
        </section>
    </div>

    <Modal :open="!!confirming" :title="t('staff.detail.confirmPayment')" @close="confirming = null">
        <form v-if="confirming" class="grid gap-3" @submit.prevent="confirm">
            <i18n-t keypath="staff.payments.confirmFrom" tag="p" class="text-lg">
                <template #amount><b>{{ formatMoney(confirming.amount, confirming.currency) }}</b></template>
                <template #name>{{ confirming.child_name }}</template>
            </i18n-t>
            <div><label class="field-label">{{ t('staff.common.months') }}</label><input v-model.number="months" type="number" min="1" max="24" class="input" /></div>
            <p class="text-xs text-gray-500">{{ t('staff.common.termsLine') }}</p>
            <button class="btn-gold" :disabled="busy">{{ t('staff.common.confirmActivate') }}</button>
        </form>
    </Modal>
    <PaymentConfirmation :receipt="receipt" @close="receipt = null" />
</template>
