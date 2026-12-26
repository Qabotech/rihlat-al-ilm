<script setup>
// Course CRUD: English-labelled form that takes BOTH English and Arabic values,
// with an ordered level track and an availability toggle.
import { ref } from 'vue';
import api from '../../lib/api';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import FieldError from '../../components/FieldError.vue';

const courses = ref(null);
const editing = ref(null);
const errors = ref({});
const busy = ref(false);

async function load() {
    courses.value = (await api.get('/teacher/courses')).data.courses;
}
load();

function openForm(c = null) {
    errors.value = {};
    editing.value = c
        ? { id: c.id, title_en: c.title_en, title_ar: c.title_ar, description_en: c.description_en || '', description_ar: c.description_ar || '', is_available: c.is_available,
            levels: c.levels.map((l) => ({ title_en: l.title_en, title_ar: l.title_ar })) }
        : { title_en: '', title_ar: '', description_en: '', description_ar: '', is_available: true, levels: [{ title_en: '', title_ar: '' }] };
}

async function save() {
    busy.value = true;
    errors.value = {};
    try {
        const { id, ...payload } = editing.value;
        id ? await api.put(`/teacher/courses/${id}`, payload) : await api.post('/teacher/courses', payload);
        editing.value = null;
        load();
    } catch (e) {
        errors.value = e.fieldErrors || {};
    } finally {
        busy.value = false;
    }
}

async function toggle(c) {
    await api.put(`/teacher/courses/${c.id}`, {
        title_en: c.title_en, title_ar: c.title_ar, description_en: c.description_en, description_ar: c.description_ar,
        is_available: !c.is_available, levels: c.levels.map((l) => ({ title_en: l.title_en, title_ar: l.title_ar })),
    });
    load();
}

async function remove(c) {
    if (!window.confirm(`Delete "${c.title_en}"? Sessions and certificates for it will be removed too.`)) return;
    await api.delete(`/teacher/courses/${c.id}`);
    load();
}

const move = (i, d) => {
    const l = editing.value.levels;
    const j = i + d;
    if (j < 0 || j >= l.length) return;
    [l[i], l[j]] = [l[j], l[i]];
};
</script>

<template>
    <div class="mb-5 flex items-center justify-between">
        <h1 class="section-title mb-0">Courses</h1>
        <button class="btn-gold" @click="openForm()"><Icon name="plus" :size="18" /> New course</button>
    </div>
    <Spinner v-if="!courses" />
    <div v-else class="grid gap-5 md:grid-cols-2">
        <article v-for="c in courses" :key="c.id" class="card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-brand-700">{{ c.title_en }}</h2>
                    <p class="font-ar text-brand-500" dir="rtl" lang="ar">{{ c.title_ar }}</p>
                </div>
                <span :class="c.is_available ? 'pill-active' : 'pill-expired'">{{ c.is_available ? 'Available' : 'Hidden' }}</span>
            </div>
            <p class="mt-2 text-sm text-gray-600">{{ c.description_en }}</p>
            <ol class="mt-3 space-y-1 text-sm">
                <li v-for="l in c.levels" :key="l.id" class="flex justify-between gap-2">
                    <span><b class="text-brand-500">{{ l.level_number }}.</b> {{ l.title_en }}</span>
                    <span class="font-ar text-gray-500" dir="rtl" lang="ar">{{ l.title_ar }}</span>
                </li>
            </ol>
            <p class="mt-2 text-xs text-gray-400">{{ c.books_count }} books</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button class="btn-outline btn-sm" @click="openForm(c)"><Icon name="edit" :size="16" /> Edit</button>
                <button class="btn-ghost btn-sm" @click="toggle(c)">{{ c.is_available ? 'Hide' : 'Make available' }}</button>
                <button class="btn-ghost btn-sm text-brick-500" @click="remove(c)"><Icon name="trash" :size="16" /></button>
            </div>
        </article>
    </div>

    <Modal :open="!!editing" :title="editing?.id ? 'Edit course' : 'New course'" @close="editing = null">
        <form v-if="editing" class="grid gap-3" @submit.prevent="save">
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">Title (English)</label><input v-model="editing.title_en" class="input" /><FieldError :errors="errors" field="title_en" /></div>
                <div><label class="field-label">Title (Arabic)</label><input v-model="editing.title_ar" class="input font-ar" dir="rtl" lang="ar" /><FieldError :errors="errors" field="title_ar" /></div>
            </div>
            <div><label class="field-label">Description (English)</label><textarea v-model="editing.description_en" rows="2" class="input" /></div>
            <div><label class="field-label">Description (Arabic)</label><textarea v-model="editing.description_ar" rows="2" class="input font-ar" dir="rtl" lang="ar" /></div>
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="editing.is_available" type="checkbox" class="check mt-0" /> Available to parents</label>

            <div>
                <p class="field-label">Level track (in order)</p>
                <div v-for="(l, i) in editing.levels" :key="i" class="mb-2 flex items-center gap-2">
                    <span class="w-6 text-center font-bold text-brand-500">{{ i + 1 }}</span>
                    <input v-model="l.title_en" class="input" placeholder="English" />
                    <input v-model="l.title_ar" class="input font-ar" dir="rtl" lang="ar" placeholder="عربي" />
                    <button type="button" class="btn-ghost btn-sm px-2" @click="move(i, -1)" aria-label="Up">↑</button>
                    <button type="button" class="btn-ghost btn-sm px-2 text-brick-500" @click="editing.levels.splice(i, 1)" aria-label="Remove">✕</button>
                </div>
                <FieldError :errors="errors" field="levels" />
                <button type="button" class="btn-ghost btn-sm" @click="editing.levels.push({ title_en: '', title_ar: '' })"><Icon name="plus" :size="16" /> Add level</button>
            </div>
            <button class="btn-gold mt-2" :disabled="busy">Save course</button>
        </form>
    </Modal>
</template>
