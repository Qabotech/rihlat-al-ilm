<script setup>
// Student detail: level, sessions, total paid, payment history, subscription,
// certificates — plus the actions a teacher takes on them.
import { computed, reactive, ref } from 'vue';
import { useRouter } from 'vue-router';
import api, { downloadUrl } from '../../lib/api';
import { useAuthStore } from '../../stores/auth';
import { formatDate, formatMoney } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import StatusPill from '../../components/StatusPill.vue';
import FieldError from '../../components/FieldError.vue';
import PaymentConfirmation from './PaymentConfirmation.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const props = defineProps({ id: { type: String, required: true } });
const auth = useAuthStore();
const router = useRouter();

const data = ref(null);
const lookups = ref({ courses: [], teachers: [], currency: 'EUR', default_months: 3 });
const loading = ref(true);
const errors = ref({});
const busy = ref(false);
const modal = ref(null); // 'edit' | 'session' | 'payment' | 'confirm' | 'certificate'
const receipt = ref(null); // payment confirmation screen data

const langName = (x) => (x === 'ar' ? t('staff.common.arabic') : t('staff.common.english'));
// Now, in this device's local time, for datetime-local inputs (toISOString would give UTC).
const today = () => {
    const d = new Date();
    return new Date(d.getTime() - d.getTimezoneOffset() * 60000).toISOString().slice(0, 16);
};
const edit = reactive({ child_name: '', child_dob: '', phone: '', teacher_id: '' });
const enrol = reactive({ course_id: '', current_level: 1 });
const enrolBusy = ref(false);
const session = reactive({ course_id: '', held_at: today(), notes: '' });
const payment = reactive({ amount: '', paid_at: today(), note: '', confirm: true, months: 3 });
const confirm = reactive({ payment: null, months: 3 });
const cert = reactive({ course_id: '', level: 1, locale: '' });

async function load() {
    loading.value = true;
    data.value = (await api.get(`/teacher/students/${props.id}`)).data;
    loading.value = false;
}
load();
api.get('/teacher/lookups').then(({ data: d }) => {
    lookups.value = d;
    payment.months = confirm.months = d.default_months;
});

const s = computed(() => data.value?.student);
const levelsFor = (courseId) => lookups.value.courses.find((c) => c.id === Number(courseId))?.levels || [];

function open(which, extra) {
    errors.value = {};
    const st = s.value;
    if (which === 'edit') Object.assign(edit, { child_name: st.child_name, child_dob: st.child_dob || '', phone: st.parent?.phone || '', teacher_id: st.teacher_id || '' });
    if (which === 'session') Object.assign(session, { course_id: st.course_id || '', held_at: today(), notes: '' });
    if (which === 'payment') Object.assign(payment, { amount: mainEnrollment.value?.price ?? '', paid_at: today(), note: '', confirm: true, months: lookups.value.default_months });
    if (which === 'confirm') Object.assign(confirm, { payment: extra, months: lookups.value.default_months });
    if (which === 'certificate') Object.assign(cert, { course_id: st.course_id || '', level: st.current_level, locale: '' });
    modal.value = which;
}

async function run(fn) {
    busy.value = true;
    errors.value = {};
    try {
        await fn();
        modal.value = null;
        await load();
    } catch (e) {
        errors.value = e.fieldErrors || {};
        if (!Object.keys(errors.value).length) alert(e.userMessage);
    } finally {
        busy.value = false;
    }
}

// ---- Courses & levels: each course the student takes, at its own level ----
const enrollments = computed(() => data.value?.enrollments || []);
const mainEnrollment = computed(() => enrollments.value.find((e) => e.is_main));
const notEnrolled = computed(() => lookups.value.courses.filter((c) => !enrollments.value.some((e) => e.course_id === c.id)));
const levelOption = (l) => [`${l.level_number} — ${l.title}`, l.price != null ? formatMoney(l.price, lookups.value.currency) : null].filter(Boolean).join(' · ');
const progress = (e) => (e.min_sessions ? Math.min(100, Math.round((e.sessions_at_level / e.min_sessions) * 100)) : 100);

