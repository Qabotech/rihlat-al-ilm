<script setup>
// "My students" (teacher) / "All students" (admin, with teacher filter).
// Creating a student = signing a family into the app.
import { computed, reactive, ref } from 'vue';
import api from '../../lib/api';
import { useAuthStore } from '../../stores/auth';
import { formatMoney } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import StatusPill from '../../components/StatusPill.vue';
import FieldError from '../../components/FieldError.vue';

const auth = useAuthStore();
const students = ref([]);
const lookups = ref({ courses: [], teachers: [], currency: 'SAR' });
const loading = ref(true);
const filter = reactive({ q: '', teacher_id: '' });

const showCreate = ref(false);
const blank = () => ({ parent_name: '', email: '', password: '', phone: '', locale: 'ar', child_name: '', child_dob: '', course_id: '', current_level: 1, teacher_id: '' });
const form = ref(blank());
const errors = ref({});
const busy = ref(false);

async function load() {
    loading.value = true;
    const params = {};
    if (filter.q) params.q = filter.q;
    if (filter.teacher_id) params.teacher_id = filter.teacher_id;
    students.value = (await api.get('/teacher/students', { params })).data.students;
    loading.value = false;
}
async function loadLookups() {
    lookups.value = (await api.get('/teacher/lookups')).data;
}
load();
loadLookups();

async function create() {
    busy.value = true;
    errors.value = {};
    try {
        const payload = { ...form.value };
        if (!payload.course_id) payload.course_id = null;
        if (!payload.child_dob) payload.child_dob = null;
        if (!auth.isAdmin) delete payload.teacher_id;
        else if (!payload.teacher_id) payload.teacher_id = null;
        await api.post('/teacher/students', payload);
        showCreate.value = false;
        form.value = blank();
        load();
    } catch (e) {
        errors.value = e.fieldErrors || {};
    } finally {
        busy.value = false;
    }
}

const totalPaid = computed(() => students.value.reduce((s, x) => s + (x.paid_total || 0), 0));
</script>

<template>
    <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="section-title mb-0">{{ auth.isAdmin ? 'All students' : 'My students' }}</h1>
            <p class="muted">{{ students.length }} students · {{ formatMoney(totalPaid, lookups.currency) }} paid</p>
        </div>
        <button type="button" class="btn-gold" @click="showCreate = true"><Icon name="plus" :size="18" /> New student</button>
    </div>

    <div class="card mb-5 flex flex-wrap gap-3">
        <input v-model="filter.q" class="input max-w-xs" placeholder="Search by child's name" @keyup.enter="load" />
        <select v-if="auth.isAdmin" v-model="filter.teacher_id" class="input max-w-xs" @change="load">
            <option value="">All teachers</option>
            <option value="none">Unassigned</option>
            <option v-for="t in lookups.teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
        </select>
        <button type="button" class="btn-outline" @click="load">Search</button>
    </div>

    <Spinner v-if="loading" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>Child</th><th>Parent</th><th v-if="auth.isAdmin">Teacher</th><th>Course · level</th>
                        <th>Sessions</th><th>Paid</th><th>Subscription</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in students" :key="s.id">
                        <td class="font-semibold text-brand-700">{{ s.child_name }}</td>
                        <td><div>{{ s.parent?.name }}</div><div class="text-xs text-gray-400">{{ s.parent?.email }}</div></td>
                        <td v-if="auth.isAdmin">{{ s.teacher_name || '—' }}</td>
                        <td>{{ s.course?.title_en || '—' }} · L{{ s.current_level }}</td>
                        <td>{{ s.sessions_count }}</td>
                        <td>{{ formatMoney(s.paid_total || 0, lookups.currency) }}</td>
                        <td><StatusPill :status="s.subscription_status" english /></td>
                        <td><RouterLink :to="{ name: 'teacher.student', params: { id: s.id } }" class="btn-outline btn-sm">Open</RouterLink></td>
                    </tr>
                    <tr v-if="!students.length"><td colspan="8" class="py-8 text-center text-gray-400">No students yet.</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <Modal :open="showCreate" title="New student" @close="showCreate = false">
        <form class="grid gap-3" @submit.prevent="create">
            <p class="rounded-2xl bg-brand-50 p-3 text-xs text-brand-700">This creates the parent's login. On first sign-in the parent must accept the Terms, Privacy Policy and guardian consent themselves.</p>
            <div><label class="field-label">Parent name</label><input v-model="form.parent_name" class="input" /><FieldError :errors="errors" field="parent_name" /></div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">Parent email</label><input v-model="form.email" type="email" class="input" /><FieldError :errors="errors" field="email" /></div>
                <div><label class="field-label">Temporary password</label><input v-model="form.password" type="text" class="input" /><FieldError :errors="errors" field="password" /></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">Phone</label><input v-model="form.phone" class="input" /></div>
                <div><label class="field-label">Parent's language</label>
                    <select v-model="form.locale" class="input"><option value="ar">Arabic</option><option value="en">English</option></select></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">Child's name</label><input v-model="form.child_name" class="input" /><FieldError :errors="errors" field="child_name" /></div>
                <div><label class="field-label">Child's date of birth</label><input v-model="form.child_dob" type="date" class="input" /><FieldError :errors="errors" field="child_dob" /></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">Course</label>
                    <select v-model="form.course_id" class="input"><option value="">— none —</option><option v-for="c in lookups.courses" :key="c.id" :value="c.id">{{ c.title }}</option></select></div>
                <div><label class="field-label">Current level</label><input v-model.number="form.current_level" type="number" min="1" class="input" /></div>
            </div>
            <div v-if="auth.isAdmin"><label class="field-label">Teacher</label>
                <select v-model="form.teacher_id" class="input"><option value="">— unassigned —</option><option v-for="t in lookups.teachers" :key="t.id" :value="t.id">{{ t.name }}</option></select>
                <FieldError :errors="errors" field="teacher_id" /></div>
            <button type="submit" class="btn-gold mt-2" :disabled="busy">Create student</button>
        </form>
    </Modal>
</template>
