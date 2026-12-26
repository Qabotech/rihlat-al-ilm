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
import TeacherCodeCard from '../../components/TeacherCodeCard.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const auth = useAuthStore();
const students = ref([]);
const lookups = ref({ courses: [], teachers: [], currency: 'EUR' });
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
            <h1 class="section-title mb-0">{{ auth.isAdmin ? t('staff.nav.allStudents') : t('staff.nav.myStudents') }}</h1>
            <p class="muted">{{ t('staff.students.summary', { n: students.length, paid: formatMoney(totalPaid, lookups.currency) }) }}</p>
        </div>
        <button type="button" class="btn-gold" @click="showCreate = true"><Icon name="plus" :size="18" /> {{ t('staff.students.new') }}</button>
    </div>

    <TeacherCodeCard v-if="auth.isTeacher" compact class="mb-5" />

    <div class="card mb-5 flex flex-wrap gap-3">
        <input v-model="filter.q" class="input max-w-xs" :placeholder="t('staff.students.searchPh')" @keyup.enter="load" />
        <select v-if="auth.isAdmin" v-model="filter.teacher_id" class="input max-w-xs" @change="load">
            <option value="">{{ t('staff.students.allTeachers') }}</option>
            <option value="none">{{ t('staff.common.unassigned') }}</option>
            <option v-for="t in lookups.teachers" :key="t.id" :value="t.id">{{ t.name }}</option>
        </select>
        <button type="button" class="btn-outline" @click="load">{{ t('staff.common.search') }}</button>
    </div>

    <Spinner v-if="loading" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ t('staff.cols.child') }}</th><th>{{ t('staff.cols.parent') }}</th><th v-if="auth.isAdmin">{{ t('staff.cols.teacher') }}</th><th>{{ t('staff.cols.courseLevel') }}</th>
                        <th>{{ t('staff.cols.sessions') }}</th><th>{{ t('staff.cols.paid') }}</th><th>{{ t('staff.cols.subscription') }}</th><th></th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="s in students" :key="s.id">
                        <td class="font-semibold text-brand-700">{{ s.child_name }}</td>
                        <td><div>{{ s.parent?.name }}</div><div class="text-xs text-gray-400">{{ s.parent?.email }}</div></td>
                        <td v-if="auth.isAdmin">{{ s.teacher_name || '—' }}</td>
                        <td>{{ s.course?.title || '—' }} · {{ t('staff.common.levelShort', { n: s.current_level }) }}</td>
                        <td>{{ s.sessions_count }}</td>
                        <td>{{ formatMoney(s.paid_total || 0, lookups.currency) }}</td>
                        <td><StatusPill :status="s.subscription_status" /></td>
                        <td><RouterLink :to="{ name: 'teacher.student', params: { id: s.id } }" class="btn-outline btn-sm">{{ t('staff.common.open') }}</RouterLink></td>
                    </tr>
                    <tr v-if="!students.length"><td colspan="8" class="py-8 text-center text-gray-400">{{ t('staff.students.empty') }}</td></tr>
                </tbody>
            </table>
        </div>
    </div>

    <Modal :open="showCreate" :title="t('staff.students.new')" @close="showCreate = false">
        <form class="grid gap-3" @submit.prevent="create">
            <p class="rounded-2xl bg-brand-50 p-3 text-xs text-brand-700">{{ t('staff.students.createNote') }}</p>
            <div><label class="field-label">{{ t('staff.students.parentName') }}</label><input v-model="form.parent_name" class="input" /><FieldError :errors="errors" field="parent_name" /></div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.students.parentEmail') }}</label><input v-model="form.email" type="email" class="input" dir="ltr" /><FieldError :errors="errors" field="email" /></div>
                <div><label class="field-label">{{ t('staff.students.tempPassword') }}</label><input v-model="form.password" type="text" class="input" /><FieldError :errors="errors" field="password" /></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.students.phone') }}</label><input v-model="form.phone" class="input" /></div>
                <div><label class="field-label">{{ t('staff.students.parentLanguage') }}</label>
                    <select v-model="form.locale" class="input"><option value="ar">{{ t('staff.common.arabic') }}</option><option value="en">{{ t('staff.common.english') }}</option></select></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.students.childName') }}</label><input v-model="form.child_name" class="input" /><FieldError :errors="errors" field="child_name" /></div>
                <div><label class="field-label">{{ t('staff.students.childDob') }}</label><input v-model="form.child_dob" type="date" class="input" /><FieldError :errors="errors" field="child_dob" /></div>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.cols.course') }}</label>
                    <select v-model="form.course_id" class="input"><option value="">{{ t('staff.common.none') }}</option><option v-for="c in lookups.courses" :key="c.id" :value="c.id">{{ c.label }}</option></select></div>
                <div><label class="field-label">{{ t('staff.students.currentLevel') }}</label><input v-model.number="form.current_level" type="number" min="1" class="input" /></div>
            </div>
            <div v-if="auth.isAdmin"><label class="field-label">{{ t('staff.cols.teacher') }}</label>
                <select v-model="form.teacher_id" class="input"><option value="">{{ t('staff.common.unassignedOpt') }}</option><option v-for="t in lookups.teachers" :key="t.id" :value="t.id">{{ t.name }}</option></select>
                <FieldError :errors="errors" field="teacher_id" /></div>
            <button type="submit" class="btn-gold mt-2" :disabled="busy">{{ t('staff.students.create') }}</button>
        </form>
    </Modal>
</template>