async function enrolCall(fn) {
    enrolBusy.value = true;
    try {
        await fn();
        await load();
    } catch (e) {
        alert(e.response?.data?.message || e.userMessage);
        await load();
    } finally {
        enrolBusy.value = false;
    }
}

// Changing a level; moving up before the minimum sessions asks for confirmation.
async function setLevel(e, level) {
    const send = (override) => api.post(`/teacher/students/${props.id}/enrollments`, { course_id: e.course_id, current_level: Number(level), override });
    await enrolCall(async () => {
        try {
            await send(false);
        } catch (err) {
            if (err.response?.data?.code !== 'min_sessions_not_met') throw err;
            if (window.confirm(`${err.response.data.message}\n${t('staff.enrol.moveUpAnyway')}`)) await send(true);
        }
    });
}
const addEnrollment = () => enrolCall(async () => {
    await api.post(`/teacher/students/${props.id}/enrollments`, { course_id: enrol.course_id, current_level: enrol.current_level });
    Object.assign(enrol, { course_id: '', current_level: 1 });
});
const makeMain = (e) => enrolCall(() => api.post(`/teacher/students/${props.id}/enrollments/${e.id}/main`));
const removeEnrollment = (e) => window.confirm(t('staff.enrol.removeConfirm', { course: e.course_title })) && enrolCall(() => api.delete(`/teacher/students/${props.id}/enrollments/${e.id}`));

const saveEdit = () => run(async () => {
    const payload = { ...edit, child_dob: edit.child_dob || null, phone: edit.phone || null };
    if (!auth.isAdmin) delete payload.teacher_id;
    else payload.teacher_id = edit.teacher_id || null;
    await api.patch(`/teacher/students/${props.id}`, payload);
});
const addSession = () => run(() => api.post(`/teacher/students/${props.id}/sessions`, session));
const removeSession = (id) => confirmDelete(t('staff.detail.deleteSessionConfirm')) && run(() => api.delete(`/teacher/sessions/${id}`));
const recordPayment = () => run(async () => {
    const { data: res } = await api.post(`/teacher/students/${props.id}/payments`, { ...payment, months: payment.confirm ? payment.months : null });
    receipt.value = { ...res, child_name: s.value.child_name };
});
const confirmPayment = () => run(async () => {
    const { data: res } = await api.post(`/teacher/payments/${confirm.payment.id}/confirm`, { months: confirm.months });
    receipt.value = { ...res, child_name: s.value.child_name };
});
const issueCertificate = () => run(() => api.post('/teacher/certificates', { student_id: s.value.id, ...cert, locale: cert.locale || null }));
const deleteStudent = () => confirmDelete(t('staff.detail.deleteStudentConfirm', { name: s.value.child_name }))
    && api.delete(`/teacher/students/${props.id}`).then(() => router.push({ name: 'teacher.students' }));

function confirmDelete(msg) {
    return window.confirm(msg);
}
</script>

