<script setup>
// Book CRUD (EN + AR), availability toggle, "required for course" flag.
import { ref } from 'vue';
import api from '../../lib/api';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import FieldError from '../../components/FieldError.vue';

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

const fields = ['title_en', 'title_ar', 'author_en', 'author_ar', 'level', 'course_id', 'cover_url', 'is_available', 'is_required'];
const pick = (b) => Object.fromEntries(fields.map((f) => [f, b[f]]));

function openForm(b = null) {
    errors.value = {};
    editing.value = b ? { id: b.id, ...pick(b) } : { title_en: '', title_ar: '', author_en: '', author_ar: '', level: 1, course_id: '', cover_url: '', is_available: true, is_required: false };
}

function clean(p) {
    return { ...p, course_id: p.course_id || null, level: p.level || null, cover_url: p.cover_url || null };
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
    if (!window.confirm(`Delete "${b.title_en}"?`)) return;
    await api.delete(`/teacher/books/${b.id}`);
    load();
}
</script>

<template>
    <div class="mb-5 flex items-center justify-between">
        <h1 class="section-title mb-0">Books</h1>
        <button class="btn-gold" @click="openForm()"><Icon name="plus" :size="18" /> New book</button>
    </div>
    <Spinner v-if="!books" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Title</th><th>Author</th><th>Course · level</th><th>Required</th><th>Available</th><th></th></tr></thead>
                <tbody>
                    <tr v-for="b in books" :key="b.id">
                        <td><div class="font-semibold">{{ b.title_en }}</div><div class="font-ar text-xs text-gray-500" dir="rtl" lang="ar">{{ b.title_ar }}</div></td>
                        <td class="text-gray-600">{{ b.author_en }}</td>
                        <td>{{ courses.find((c) => c.id === b.course_id)?.title || '—' }}<span v-if="b.level"> · L{{ b.level }}</span></td>
                        <td><button class="pill" :class="b.is_required ? 'bg-brick-100 text-brick-700' : 'bg-gray-100 text-gray-500'" @click="flip(b, 'is_required')">{{ b.is_required ? 'Required' : 'Optional' }}</button></td>
                        <td><button class="pill" :class="b.is_available ? 'bg-brand-100 text-brand-700' : 'bg-gray-100 text-gray-500'" @click="flip(b, 'is_available')">{{ b.is_available ? 'Yes' : 'No' }}</button></td>
                        <td class="flex gap-1">
                            <button class="btn-outline btn-sm" @click="openForm(b)"><Icon name="edit" :size="16" /></button>
                            <button class="btn-ghost btn-sm text-brick-500" @click="remove(b)"><Icon name="trash" :size="16" /></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <Modal :open="!!editing" :title="editing?.id ? 'Edit book' : 'New book'" @close="editing = null">
        <form v-if="editing" class="grid gap-3" @submit.prevent="save">
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">Title (English)</label><input v-model="editing.title_en" class="input" /><FieldError :errors="errors" field="title_en" /></div>
                <div><label class="field-label">Title (Arabic)</label><input v-model="editing.title_ar" class="input font-ar" dir="rtl" lang="ar" /><FieldError :errors="errors" field="title_ar" /></div>
                <div><label class="field-label">Author (English)</label><input v-model="editing.author_en" class="input" /></div>
                <div><label class="field-label">Author (Arabic)</label><input v-model="editing.author_ar" class="input font-ar" dir="rtl" lang="ar" /></div>
                <div><label class="field-label">Course</label><select v-model="editing.course_id" class="input"><option value="">— general library —</option><option v-for="c in courses" :key="c.id" :value="c.id">{{ c.title }}</option></select></div>
                <div><label class="field-label">Level</label><input v-model.number="editing.level" type="number" min="1" class="input" /></div>
            </div>
            <div><label class="field-label">Cover image URL</label><input v-model="editing.cover_url" class="input" /><FieldError :errors="errors" field="cover_url" /></div>
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="editing.is_required" type="checkbox" class="check mt-0" /> Required for this course</label>
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="editing.is_available" type="checkbox" class="check mt-0" /> Available</label>
            <button class="btn-gold mt-2" :disabled="busy">Save book</button>
        </form>
    </Modal>
</template>
