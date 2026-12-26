<script setup>
// Super-admin: create, edit and remove teacher accounts, and switch their
// platform subscriptions. After creating a teacher (or setting a new password)
// the login details are shown once so they can be handed over.
import { ref } from 'vue';
import { useI18n } from 'vue-i18n';
import api from '../../lib/api';
import { formatDate } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import StatusPill from '../../components/StatusPill.vue';
import FieldError from '../../components/FieldError.vue';

const { t, locale } = useI18n();

const teachers = ref(null);
const creating = ref(null);   // new-teacher form
const account = ref(null);    // edit-account form
const subscription = ref(null); // subscription form
const handover = ref(null);   // { name, email, password } shown once
const copied = ref(false);
const notice = ref('');
const errors = ref({});
const busy = ref(false);
const loginUrl = `${window.location.origin}/login`;
const inAYear = () => new Date(Date.now() + 365 * 864e5).toISOString().slice(0, 10);

async function load() {
    teachers.value = (await api.get('/admin/teachers')).data.teachers;
}
load();

/** 12-character password without look-alike characters (0/O, 1/l/I). */
function generatePassword() {
    const chars = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    const bytes = crypto.getRandomValues(new Uint32Array(12));
    return Array.from(bytes, (n) => chars[n % chars.length]).join('');
}

function openCreate() {
    errors.value = {};
    creating.value = { name: '', email: '', password: generatePassword(), phone: '', locale: locale.value, subscription_status: 'active', subscription_expires_at: inAYear() };
}
function openAccount(tc) {
    errors.value = {};
    account.value = { id: tc.id, name: tc.name, email: tc.email, phone: tc.phone || '', locale: tc.locale || 'ar', password: '' };
}
function openSubscription(tc) {
    errors.value = {};
    subscription.value = { id: tc.id, name: tc.name, subscription_status: tc.subscription_status, subscription_expires_at: tc.subscription_expires_at?.slice(0, 10) || '' };
}

async function submit(fn) {
    busy.value = true;
    errors.value = {};
    try {
        await fn();
        await load();
    } catch (e) {
        errors.value = e.fieldErrors || {};
        if (!Object.keys(errors.value).length) alert(e.userMessage);
    } finally {
        busy.value = false;
    }
}

const create = () => submit(async () => {
    const f = creating.value;
    await api.post('/admin/teachers', { ...f, phone: f.phone || null, subscription_expires_at: f.subscription_expires_at || null });
    handover.value = { name: f.name, email: f.email, password: f.password };
    creating.value = null;
});

const saveAccount = () => submit(async () => {
    const f = account.value;
    await api.patch(`/admin/teachers/${f.id}`, { name: f.name, email: f.email, phone: f.phone || null, locale: f.locale, password: f.password || null });
    if (f.password) handover.value = { name: f.name, email: f.email, password: f.password };
    account.value = null;
});

const saveSubscription = () => submit(async () => {
    await api.patch(`/admin/teachers/${subscription.value.id}/subscription`, {
        subscription_status: subscription.value.subscription_status,
        subscription_expires_at: subscription.value.subscription_expires_at || null,
    });
    subscription.value = null;
});

async function remove(tc) {
    if (!window.confirm(t('staff.teachers.deleteConfirm', { name: tc.name, n: tc.students_count }))) return;
    await submit(async () => {
        const { data } = await api.delete(`/admin/teachers/${tc.id}`);
        notice.value = data.message;
    });
}

async function copyHandover() {
    const h = handover.value;
    const text = `${t('staff.teachers.loginAt')}: ${loginUrl}\n${t('staff.cols.email')}: ${h.email}\n${t('staff.teachers.password')}: ${h.password}`;
    try {
        await navigator.clipboard.writeText(text);
        copied.value = true;
        setTimeout(() => (copied.value = false), 2000);
    } catch (_) { /* clipboard blocked (e.g. some WebViews): details stay visible to copy by hand */ }
}
</script>

