<script setup>
// Book CRUD (EN + AR), availability toggle, "required for course" flag.
import { ref } from 'vue';
import api from '../../lib/api';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import FieldError from '../../components/FieldError.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const books = ref(null);
const courses = ref([]);
const editing = ref(null);
const errors = ref({});
const busy = ref(false);

async function load() {
    books.value = (await api.get('/teacher/books')).data.books;
}
load();
api.get('/teacher/lookups').then(({ data }) => (courses.value = data.courses));

const fields = ['title_en', 'title_ar', 'author_en', 'author_ar', 'level', 'course_id', 'cover_url', 'link_url', 'is_available', 'is_required'];
const pick = (b) => Object.fromEntries(fields.map((f) => [f, b[f]]));

function openForm(b = null) {
    errors.value = {};
    editing.value = b ? { id: b.id, ...pick(b) } : { title_en: '', title_ar: '', author_en: '', author_ar: '', level: 1, course_id: '', cover_url: '', link_url: '', is_available: true, is_required: false };
}

function clean(p) {
    return { ...p, course_id: p.course_id || null, level: p.level || null, cover_url: p.cover_url || null, link_url: p.link_url?.trim() || null };
}

async function save() {
    busy.value = true;
    errors.value = {};
    try {
        const { id, ...payload } = editing.value;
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
    <Spinner v-if="!books" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ t('staff.cols.title') }}</th><th>{{ t('staff.cols.author') }}</th><th>{{ t('staff.cols.courseLevel') }}</th><th>{{ t('staff.cols.required') }}</th><th>{{ t('staff.cols.available') }}</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="b in books" :key="b.id">
                        <td><div class="font-semibold" dir="ltr" lang="en">{{ b.title_en }}</div><div class="font-ar text-xs text-gray-500" dir="rtl" lang="ar">{{ b.title_ar }}</div>
                            <a v-if="b.link_url" :href="b.link_url" target="_blank" rel="noopener noreferrer" class="mt-1 inline-flex items-center gap-1 text-xs font-semibold text-brand-600 underline"><Icon name="link" :size="14" /> {{ t('staff.books.openLink') }}</a></td>
                        <td class="text-gray-600">{{ b.author }}</td>
                        <td>{{ courses.find((c) => c.id === b.course_id)?.title || '—' }}<span v-if="b.level"> · {{ t('staff.common.levelShort', { n: b.level }) }}</span></td>
                        <td><button class="pill" :class="b.is_required ? 'bg-brick-100 text-brick-700' : 'bg-gray-100 text-gray-500'" @click="flip(b, 'is_required')">{{ b.is_required ? t('staff.cols.required') : t('staff.books.optional') }}</button></td>
                        <td><button class="pill" :class="b.is_available ? 'bg-brand-100 text-brand-700' : 'bg-gray-100 text-gray-500'" @click="flip(b, 'is_available')">{{ b.is_available ? t('staff.common.yes') : t('staff.common.no') }}</button></td>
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
                <div><label class="field-label">{{ t('staff.books.authorEn') }}</label><input v-model="editing.author_en" class="input" dir="ltr" lang="en" /></div>
                <div><label class="field-label">{{ t('staff.books.authorAr') }}</label><input v-model="editing.author_ar" class="input font-ar" dir="rtl" lang="ar" /></div>
                <div><label class="field-label">{{ t('staff.cols.course') }}</label><select v-model="editing.course_id" class="input"><option value="">{{ t('staff.books.generalLibrary') }}</option><option v-for="c in courses" :key="c.id" :value="c.id">{{ c.title }}</option></select></div>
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