<template>
    <Spinner v-if="loading && !data" />
    <div v-else-if="data" class="space-y-6">
        <RouterLink :to="{ name: 'teacher.students' }" class="btn-ghost btn-sm px-0"><Icon name="chevron" :size="16" class="rotate-180 rtl:rotate-0" /> {{ t('staff.detail.back') }}</RouterLink>

        <section class="hero-surface flex flex-wrap items-center justify-between gap-4 rounded-card p-6 text-white shadow-card">
            <div>
                <h1 class="text-2xl font-bold text-gold-500">{{ s.child_name }}</h1>
                <p class="text-white/85">{{ s.course?.title || t('staff.detail.noCourse') }} · {{ t('common.level', { n: s.current_level }) }}</p>
                <p class="text-sm text-white/70">{{ t('staff.detail.parentLine', { name: s.parent?.name, email: s.parent?.email, lang: langName(s.parent?.locale) }) }}</p>
                <p v-if="auth.isAdmin" class="text-sm text-white/70">{{ t('staff.detail.teacherLine', { name: s.teacher_name || t('staff.common.unassigned') }) }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button class="btn-outline-light btn-sm" @click="open('edit')"><Icon name="edit" :size="16" /> {{ t('staff.common.edit') }}</button>
                <button class="btn-gold btn-sm" @click="open('session')"><Icon name="calendar" :size="16" /> {{ t('staff.detail.addSession') }}</button>
                <button class="btn-gold btn-sm" @click="open('payment')"><Icon name="wallet" :size="16" /> {{ t('staff.detail.recordPayment') }}</button>
                <button class="btn-gold btn-sm" @click="open('certificate')"><Icon name="award" :size="16" /> {{ t('staff.detail.issueCertificate') }}</button>
            </div>
        </section>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card flex items-center gap-3"><span class="badge-icon bg-brand-500"><Icon name="courses" /></span><div><p class="muted">{{ t('staff.cols.level') }}</p><p class="text-2xl font-bold text-brand-600">{{ s.current_level }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-ocean-500"><Icon name="calendar" /></span><div><p class="muted">{{ t('staff.cols.sessions') }}</p><p class="text-2xl font-bold text-brand-600">{{ s.sessions_count }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-gold-500 !text-brand-900"><Icon name="wallet" /></span><div><p class="muted">{{ t('staff.detail.totalPaid') }}</p><p class="text-2xl font-bold text-brand-600">{{ formatMoney(data.total_paid, data.currency) }}</p></div></div>
            <div class="card"><p class="muted">{{ t('staff.cols.subscription') }}</p><StatusPill :status="s.subscription_status" class="mt-1" />
                <p v-if="s.subscription?.end_at" class="mt-1 text-xs text-gray-500">{{ formatDate(s.subscription.start_at) }} → {{ formatDate(s.subscription.end_at) }}</p></div>
        </div>

        <section class="card">
            <h2 class="card-title">{{ t('staff.enrol.title') }}</h2>
            <p class="-mt-2 mb-3 text-sm text-gray-500">{{ t('staff.enrol.hint') }}</p>
            <ul class="divide-y divide-gray-100">
                <li v-for="e in enrollments" :key="e.id" class="grid gap-3 py-4 md:grid-cols-[1fr_minmax(0,16rem)_minmax(0,14rem)_auto] md:items-center">
                    <div class="min-w-0">
                        <p class="font-bold text-brand-700">{{ e.course_title }}
                            <span v-if="e.is_main" class="pill ms-1 bg-brand-100 text-brand-700">{{ t('staff.enrol.main') }}</span></p>
                        <p class="text-xs text-gray-500">{{ e.level_title }}<template v-if="e.price != null"> · <b class="text-brand-700">{{ formatMoney(e.price, lookups.currency) }}</b></template></p>
                    </div>
                    <div>
                        <label class="sr-only" :for="`lvl-${e.id}`">{{ t('staff.cols.level') }}</label>
                        <select :id="`lvl-${e.id}`" class="input" :value="e.current_level" :disabled="enrolBusy" @change="setLevel(e, $event.target.value)">
                            <option v-for="l in e.levels" :key="l.level_number" :value="l.level_number">{{ levelOption(l) }}</option>
                        </select>
                    </div>
                    <div>
                        <template v-if="e.min_sessions">
                            <div class="flex justify-between text-xs text-gray-600"><span>{{ t('staff.enrol.sessionsAtLevel', { done: e.sessions_at_level, needed: e.min_sessions }) }}</span>
                                <span v-if="e.sessions_at_level >= e.min_sessions" class="font-semibold text-brand-600">✓ {{ t('staff.enrol.ready') }}</span></div>
                            <div class="mt-1 h-2 overflow-hidden rounded-full bg-gray-100"><div class="h-full rounded-full" :class="e.sessions_at_level >= e.min_sessions ? 'bg-brand-500' : 'bg-gold-500'" :style="{ width: progress(e) + '%' }" /></div>
                        </template>
                        <p v-else class="text-xs text-gray-400">{{ t('staff.enrol.noMinimum', { done: e.sessions_at_level }) }}</p>
                    </div>
                    <div class="flex gap-1">
                        <button v-if="!e.is_main" class="btn-ghost btn-sm" :disabled="enrolBusy" @click="makeMain(e)">{{ t('staff.enrol.makeMain') }}</button>
                        <button class="btn-ghost btn-sm text-brick-500" :disabled="enrolBusy" @click="removeEnrollment(e)" :aria-label="t('staff.common.delete')"><Icon name="trash" :size="16" /></button>
                    </div>
                </li>
                <li v-if="!enrollments.length" class="py-4 text-gray-400">{{ t('staff.enrol.none') }}</li>
            </ul>
            <form v-if="notEnrolled.length" class="mt-3 flex flex-wrap items-end gap-2 border-t border-gray-100 pt-4" @submit.prevent="addEnrollment">
                <div class="min-w-[12rem] flex-1"><label class="field-label">{{ t('staff.enrol.addCourse') }}</label>
                    <select v-model="enrol.course_id" class="input" required @change="enrol.current_level = 1"><option value="" disabled>{{ t('staff.enrol.chooseCourse') }}</option><option v-for="c in notEnrolled" :key="c.id" :value="c.id">{{ c.label }}</option></select></div>
                <div class="min-w-[12rem] flex-1"><label class="field-label">{{ t('staff.cols.level') }}</label>
                    <select v-model.number="enrol.current_level" class="input" :disabled="!enrol.course_id"><option v-for="l in levelsFor(enrol.course_id)" :key="l.id" :value="l.level_number">{{ levelOption(l) }}</option></select></div>
                <button class="btn-gold" :disabled="enrolBusy || !enrol.course_id"><Icon name="plus" :size="16" /> {{ t('staff.enrol.add') }}</button>
            </form>
        </section>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="card">
                <h2 class="card-title">{{ t('staff.detail.paymentHistory') }}</h2>
                <ul class="divide-y divide-gray-100">
                    <li v-for="p in data.payments" :key="p.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div>
                            <p class="font-bold">{{ formatMoney(p.amount, p.currency) }}</p>
                            <p class="text-xs text-gray-500">{{ formatDate(p.paid_at) }}<template v-if="p.note"> · {{ p.note }}</template></p>
                            <p v-if="p.confirmed" class="text-xs text-gray-400">{{ t('staff.detail.confirmedBy', { date: formatDate(p.confirmed_at), name: p.confirmed_by }) }}</p>
                        </div>
                        <span v-if="p.confirmed" class="pill-active">{{ t('staff.common.confirmed') }}</span>
                        <button v-else class="btn-primary btn-sm" @click="open('confirm', p)">{{ t('staff.common.confirm') }}</button>
                    </li>
                    <li v-if="!data.payments.length" class="py-4 text-gray-400">{{ t('staff.detail.noPayments') }}</li>
                </ul>
            </section>

            <section class="card">
                <h2 class="card-title">{{ t('staff.nav.certificates') }}</h2>
                <ul class="divide-y divide-gray-100">
                    <li v-for="c in data.certificates" :key="c.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div><p class="font-semibold">{{ c.course_title }} · {{ t('common.level', { n: c.level }) }}</p>
                            <p class="text-xs text-gray-500">{{ c.number }} · {{ formatDate(c.issued_at) }} · {{ langName(c.locale) }}</p></div>
                        <a :href="downloadUrl(c.download_url)" class="btn-outline btn-sm" download><Icon name="download" :size="16" /> PDF</a>
                    </li>
                    <li v-if="!data.certificates.length" class="py-4 text-gray-400">{{ t('staff.detail.noCertificates') }}</li>
                </ul>
            </section>
        </div>

        <section class="card">
            <h2 class="card-title">{{ t('staff.cols.sessions') }}</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>#</th><th>{{ t('staff.cols.course') }}</th><th>{{ t('staff.cols.level') }}</th><th>{{ t('staff.cols.date') }}</th><th>{{ t('staff.cols.notes') }}</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="x in data.sessions" :key="x.id">
                            <td>{{ x.session_number }}</td><td>{{ x.course_title }}</td><td>{{ x.level || '—' }}</td><td>{{ formatDate(x.held_at) }}</td><td class="text-gray-600">{{ x.notes }}</td>
                            <td><button class="btn-ghost btn-sm text-brick-500" @click="removeSession(x.id)" :aria-label="t('staff.common.delete')"><Icon name="trash" :size="16" /></button></td>
                        </tr>
                        <tr v-if="!data.sessions.length"><td colspan="6" class="py-6 text-center text-gray-400">{{ t('staff.detail.noSessions') }}</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2 class="card-title">{{ t('staff.detail.subHistory') }}</h2>
            <ul class="text-sm">
                <li v-for="x in data.subscriptions" :key="x.id" class="flex flex-wrap justify-between gap-2 border-b border-gray-100 py-2">
                    <StatusPill :status="x.status" />
                    <span class="text-gray-500">{{ x.start_at ? formatDate(x.start_at) : '—' }} → {{ x.end_at ? formatDate(x.end_at) : '—' }}</span>
                    <span>{{ formatMoney(x.amount, data.currency) }}</span>
                </li>
            </ul>
        </section>

        <button class="btn-danger btn-sm" @click="deleteStudent"><Icon name="trash" :size="16" /> {{ t('staff.detail.deleteStudent') }}</button>

        <!-- Modals -->
        <Modal :open="modal === 'edit'" :title="t('staff.detail.editStudent')" @close="modal = null">
            <form class="grid gap-3" @submit.prevent="saveEdit">
                <div><label class="field-label">{{ t('staff.students.childName') }}</label><input v-model="edit.child_name" class="input" /><FieldError :errors="errors" field="child_name" /></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="field-label">{{ t('staff.detail.dob') }}</label><input v-model="edit.child_dob" type="date" class="input" /></div>
                    <div><label class="field-label">{{ t('staff.detail.parentPhone') }}</label><input v-model="edit.phone" class="input" /></div>
                </div>
                <p class="text-xs text-gray-500">{{ t('staff.enrol.editHint') }}</p>
                <div v-if="auth.isAdmin"><label class="field-label">{{ t('staff.cols.teacher') }}</label>
                    <select v-model="edit.teacher_id" class="input"><option value="">{{ t('staff.common.unassignedOpt') }}</option><option v-for="t in lookups.teachers" :key="t.id" :value="t.id">{{ t.name }}</option></select></div>
                <button class="btn-gold mt-2" :disabled="busy">{{ t('staff.common.save') }}</button>
            </form>
        </Modal>

        <Modal :open="modal === 'session'" :title="t('staff.detail.addSession')" @close="modal = null">
            <form class="grid gap-3" @submit.prevent="addSession">
                <div><label class="field-label">{{ t('staff.cols.course') }}</label><select v-model="session.course_id" class="input"><option v-for="c in lookups.courses" :key="c.id" :value="c.id">{{ c.label }}</option></select><FieldError :errors="errors" field="course_id" /></div>
                <div><label class="field-label">{{ t('staff.detail.heldAt') }}</label><input v-model="session.held_at" type="datetime-local" class="input" /><FieldError :errors="errors" field="held_at" /></div>
                <div><label class="field-label">{{ t('staff.cols.notes') }}</label><textarea v-model="session.notes" class="input" rows="3" /></div>
                <button class="btn-gold mt-2" :disabled="busy">{{ t('staff.detail.addSession') }}</button>
            </form>
        </Modal>

        <Modal :open="modal === 'payment'" :title="t('staff.detail.recordPayment')" @close="modal = null">
            <form class="grid gap-3" @submit.prevent="recordPayment">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="field-label">{{ t('staff.detail.amount', { currency: lookups.currency }) }}</label><input v-model="payment.amount" type="number" step="0.01" min="0" class="input" /><FieldError :errors="errors" field="amount" /></div>
                    <div><label class="field-label">{{ t('staff.detail.paidAt') }}</label><input v-model="payment.paid_at" type="datetime-local" class="input" /><FieldError :errors="errors" field="paid_at" /></div>
                </div>
                <div><label class="field-label">{{ t('staff.cols.note') }}</label><input v-model="payment.note" class="input" /></div>
                <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="payment.confirm" type="checkbox" class="check mt-0" /> {{ t('staff.detail.confirmNow') }}</label>
                <div v-if="payment.confirm"><label class="field-label">{{ t('staff.common.months') }}</label><input v-model.number="payment.months" type="number" min="1" max="24" class="input" /><FieldError :errors="errors" field="months" /></div>
                <p class="text-xs text-gray-500">{{ t('staff.common.termsLine') }}</p>
                <button class="btn-gold mt-2" :disabled="busy">{{ t('staff.detail.savePayment') }}</button>
            </form>
        </Modal>

        <Modal :open="modal === 'confirm'" :title="t('staff.detail.confirmPayment')" @close="modal = null">
            <form v-if="confirm.payment" class="grid gap-3" @submit.prevent="confirmPayment">
                <i18n-t keypath="staff.detail.confirmQuestion" tag="p" class="text-lg">
                    <template #amount><b>{{ formatMoney(confirm.payment.amount, confirm.payment.currency) }}</b></template>
                    <template #date>{{ formatDate(confirm.payment.paid_at) }}</template>
                </i18n-t>
                <div><label class="field-label">{{ t('staff.common.months') }}</label><input v-model.number="confirm.months" type="number" min="1" max="24" class="input" /><FieldError :errors="errors" field="months" /></div>
                <p class="text-xs text-gray-500">{{ t('staff.common.termsLine') }}</p>
                <button class="btn-gold mt-2" :disabled="busy">{{ t('staff.common.confirmActivate') }}</button>
            </form>
        </Modal>

        <Modal :open="modal === 'certificate'" :title="t('staff.detail.issueCertificate')" @close="modal = null">
            <form class="grid gap-3" @submit.prevent="issueCertificate">
                <div><label class="field-label">{{ t('staff.cols.course') }}</label><select v-model="cert.course_id" class="input"><option v-for="c in lookups.courses" :key="c.id" :value="c.id">{{ c.label }}</option></select><FieldError :errors="errors" field="course_id" /></div>
                <div><label class="field-label">{{ t('staff.detail.levelCompleted') }}</label>
                    <select v-if="levelsFor(cert.course_id).length" v-model.number="cert.level" class="input">
                        <option v-for="l in levelsFor(cert.course_id)" :key="l.id" :value="l.level_number">{{ l.level_number }} — {{ l.title }}</option></select>
                    <input v-else v-model.number="cert.level" type="number" min="1" class="input" />
                    <FieldError :errors="errors" field="level" /></div>
                <div><label class="field-label">{{ t('staff.detail.certLanguage') }}</label>
                    <select v-model="cert.locale" class="input">
                        <option value="">{{ t('staff.detail.parentsLanguage', { lang: langName(s.parent?.locale) }) }}</option>
                        <option value="ar">{{ t('staff.common.arabic') }}</option><option value="en">{{ t('staff.common.english') }}</option>
                    </select></div>
                <button class="btn-gold mt-2" :disabled="busy">{{ t('staff.detail.generatePdf') }}</button>
            </form>
        </Modal>

        <PaymentConfirmation :receipt="receipt" @close="receipt = null" />
    </div>
</template>
