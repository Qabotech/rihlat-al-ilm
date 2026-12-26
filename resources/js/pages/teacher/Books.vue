<script setup>
// Book CRUD (EN + AR), availability toggle, "required for course" flag.
// Teachers manage their own books and are offered the academy catalogue;
// the admin's books form that catalogue.
import { computed, ref } from 'vue';
import { useAuthStore } from '../../stores/auth';
import api from '../../lib/api';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import FieldError from '../../components/FieldError.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const auth = useAuthStore();
const books = ref(null);
const courses = ref([]);
const recommended = ref([]);
const editing = ref(null);
const errors = ref({});
const busy = ref(false);
const adding = ref(null);
const notice = ref('');

async function load() {
    books.value = (await api.get('/teacher/books')).data.books;
    if (!auth.isAdmin) recommended.value = (await api.get('/teacher/catalogue')).data.books;
}
load();

async function addFromCatalogue(b) {
    adding.value = b.id;
    try {
        const { data } = await api.post(`/teacher/catalogue/books/${b.id}`);
        notice.value = data.message;
        editing.value = null;
        await load();
    } finally {
        adding.value = null;
    }
}

// A book can only join a course with the same owner: for the admin, the
// catalogue's courses or the book's teacher's courses.
const courseOptions = computed(() => {
    if (!auth.isAdmin || !editing.value) return courses.value;
    const owner = editing.value.teacher_id ?? null;
    return courses.value.filter((c) => (c.teacher_id ?? null) === owner);
});

// While a teacher types a new book title, offer matching catalogue books.
const suggestions = computed(() => {
    const e = editing.value;
    if (!e || e.id || auth.isAdmin) return [];
    const words = [e.title_en, e.title_ar].map((s) => (s || '').trim().toLowerCase()).filter((s) => s.length >= 2);
    if (!words.length) return [];
    return recommended.value.filter((b) => words.some((w) => b.title_en.toLowerCase().includes(w) || b.title_ar.includes(w))).slice(0, 3);
});
api.get('/teacher/lookups').then(({ data }) => (courses.value = data.courses));

const fields = ['title_en', 'title_ar', 'author_en', 'author_ar', 'level', 'course_id', 'cover_url', 'link_url', 'is_available', 'is_required'];
const pick = (b) => Object.fromEntries(fields.map((f) => [f, b[f]]));

function openForm(b = null) {
    errors.value = {};
    editing.value = b ? { id: b.id, teacher_id: b.teacher_id, ...pick(b) } : { title_en: '', title_ar: '', author_en: '', author_ar: '', level: 1, course_id: '', cover_url: '', link_url: '', is_available: true, is_required: false };
}

function clean(p) {
    return { ...p, course_id: p.course_id || null, level: p.level || null, cover_url: p.cover_url || null, link_url: p.link_url?.trim() || null };
}

async function save() {
    busy.value = true;
    errors.value = {};
    try {
        const { id, teacher_id, ...payload } = editing.value;
        id ? await api.put(`/teacher/books/${id}`, clean(payload)) : await api.post('/teacher/books', clean(payload));
        editing.value = null;
        load();
    } catch (e) {
        errors.value = e.fieldErrors || {};
    } finally {
        busy.value = false;
    }
}

async function flip(b, field) {
    await api.put(`/teacher/books/${b.id}`, clean({ ...pick(b), [field]: !b[field] }));
    load();
}

async function remove(b) {
    if (!window.confirm(t('staff.books.deleteConfirm', { title: b.title }))) return;
    await api.delete(`/teacher/books/${b.id}`);
    load();
}
</script>