<template>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="section-title mb-0">{{ t('staff.nav.teachers') }}</h1>
            <p class="muted">{{ t('staff.teachers.intro') }}</p>
        </div>
        <button class="btn-gold" @click="openCreate"><Icon name="plus" :size="18" /> {{ t('staff.teachers.new') }}</button>
    </div>

    <p v-if="notice" class="mb-4 flex items-center justify-between gap-3 rounded-2xl bg-brand-50 p-3 text-sm text-brand-700" role="status">
        {{ notice }} <button class="btn-ghost btn-sm" :aria-label="t('common.close')" @click="notice = ''"><Icon name="x" :size="16" /></button>
    </p>

    <Spinner v-if="!teachers" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ t('staff.cols.name') }}</th><th>{{ t('staff.cols.email') }}</th><th>{{ t('staff.cols.students') }}</th><th>{{ t('staff.cols.subscription') }}</th><th>{{ t('staff.cols.expires') }}</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="tc in teachers" :key="tc.id">
                        <td class="font-semibold text-brand-700">{{ tc.name }}<div class="text-xs font-normal text-gray-400">{{ tc.locale === 'en' ? t('staff.common.english') : t('staff.common.arabic') }}</div></td>
                        <td class="text-gray-600" dir="ltr">{{ tc.email }}<div v-if="tc.code" class="font-mono text-xs font-bold tracking-widest text-brand-600">{{ tc.code }}</div></td>
                        <td>{{ tc.students_count }}</td>
                        <td><StatusPill :status="tc.subscription_status" /></td>
                        <td>{{ tc.subscription_expires_at ? formatDate(tc.subscription_expires_at) : '—' }}</td>
                        <td>
                            <div class="flex flex-wrap gap-1">
                                <button class="btn-outline btn-sm" @click="openAccount(tc)"><Icon name="edit" :size="16" /> {{ t('staff.teachers.account') }}</button>
                                <button class="btn-outline btn-sm" @click="openSubscription(tc)">{{ t('staff.teachers.subscriptionBtn') }}</button>
                                <button class="btn-ghost btn-sm text-brick-500" :aria-label="t('staff.common.delete')" @click="remove(tc)"><Icon name="trash" :size="16" /></button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!teachers.length"><td colspan="6" class="py-8 text-center text-gray-400">{{ t('staff.teachers.empty') }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- New teacher -->
    <Modal :open="!!creating" :title="t('staff.teachers.new')" @close="creating = null">
        <form v-if="creating" class="grid gap-3" @submit.prevent="create">
            <div><label class="field-label">{{ t('staff.cols.name') }}</label><input v-model="creating.name" class="input" /><FieldError :errors="errors" field="name" /></div>
            <div><label class="field-label">{{ t('staff.cols.email') }}</label><input v-model="creating.email" type="email" class="input" dir="ltr" autocomplete="off" /><FieldError :errors="errors" field="email" /></div>
            <div><label class="field-label">{{ t('staff.students.tempPassword') }}</label>
                <div class="flex gap-2"><input v-model="creating.password" class="input" dir="ltr" autocomplete="off" /><button type="button" class="btn-outline btn-sm shrink-0" @click="creating.password = generatePassword()">{{ t('staff.teachers.generate') }}</button></div>
                <FieldError :errors="errors" field="password" /></div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.students.phone') }}</label><input v-model="creating.phone" class="input" dir="ltr" /><FieldError :errors="errors" field="phone" /></div>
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

    <!-- Edit account -->
    <Modal :open="!!account" :title="t('staff.teachers.accountTitle', { name: account?.name })" @close="account = null">
        <form v-if="account" class="grid gap-3" @submit.prevent="saveAccount">
            <div><label class="field-label">{{ t('staff.cols.name') }}</label><input v-model="account.name" class="input" /><FieldError :errors="errors" field="name" /></div>
            <div><label class="field-label">{{ t('staff.cols.email') }}</label><input v-model="account.email" type="email" class="input" dir="ltr" /><FieldError :errors="errors" field="email" /></div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.students.phone') }}</label><input v-model="account.phone" class="input" dir="ltr" /><FieldError :errors="errors" field="phone" /></div>
                <div><label class="field-label">{{ t('staff.teachers.language') }}</label>
                    <select v-model="account.locale" class="input"><option value="ar">{{ t('staff.common.arabic') }}</option><option value="en">{{ t('staff.common.english') }}</option></select></div>
            </div>
            <div><label class="field-label">{{ t('staff.teachers.newPassword') }}</label>
                <div class="flex gap-2"><input v-model="account.password" class="input" dir="ltr" autocomplete="new-password" :placeholder="t('staff.teachers.keepPassword')" /><button type="button" class="btn-outline btn-sm shrink-0" @click="account.password = generatePassword()">{{ t('staff.teachers.generate') }}</button></div>
                <p class="mt-1 text-xs text-gray-500">{{ t('staff.teachers.passwordHint') }}</p>
                <FieldError :errors="errors" field="password" /></div>
            <button class="btn-gold" :disabled="busy">{{ t('staff.common.save') }}</button>
        </form>
    </Modal>

    <!-- Subscription -->
    <Modal :open="!!subscription" :title="t('staff.teachers.subTitle', { name: subscription?.name })" @close="subscription = null">
        <form v-if="subscription" class="grid gap-3" @submit.prevent="saveSubscription">
            <div><label class="field-label">{{ t('staff.cols.status') }}</label><select v-model="subscription.subscription_status" class="input"><option value="active">{{ t('status.active') }}</option><option value="inactive">{{ t('status.inactive') }}</option><option value="expired">{{ t('status.expired') }}</option></select></div>
            <div><label class="field-label">{{ t('staff.teachers.expiresOn') }}</label><input v-model="subscription.subscription_expires_at" type="date" class="input" /><FieldError :errors="errors" field="subscription_expires_at" /></div>
            <button class="btn-gold" :disabled="busy">{{ t('staff.common.save') }}</button>
        </form>
    </Modal>

    <!-- Login details to hand over (shown once) -->
    <Modal :open="!!handover" :title="t('staff.teachers.handoverTitle')" @close="handover = null">
        <div v-if="handover" class="grid gap-3">
            <p class="text-sm text-gray-600">{{ t('staff.teachers.handoverIntro', { name: handover.name }) }}</p>
            <dl class="grid gap-2 rounded-2xl bg-brand-50 p-4 text-sm">
                <div class="flex flex-wrap justify-between gap-2"><dt class="text-gray-500">{{ t('staff.teachers.loginAt') }}</dt><dd class="font-semibold" dir="ltr">{{ loginUrl }}</dd></div>
                <div class="flex flex-wrap justify-between gap-2"><dt class="text-gray-500">{{ t('staff.cols.email') }}</dt><dd class="font-semibold" dir="ltr">{{ handover.email }}</dd></div>
                <div class="flex flex-wrap justify-between gap-2"><dt class="text-gray-500">{{ t('staff.teachers.password') }}</dt><dd class="font-mono font-semibold" dir="ltr">{{ handover.password }}</dd></div>
            </dl>
            <p class="text-xs text-gray-500">{{ t('staff.teachers.handoverHint') }}</p>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="btn-gold" @click="copyHandover"><Icon name="doc" :size="16" /> {{ copied ? t('staff.teachers.copied') : t('staff.teachers.copy') }}</button>
                <button type="button" class="btn-outline" @click="handover = null">{{ t('staff.receipt.done') }}</button>
            </div>
        </div>
    </Modal>
</template>
