<script setup>
// Super-admin: create teachers and switch their platform subscriptions.
import { ref } from 'vue';
import api from '../../lib/api';
import { formatDate } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import StatusPill from '../../components/StatusPill.vue';
import FieldError from '../../components/FieldError.vue';
import { useI18n } from 'vue-i18n';

const { t, locale } = useI18n();

const teachers = ref(null);
const creating = ref(null);
const editing = ref(null);
const errors = ref({});
const busy = ref(false);
const inAYear = () => new Date(Date.now() + 365 * 864e5).toISOString().slice(0, 10);

async function load() {
    teachers.value = (await api.get('/admin/teachers')).data.teachers;
}
load();

async function create() {
    busy.value = true;
    errors.value = {};
    try {
        await api.post('/admin/teachers', creating.value);
        creating.value = null;
        load();
    } catch (e) {
        errors.value = e.fieldErrors || {};
    } finally {
        busy.value = false;
    }
}

async function saveSubscription() {
    busy.value = true;
    try {
        await api.patch(`/admin/teachers/${editing.value.id}/subscription`, {
            subscription_status: editing.value.subscription_status,
            subscription_expires_at: editing.value.subscription_expires_at || null,
        });
        editing.value = null;
        load();
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="mb-5 flex items-center justify-between">
        <h1 class="section-title mb-0">{{ t('staff.nav.teachers') }}</h1>
        <button class="btn-gold" @click="creating = { name: '', email: '', password: '', phone: '', locale: locale, subscription_status: 'active', subscription_expires_at: inAYear() }; errors = {}">
            <Icon name="plus" :size="18" /> {{ t('staff.teachers.new') }}
        </button>
    </div>
    <Spinner v-if="!teachers" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ t('staff.cols.name') }}</th><th>{{ t('staff.cols.email') }}</th><th>{{ t('staff.cols.students') }}</th><th>{{ t('staff.cols.subscription') }}</th><th>{{ t('staff.cols.expires') }}</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="tc in teachers" :key="tc.id">
                        <td class="font-semibold text-brand-700">{{ tc.name }}</td>
                        <td class="text-gray-600">{{ tc.email }}</td>
                        <td>{{ tc.students_count }}</td>
                        <td><StatusPill :status="tc.subscription_status" /></td>
                        <td>{{ tc.subscription_expires_at ? formatDate(tc.subscription_expires_at) : '—' }}</td>
                        <td><button class="btn-outline btn-sm" @click="editing = { id: tc.id, name: tc.name, subscription_status: tc.subscription_status, subscription_expires_at: tc.subscription_expires_at?.slice(0, 10) || '' }">{{ t('staff.teachers.subscriptionBtn') }}</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <Modal :open="!!creating" :title="t('staff.teachers.new')" @close="creating = null">
        <form v-if="creating" class="grid gap-3" @submit.prevent="create">
            <div><label class="field-label">{{ t('staff.cols.name') }}</label><input v-model="creating.name" class="input" /><FieldError :errors="errors" field="name" /></div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.cols.email') }}</label><input v-model="creating.email" type="email" class="input" dir="ltr" /><FieldError :errors="errors" field="email" /></div>
                <div><label class="field-label">{{ t('staff.students.tempPassword') }}</label><input v-model="creating.password" class="input" /><FieldError :errors="errors" field="password" /></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.students.phone') }}</label><input v-model="creating.phone" class="input" dir="ltr" /></div>
                <div><label class="field-label">{{ t('staff.teachers.language') }}</label>
                    <select v-model="creating.locale" class="input"><option value="ar">{{ t('staff.common.arabic') }}</option><option value="en">{{ t('staff.common.english') }}</option></select></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.cols.subscription') }}</label><select v-model="creating.subscription_status" class="input"><option value="active">{{ t('status.active') }}</option><option value="inactive">{{ t('status.inactive') }}</option><option value="expired">{{ t('status.expired') }}</option></select></div>
                <div><label class="field-label">{{ t('staff.cols.expires') }}</label><input v-model="creating.subscription_expires_at" type="date" class="input" /></div>
            </div>
            <p class="rounded-2xl bg-brand-50 p-3 text-xs text-brand-700">{{ t('staff.teachers.note') }}</p>
            <button class="btn-gold" :disabled="busy">{{ t('staff.teachers.create') }}</button>
        </form>
    </Modal>

    <Modal :open="!!editing" :title="t('staff.teachers.subTitle', { name: editing?.name })" @close="editing = null">
        <form v-if="editing" class="grid gap-3" @submit.prevent="saveSubscription">
            <div><label class="field-label">{{ t('staff.cols.status') }}</label><select v-model="editing.subscription_status" class="input"><option value="active">{{ t('status.active') }}</option><option value="inactive">{{ t('status.inactive') }}</option><option value="expired">{{ t('status.expired') }}</option></select></div>
            <div><label class="field-label">{{ t('staff.teachers.expiresOn') }}</label><input v-model="editing.subscription_expires_at" type="date" class="input" /></div>
            <button class="btn-gold" :disabled="busy">{{ t('staff.common.save') }}</button>
        </form>
    </Modal>
</template>
