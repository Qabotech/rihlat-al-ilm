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

const props = defineProps({ id: { type: String, required: true } });
const auth = useAuthStore();
const router = useRouter();

const data = ref(null);
const lookups = ref({ courses: [], teachers: [], currency: 'SAR', default_months: 3 });
const loading = ref(true);
const errors = ref({});
const busy = ref(false);
const modal = ref(null); // 'edit' | 'session' | 'payment' | 'confirm' | 'certificate'
const receipt = ref(null); // payment confirmation screen data

const today = () => new Date().toISOString().slice(0, 16);
const edit = reactive({ child_name: '', child_dob: '', course_id: '', current_level: 1, phone: '', teacher_id: '' });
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
    if (which === 'edit') Object.assign(edit, { child_name: st.child_name, child_dob: st.child_dob || '', course_id: st.course_id || '', current_level: st.current_level, phone: st.parent?.phone || '', teacher_id: st.teacher_id || '' });
    if (which === 'session') Object.assign(session, { course_id: st.course_id || '', held_at: today(), notes: '' });
    if (which === 'payment') Object.assign(payment, { amount: '', paid_at: today(), note: '', confirm: true, months: lookups.value.default_months });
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

const saveEdit = () => run(async () => {
    const payload = { ...edit, course_id: edit.course_id || null, child_dob: edit.child_dob || null, phone: edit.phone || null };
    if (!auth.isAdmin) delete payload.teacher_id;
    else payload.teacher_id = edit.teacher_id || null;
    await api.patch(`/teacher/students/${props.id}`, payload);
});
const addSession = () => run(() => api.post(`/teacher/students/${props.id}/sessions`, session));
const removeSession = (id) => confirmDelete('Delete this session?') && run(() => api.delete(`/teacher/sessions/${id}`));
const recordPayment = () => run(async () => {
    const { data: res } = await api.post(`/teacher/students/${props.id}/payments`, { ...payment, months: payment.confirm ? payment.months : null });
    receipt.value = { ...res, child_name: s.value.child_name };
});
const confirmPayment = () => run(async () => {
    const { data: res } = await api.post(`/teacher/payments/${confirm.payment.id}/confirm`, { months: confirm.months });
    receipt.value = { ...res, child_name: s.value.child_name };
});
const issueCertificate = () => run(() => api.post('/teacher/certificates', { student_id: s.value.id, ...cert, locale: cert.locale || null }));
const deleteStudent = () => confirmDelete(`Delete ${s.value.child_name} and the parent account? This cannot be undone.`)
    && api.delete(`/teacher/students/${props.id}`).then(() => router.push({ name: 'teacher.students' }));

function confirmDelete(msg) {
    return window.confirm(msg);
}
</script>