<template>
    <div class="mb-5 flex items-center justify-between">
        <h1 class="section-title mb-0">{{ t('staff.nav.books') }}</h1>
        <button class="btn-gold" @click="openForm()"><Icon name="plus" :size="18" /> {{ t('staff.books.new') }}</button>
    </div>
    <p class="-mt-3 mb-5 text-sm text-gray-600">{{ auth.isAdmin ? t('staff.catalogue.adminBooks') : t('staff.catalogue.teacherBooks') }}</p>
    <p v-if="notice" class="mb-4 flex items-center justify-between gap-3 rounded-2xl bg-brand-50 p-3 text-sm text-brand-700" role="status">
        {{ notice }} <button class="btn-ghost btn-sm" :aria-label="t('common.close')" @click="notice = ''"><Icon name="x" :size="16" /></button>
    </p>

    <section v-if="recommended.length" class="mb-6 rounded-card border-2 border-dashed border-gold-300 bg-gold-50/60 p-4 sm:p-5">
        <h2 class="text-lg font-bold text-brand-700">{{ t('staff.catalogue.booksTitle') }}</h2>
        <p class="mb-3 text-sm text-gray-600">{{ t('staff.catalogue.booksHint') }}</p>
        <div class="grid gap-3 md:grid-cols-2">
            <article v-for="b in recommended" :key="b.id" class="flex items-start justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm">
                <div class="min-w-0">
                    <h3 class="font-bold text-brand-700">{{ b.title }}</h3>
                    <p class="text-xs text-gray-500"><span v-if="b.author">{{ b.author }}</span><span v-if="b.course_title"> · {{ t('staff.catalogue.for', { course: b.course_title }) }}</span><span v-if="b.level"> · {{ t('staff.common.levelShort', { n: b.level }) }}</span></p>
                </div>
                <button class="btn-gold btn-sm shrink-0" :disabled="adding === b.id" @click="addFromCatalogue(b)"><Icon name="plus" :size="16" /> {{ t('staff.catalogue.addBook') }}</button>
            </article>
        </div>
    </section>

    <Spinner v-if="!books" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ t('staff.cols.title') }}</th><th>{{ t('staff.cols.author') }}</th><th>{{ t('staff.cols.courseLevel') }}</th><th>{{ t('staff.cols.required') }}</th><th>{{ t('staff.cols.available') }}</th><th v-if="auth.isAdmin">{{ t('staff.catalogue.owner') }}</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="b in books" :key="b.id">
                        <td><div class="font-semibold" dir="ltr" lang="en">{{ b.title_en }}</div><div class="font-ar text-xs text-gray-500" dir="rtl" lang="ar">{{ b.title_ar }}</div>
                            <a v-if="b.link_url" :href="b.link_url" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-brand-600 underline"><Icon name="link" :size="14" /> {{ t('staff.books.openLink') }}</a></td>
                        <td class="text-gray-600">{{ b.author }}</td>
                        <td>{{ b.course_title || '—' }}<span v-if="b.level"> · {{ t('staff.common.levelShort', { n: b.level }) }}</span></td>
                        <td><button class="pill" :class="b.is_required ? 'bg-brick-100 text-brick-700' : 'bg-gray-100 text-gray-500'" @click="flip(b, 'is_required')">{{ b.is_required ? t('staff.cols.required') : t('staff.books.optional') }}</button></td>
                        <td><button class="pill" :class="b.is_available ? 'bg-brand-100 text-brand-700' : 'bg-gray-100 text-gray-500'" @click="flip(b, 'is_available')">{{ b.is_available ? t('staff.common.yes') : t('staff.common.no') }}</button></td>
                        <td v-if="auth.isAdmin"><span class="pill" :class="b.teacher_id ? 'bg-gray-100 text-gray-600' : 'bg-gold-100 text-gold-700'">{{ b.teacher_id ? b.teacher_name : t('staff.catalogue.academy') }}</span></td>
                        <td class="flex gap-1">
                            <button class="btn-outline btn-sm" @click="openForm(b)" :aria-label="t('staff.common.edit')"><Icon name="edit" :size="16" /></button>
                            <button class="btn-ghost btn-sm text-brick-500" @click="remove(b)" :aria-label="t('staff.common.delete')"><Icon name="trash" :size="16" /></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <Modal :open="!!editing" :title="editing?.id ? t('staff.books.editTitle') : t('staff.books.new')" @close="editing = null">
        <form v-if="editing" class="grid gap-3" @submit.prevent="save">
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.books.titleEn') }}</label><input v-model="editing.title_en" class="input" dir="ltr" lang="en" /><FieldError :errors="errors" field="title_en" /></div>
                <div><label class="field-label">{{ t('staff.books.titleAr') }}</label><input v-model="editing.title_ar" class="input font-ar" dir="rtl" lang="ar" /><FieldError :errors="errors" field="title_ar" /></div>
                <div v-if="suggestions.length" class="rounded-2xl border border-gold-300 bg-gold-50 p-3 sm:col-span-2" role="status">
                    <p class="text-sm font-bold text-brand-700">{{ t('staff.catalogue.suggestTitle') }}</p>
                    <div v-for="s in suggestions" :key="s.id" class="flex items-center justify-between gap-2 border-t border-gold-100 py-2 first:border-t-0">
                        <span class="min-w-0 text-sm"><b>{{ s.title }}</b> <span v-if="s.author" class="text-xs text-gray-500">· {{ s.author }}</span></span>
                        <button type="button" class="btn-gold btn-sm shrink-0" :disabled="adding === s.id" @click="addFromCatalogue(s)">{{ t('staff.catalogue.use') }}</button>
                    </div>
                </div>
                <div><label class="field-label">{{ t('staff.books.authorEn') }}</label><input v-model="editing.author_en" class="input" dir="ltr" lang="en" /></div>
                <div><label class="field-label">{{ t('staff.books.authorAr') }}</label><input v-model="editing.author_ar" class="input font-ar" dir="rtl" lang="ar" /></div>
                <div><label class="field-label">{{ t('staff.cols.course') }}</label><select v-model="editing.course_id" class="input"><option value="">{{ t('staff.books.generalLibrary') }}</option><option v-for="c in courseOptions" :key="c.id" :value="c.id">{{ c.label }}</option></select><FieldError :errors="errors" field="course_id" /></div>
                <div><label class="field-label">{{ t('staff.cols.level') }}</label><input v-model.number="editing.level" type="number" min="1" class="input" /></div>
            </div>
            <div><label class="field-label">{{ t('staff.books.coverUrl') }}</label><input v-model="editing.cover_url" class="input" dir="ltr" /><FieldError :errors="errors" field="cover_url" /></div>
            <div><label class="field-label">{{ t('staff.books.linkUrl') }}</label><input v-model="editing.link_url" type="url" inputmode="url" class="input" dir="ltr" placeholder="https://" /><p class="mt-1 text-xs text-gray-500">{{ t('staff.books.linkHint') }}</p><FieldError :errors="errors" field="link_url" /></div>
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="editing.is_required" type="checkbox" class="check mt-0" /> {{ t('staff.books.requiredForCourse') }}</label>
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="editing.is_available" type="checkbox" class="check mt-0" /> {{ t('staff.cols.available') }}</label>
            <button class="btn-gold mt-2" :disabled="busy">{{ t('staff.books.save') }}</button>
        </form>
    </Modal>
</template>
