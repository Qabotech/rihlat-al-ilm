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
        <h1 class="section-title mb-0">Teachers</h1>
        <button class="btn-gold" @click="creating = { name: '', email: '', password: '', phone: '', subscription_status: 'active', subscription_expires_at: inAYear() }; errors = {}">
            <Icon name="plus" :size="18" /> New teacher
        </button>
    </div>
    <Spinner v-if="!teachers" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Name</th><th>Email</th><th>Students</th><th>Subscription</th><th>Expires</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="t in teachers" :key="t.id">
                        <td class="font-semibold text-brand-700">{{ t.name }}</td>
                        <td class="text-gray-600">{{ t.email }}</td>
                        <td>{{ t.students_count }}</td>
                        <td><StatusPill :status="t.subscription_status" english /></td>
                        <td>{{ t.subscription_expires_at ? formatDate(t.subscription_expires_at) : '—' }}</td>
                        <td><button class="btn-outline btn-sm" @click="editing = { id: t.id, name: t.name, subscription_status: t.subscription_status, subscription_expires_at: t.subscription_expires_at?.slice(0, 10) || '' }">Subscription</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <Modal :open="!!creating" title="New teacher" @close="creating = null">
        <form v-if="creating" class="grid gap-3" @submit.prevent="create">
            <div><label class="field-label">Name</label><input v-model="creating.name" class="input" /><FieldError :errors="errors" field="name" /></div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">Email</label><input v-model="creating.email" type="email" class="input" /><FieldError :errors="errors" field="email" /></div>
                <div><label class="field-label">Temporary password</label><input v-model="creating.password" class="input" /><FieldError :errors="errors" field="password" /></div>
            </div>
            <div><label class="field-label">Phone</label><input v-model="creating.phone" class="input" /></div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">Subscription</label><select v-model="creating.subscription_status" class="input"><option value="active">Active</option><option value="inactive">Inactive</option><option value="expired">Expired</option></select></div>
                <div><label class="field-label">Expires</label><input v-model="creating.subscription_expires_at" type="date" class="input" /></div>
            </div>
            <p class="rounded-2xl bg-brand-50 p-3 text-xs text-brand-700">The teacher accepts the Terms and Privacy Policy on first sign-in.</p>
            <button class="btn-gold" :disabled="busy">Create teacher</button>
        </form>
    </Modal>

    <Modal :open="!!editing" :title="`Subscription — ${editing?.name}`" @close="editing = null">
        <form v-if="editing" class="grid gap-3" @submit.prevent="saveSubscription">
            <div><label class="field-label">Status</label><select v-model="editing.subscription_status" class="input"><option value="active">Active</option><option value="inactive">Inactive</option><option value="expired">Expired</option></select></div>
            <div><label class="field-label">Expires on (empty = no end date)</label><input v-model="editing.subscription_expires_at" type="date" class="input" /></div>
            <button class="btn-gold" :disabled="busy">Save</button>
        </form>
    </Modal>
</template>