<template>
    <Spinner v-if="loading && !data" />
    <div v-else-if="data" class="space-y-6">
        <RouterLink :to="{ name: 'teacher.students' }" class="btn-ghost btn-sm px-0"><Icon name="chevron" :size="16" class="rotate-180" /> Back to students</RouterLink>

        <section class="hero-surface flex flex-wrap items-center justify-between gap-4 rounded-card p-6 text-white shadow-card">
            <div>
                <h1 class="text-2xl font-bold text-gold-500">{{ s.child_name }}</h1>
                <p class="text-white/85">{{ s.course?.title_en || 'No course' }} · Level {{ s.current_level }}</p>
                <p class="text-sm text-white/70">Parent: {{ s.parent?.name }} · {{ s.parent?.email }} · {{ s.parent?.locale === 'ar' ? 'Arabic' : 'English' }}</p>
                <p v-if="auth.isAdmin" class="text-sm text-white/70">Teacher: {{ s.teacher_name || 'Unassigned' }}</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <button class="btn-outline-light btn-sm" @click="open('edit')"><Icon name="edit" :size="16" /> Edit</button>
                <button class="btn-gold btn-sm" @click="open('session')"><Icon name="calendar" :size="16" /> Add session</button>
                <button class="btn-gold btn-sm" @click="open('payment')"><Icon name="wallet" :size="16" /> Record payment</button>
                <button class="btn-gold btn-sm" @click="open('certificate')"><Icon name="award" :size="16" /> Issue certificate</button>
            </div>
        </section>

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <div class="card flex items-center gap-3"><span class="badge-icon bg-brand-500"><Icon name="courses" /></span><div><p class="muted">Level</p><p class="text-2xl font-bold text-brand-600">{{ s.current_level }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-ocean-500"><Icon name="calendar" /></span><div><p class="muted">Sessions</p><p class="text-2xl font-bold text-brand-600">{{ s.sessions_count }}</p></div></div>
            <div class="card flex items-center gap-3"><span class="badge-icon bg-gold-500 !text-brand-900"><Icon name="wallet" /></span><div><p class="muted">Total paid</p><p class="text-2xl font-bold text-brand-600">{{ formatMoney(data.total_paid, data.currency) }}</p></div></div>
            <div class="card"><p class="muted">Subscription</p><StatusPill :status="s.subscription_status" english class="mt-1" />
                <p v-if="s.subscription?.end_at" class="mt-1 text-xs text-gray-500">{{ formatDate(s.subscription.start_at) }} → {{ formatDate(s.subscription.end_at) }}</p></div>
        </div>

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="card">
                <h2 class="card-title">Payment history</h2>
                <ul class="divide-y divide-gray-100">
                    <li v-for="p in data.payments" :key="p.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div>
                            <p class="font-bold">{{ formatMoney(p.amount, p.currency) }}</p>
                            <p class="text-xs text-gray-500">{{ formatDate(p.paid_at) }}<template v-if="p.note"> · {{ p.note }}</template></p>
                            <p v-if="p.confirmed" class="text-xs text-gray-400">Confirmed {{ formatDate(p.confirmed_at) }} by {{ p.confirmed_by }}</p>
                        </div>
                        <span v-if="p.confirmed" class="pill-active">Confirmed</span>
                        <button v-else class="btn-primary btn-sm" @click="open('confirm', p)">Confirm</button>
                    </li>
                    <li v-if="!data.payments.length" class="py-4 text-gray-400">No payments yet.</li>
                </ul>
            </section>

            <section class="card">
                <h2 class="card-title">Certificates</h2>
                <ul class="divide-y divide-gray-100">
                    <li v-for="c in data.certificates" :key="c.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                        <div><p class="font-semibold">{{ c.course_title }} · Level {{ c.level }}</p>
                            <p class="text-xs text-gray-500">{{ c.number }} · {{ formatDate(c.issued_at) }} · {{ c.locale === 'ar' ? 'Arabic' : 'English' }}</p></div>
                        <a :href="downloadUrl(c.download_url)" class="btn-outline btn-sm" download><Icon name="download" :size="16" /> PDF</a>
                    </li>
                    <li v-if="!data.certificates.length" class="py-4 text-gray-400">No certificates yet.</li>
                </ul>
            </section>
        </div>

        <section class="card">
            <h2 class="card-title">Sessions</h2>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>#</th><th>Course</th><th>Date</th><th>Notes</th><th></th></tr></thead>
                    <tbody>
                        <tr v-for="x in data.sessions" :key="x.id">
                            <td>{{ x.session_number }}</td><td>{{ x.course_title }}</td><td>{{ formatDate(x.held_at) }}</td><td class="text-gray-600">{{ x.notes }}</td>
                            <td><button class="btn-ghost btn-sm text-brick-500" @click="removeSession(x.id)" aria-label="Delete"><Icon name="trash" :size="16" /></button></td>
                        </tr>
                        <tr v-if="!data.sessions.length"><td colspan="5" class="py-6 text-center text-gray-400">No sessions recorded.</td></tr>
                    </tbody>
                </table>
            </div>
        </section>

        <section class="card">
            <h2 class="card-title">Subscription history</h2>
            <ul class="text-sm">
                <li v-for="x in data.subscriptions" :key="x.id" class="flex flex-wrap justify-between gap-2 border-b border-gray-100 py-2">
                    <StatusPill :status="x.status" english />
                    <span class="text-gray-500">{{ x.start_at ? formatDate(x.start_at) : '—' }} → {{ x.end_at ? formatDate(x.end_at) : '—' }}</span>
                    <span>{{ formatMoney(x.amount, data.currency) }}</span>
                </li>
            </ul>
        </section>

        <button class="btn-danger btn-sm" @click="deleteStudent"><Icon name="trash" :size="16" /> Delete student</button>

        <!-- Modals -->
        <Modal :open="modal === 'edit'" title="Edit student" @close="modal = null">
            <form class="grid gap-3" @submit.prevent="saveEdit">
                <div><label class="field-label">Child's name</label><input v-model="edit.child_name" class="input" /><FieldError :errors="errors" field="child_name" /></div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="field-label">Date of birth</label><input v-model="edit.child_dob" type="date" class="input" /></div>
                    <div><label class="field-label">Parent phone</label><input v-model="edit.phone" class="input" /></div>
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="field-label">Course</label><select v-model="edit.course_id" class="input"><option value="">— none —</option><option v-for="c in lookups.courses" :key="c.id" :value="c.id">{{ c.title }}</option></select></div>
                    <div><label class="field-label">Current level</label>
                        <select v-if="levelsFor(edit.course_id).length" v-model.number="edit.current_level" class="input">
                            <option v-for="l in levelsFor(edit.course_id)" :key="l.id" :value="l.level_number">{{ l.level_number }} — {{ l.title_en }}</option></select>
                        <input v-else v-model.number="edit.current_level" type="number" min="1" class="input" />
                        <FieldError :errors="errors" field="current_level" /></div>
                </div>
                <div v-if="auth.isAdmin"><label class="field-label">Teacher</label>
                    <select v-model="edit.teacher_id" class="input"><option value="">— unassigned —</option><option v-for="t in lookups.teachers" :key="t.id" :value="t.id">{{ t.name }}</option></select></div>
                <button class="btn-gold mt-2" :disabled="busy">Save</button>
            </form>
        </Modal>

        <Modal :open="modal === 'session'" title="Add session" @close="modal = null">
            <form class="grid gap-3" @submit.prevent="addSession">
                <div><label class="field-label">Course</label><select v-model="session.course_id" class="input"><option v-for="c in lookups.courses" :key="c.id" :value="c.id">{{ c.title }}</option></select><FieldError :errors="errors" field="course_id" /></div>
                <div><label class="field-label">Held at</label><input v-model="session.held_at" type="datetime-local" class="input" /><FieldError :errors="errors" field="held_at" /></div>
                <div><label class="field-label">Notes</label><textarea v-model="session.notes" class="input" rows="3" /></div>
                <button class="btn-gold mt-2" :disabled="busy">Add session</button>
            </form>
        </Modal>

        <Modal :open="modal === 'payment'" title="Record payment" @close="modal = null">
            <form class="grid gap-3" @submit.prevent="recordPayment">
                <div class="grid gap-3 sm:grid-cols-2">
                    <div><label class="field-label">Amount ({{ lookups.currency }})</label><input v-model="payment.amount" type="number" step="0.01" min="0" class="input" /><FieldError :errors="errors" field="amount" /></div>
                    <div><label class="field-label">Paid at</label><input v-model="payment.paid_at" type="datetime-local" class="input" /><FieldError :errors="errors" field="paid_at" /></div>
                </div>
                <div><label class="field-label">Note</label><input v-model="payment.note" class="input" /></div>
                <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="payment.confirm" type="checkbox" class="check mt-0" /> Confirm now and activate the subscription</label>
                <div v-if="payment.confirm"><label class="field-label">Subscription period (months)</label><input v-model.number="payment.months" type="number" min="1" max="24" class="input" /><FieldError :errors="errors" field="months" /></div>
                <p class="text-xs text-gray-500">Payments are governed by the Terms of Service.</p>
                <button class="btn-gold mt-2" :disabled="busy">Save payment</button>
            </form>
        </Modal>

        <Modal :open="modal === 'confirm'" title="Confirm payment" @close="modal = null">
            <form v-if="confirm.payment" class="grid gap-3" @submit.prevent="confirmPayment">
                <p class="text-lg">Confirm <b>{{ formatMoney(confirm.payment.amount, confirm.payment.currency) }}</b> paid on {{ formatDate(confirm.payment.paid_at) }}?</p>
                <div><label class="field-label">Subscription period (months)</label><input v-model.number="confirm.months" type="number" min="1" max="24" class="input" /><FieldError :errors="errors" field="months" /></div>
                <p class="text-xs text-gray-500">Payments are governed by the Terms of Service.</p>
                <button class="btn-gold mt-2" :disabled="busy">Confirm and activate</button>
            </form>
        </Modal>

        <Modal :open="modal === 'certificate'" title="Issue certificate" @close="modal = null">
            <form class="grid gap-3" @submit.prevent="issueCertificate">
                <div><label class="field-label">Course</label><select v-model="cert.course_id" class="input"><option v-for="c in lookups.courses" :key="c.id" :value="c.id">{{ c.title }}</option></select><FieldError :errors="errors" field="course_id" /></div>
                <div><label class="field-label">Level completed</label>
                    <select v-if="levelsFor(cert.course_id).length" v-model.number="cert.level" class="input">
                        <option v-for="l in levelsFor(cert.course_id)" :key="l.id" :value="l.level_number">{{ l.level_number }} — {{ l.title_en }}</option></select>
                    <input v-else v-model.number="cert.level" type="number" min="1" class="input" />
                    <FieldError :errors="errors" field="level" /></div>
                <div><label class="field-label">Certificate language</label>
                    <select v-model="cert.locale" class="input">
                        <option value="">Parent's language ({{ s.parent?.locale === 'ar' ? 'Arabic' : 'English' }})</option>
                        <option value="ar">Arabic</option><option value="en">English</option>
                    </select></div>
                <button class="btn-gold mt-2" :disabled="busy">Generate PDF</button>
            </form>
        </Modal>

        <PaymentConfirmation :receipt="receipt" @close="receipt = null" />
    </div>
</template>
