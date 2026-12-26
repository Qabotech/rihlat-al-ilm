<script setup>
// Course CRUD: a form that takes BOTH English and Arabic values,
// with an ordered level track and an availability toggle.
// Teachers manage their own courses and are offered the academy catalogue;
// the admin's courses form that catalogue.
import { computed, ref } from 'vue';
import { useAuthStore } from '../../stores/auth';
import api from '../../lib/api';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import Spinner from '../../components/Spinner.vue';
import FieldError from '../../components/FieldError.vue';
import { useI18n } from 'vue-i18n';
import { formatMoney } from '../../i18n';

const { t } = useI18n();

const auth = useAuthStore();
const courses = ref(null);
const recommended = ref([]);
const editing = ref(null);
const errors = ref({});
const busy = ref(false);
const adding = ref(null);
const notice = ref('');

async function load() {
    courses.value = (await api.get('/teacher/courses')).data.courses;
    if (!auth.isAdmin) recommended.value = (await api.get('/teacher/catalogue')).data.courses;
}
load();

// Add a catalogue course (a copy with its levels and books) to the teacher's own.
async function addFromCatalogue(c) {
    adding.value = c.id;
    try {
        const { data } = await api.post(`/teacher/catalogue/courses/${c.id}`);
        notice.value = data.message;
        editing.value = null;
        await load();
    } finally {
        adding.value = null;
    }
}

// While a teacher types a new course title, offer matching catalogue courses.
const suggestions = computed(() => {
    const e = editing.value;
    if (!e || e.id || auth.isAdmin) return [];
    const words = [e.title_en, e.title_ar].map((s) => (s || '').trim().toLowerCase()).filter((s) => s.length >= 2);
    if (!words.length) return [];
    return recommended.value.filter((c) => words.some((w) => c.title_en.toLowerCase().includes(w) || c.title_ar.includes(w))).slice(0, 3);
});

// One row of the level track: titles, price and minimum sessions (both optional).
const levelForm = (l = {}) => ({ title_en: l.title_en || '', title_ar: l.title_ar || '', price: l.price ?? '', min_sessions: l.min_sessions ?? '' });
const levelPayload = (l) => ({ ...l, price: l.price === '' || l.price == null ? null : Number(l.price), min_sessions: l.min_sessions === '' || l.min_sessions == null ? null : Number(l.min_sessions) });
const currency = ref('EUR');
api.get('/teacher/lookups').then(({ data }) => (currency.value = data.currency));

function openForm(c = null) {
    errors.value = {};
    editing.value = c
        ? { id: c.id, title_en: c.title_en, title_ar: c.title_ar, description_en: c.description_en || '', description_ar: c.description_ar || '', is_available: c.is_available,
            levels: c.levels.map(levelForm) }
        : { title_en: '', title_ar: '', description_en: '', description_ar: '', is_available: true, levels: [levelForm()] };
}

async function save() {
    busy.value = true;
    errors.value = {};
    try {
        const { id, ...form } = editing.value;
        const payload = { ...form, levels: form.levels.map(levelPayload) };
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
        is_available: !c.is_available, levels: c.levels.map((l) => levelPayload(levelForm(l))),
    });
    load();
}

async function remove(c) {
    if (!window.confirm(t('staff.courses.deleteConfirm', { title: c.title }))) return;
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
        <h1 class="section-title mb-0">{{ t('staff.nav.courses') }}</h1>
        <button class="btn-gold" @click="openForm()"><Icon name="plus" :size="18" /> {{ t('staff.courses.new') }}</button>
    </div>
    <p class="-mt-3 mb-5 text-sm text-gray-600">{{ auth.isAdmin ? t('staff.catalogue.adminCourses') : t('staff.catalogue.teacherCourses') }}</p>
    <p v-if="notice" class="mb-4 flex items-center justify-between gap-3 rounded-2xl bg-brand-50 p-3 text-sm text-brand-700" role="status">
        {{ notice }} <button class="btn-ghost btn-sm" :aria-label="t('common.close')" @click="notice = ''"><Icon name="x" :size="16" /></button>
    </p>

    <section v-if="recommended.length" class="mb-6 rounded-card border-2 border-dashed border-gold-300 bg-gold-50/60 p-4 sm:p-5">
        <h2 class="text-lg font-bold text-brand-700">{{ t('staff.catalogue.coursesTitle') }}</h2>
        <p class="mb-3 text-sm text-gray-600">{{ t('staff.catalogue.coursesHint') }}</p>
        <div class="grid gap-3 md:grid-cols-2">
            <article v-for="c in recommended" :key="c.id" class="flex items-start justify-between gap-3 rounded-2xl bg-white p-4 shadow-sm">
                <div class="min-w-0">
                    <h3 class="font-bold text-brand-700">{{ c.title }}</h3>
                    <p class="text-xs text-gray-500">{{ t('staff.catalogue.levels', { n: c.levels.length }) }} · {{ t('staff.catalogue.books', { n: c.books_count }) }}</p>
                    <p v-if="c.description" class="mt-1 line-clamp-2 text-sm text-gray-600">{{ c.description }}</p>
                </div>
                <button class="btn-gold btn-sm shrink-0" :disabled="adding === c.id" @click="addFromCatalogue(c)"><Icon name="plus" :size="16" /> {{ t('staff.catalogue.addCourse') }}</button>
            </article>
        </div>
    </section>

    <Spinner v-if="!courses" />
    <div v-else class="grid gap-5 md:grid-cols-2">
        <article v-for="c in courses" :key="c.id" class="card">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <h2 class="text-lg font-bold text-brand-700" dir="ltr" lang="en">{{ c.title_en }}</h2>
                    <p class="font-ar text-brand-500" dir="rtl" lang="ar">{{ c.title_ar }}</p>
                </div>
                <span :class="c.is_available ? 'pill-active' : 'pill-expired'">{{ c.is_available ? t('staff.courses.available') : t('staff.courses.hidden') }}</span>
            </div>
            <p v-if="auth.isAdmin" class="mt-1"><span class="pill" :class="c.teacher_id ? 'bg-gray-100 text-gray-600' : 'bg-gold-100 text-gold-700'">{{ c.teacher_id ? t('staff.catalogue.ownedBy', { name: c.teacher_name }) : t('staff.catalogue.academy') }}</span></p>
            <p class="mt-2 text-sm text-gray-600">{{ c.description }}</p>
            <ol class="mt-3 space-y-1 text-sm">
                <li v-for="l in c.levels" :key="l.id" class="flex flex-wrap justify-between gap-x-2">
                    <span dir="ltr" lang="en"><b class="text-brand-500">{{ l.level_number }}.</b> {{ l.title_en }}</span>
                    <span class="font-ar text-gray-500" dir="rtl" lang="ar">{{ l.title_ar }}</span>
                    <span v-if="l.price != null || l.min_sessions" class="w-full text-xs text-gray-500">
                        <template v-if="l.price != null">{{ formatMoney(l.price, currency) }}</template>
                        <template v-if="l.price != null && l.min_sessions"> · </template>
                        <template v-if="l.min_sessions">{{ t('staff.courses.minSessionsShort', { n: l.min_sessions }) }}</template>
                    </span>
                </li>
            </ol>
            <p class="mt-2 text-xs text-gray-400">{{ t('staff.courses.booksCount', { n: c.books_count }) }}</p>
            <div class="mt-4 flex flex-wrap gap-2">
                <button class="btn-outline btn-sm" @click="openForm(c)"><Icon name="edit" :size="16" /> {{ t('staff.common.edit') }}</button>
                <button class="btn-ghost btn-sm" @click="toggle(c)">{{ c.is_available ? t('staff.courses.hide') : t('staff.courses.makeAvailable') }}</button>
                <button class="btn-ghost btn-sm text-brick-500" @click="remove(c)" :aria-label="t('staff.common.delete')"><Icon name="trash" :size="16" /></button>
            </div>
        </article>
    </div>

    <Modal :open="!!editing" :title="editing?.id ? t('staff.courses.editTitle') : t('staff.courses.new')" @close="editing = null">
        <form v-if="editing" class="grid gap-3" @submit.prevent="save">
            <div class="grid gap-3 sm:grid-cols-2">
                <div><label class="field-label">{{ t('staff.courses.titleEn') }}</label><input v-model="editing.title_en" class="input" dir="ltr" lang="en" /><FieldError :errors="errors" field="title_en" /></div>
                <div><label class="field-label">{{ t('staff.courses.titleAr') }}</label><input v-model="editing.title_ar" class="input font-ar" dir="rtl" lang="ar" /><FieldError :errors="errors" field="title_ar" /></div>
            </div>
            <div v-if="suggestions.length" class="rounded-2xl border border-gold-300 bg-gold-50 p-3" role="status">
                <p class="text-sm font-bold text-brand-700">{{ t('staff.catalogue.suggestTitle') }}</p>
                <p class="mb-2 text-xs text-gray-600">{{ t('staff.catalogue.suggestHint') }}</p>
                <div v-for="c in suggestions" :key="c.id" class="flex items-center justify-between gap-2 border-t border-gold-100 py-2 first:border-t-0">
                    <span class="min-w-0 text-sm"><b>{{ c.title }}</b> <span class="text-xs text-gray-500">· {{ t('staff.catalogue.levels', { n: c.levels.length }) }} · {{ t('staff.catalogue.books', { n: c.books_count }) }}</span></span>
                    <button type="button" class="btn-gold btn-sm shrink-0" :disabled="adding === c.id" @click="addFromCatalogue(c)">{{ t('staff.catalogue.use') }}</button>
                </div>
            </div>
            <div><label class="field-label">{{ t('staff.courses.descEn') }}</label><textarea v-model="editing.description_en" rows="2" class="input" dir="ltr" lang="en" /></div>
            <div><label class="field-label">{{ t('staff.courses.descAr') }}</label><textarea v-model="editing.description_ar" rows="2" class="input font-ar" dir="rtl" lang="ar" /></div>
            <label class="flex items-center gap-3 text-sm font-semibold"><input v-model="editing.is_available" type="checkbox" class="check mt-0" /> {{ t('staff.courses.availableToParents') }}</label>

            <div>
                <p class="field-label">{{ t('staff.courses.levelTrack') }}</p>
                <div v-for="(l, i) in editing.levels" :key="i" class="mb-2 rounded-2xl border border-gray-100 bg-gray-50/60 p-2">
                    <div class="flex items-center gap-2">
                        <span class="w-6 shrink-0 text-center font-bold text-brand-500">{{ i + 1 }}</span>
                        <input v-model="l.title_en" class="input" dir="ltr" lang="en" placeholder="English" :aria-label="t('staff.courses.levelTitleEn', { n: i + 1 })" />
                        <input v-model="l.title_ar" class="input font-ar" dir="rtl" lang="ar" placeholder="عربي" :aria-label="t('staff.courses.levelTitleAr', { n: i + 1 })" />
                        <button type="button" class="btn-ghost btn-sm px-2" @click="move(i, -1)" :aria-label="t('staff.courses.up')">↑</button>
                        <button type="button" class="btn-ghost btn-sm px-2 text-brick-500" @click="editing.levels.splice(i, 1)" :aria-label="t('staff.courses.remove')">✕</button>
                    </div>
                    <div class="mt-2 grid grid-cols-2 gap-2 ps-8">
                        <label class="text-xs font-semibold text-gray-600">{{ t('staff.courses.levelPrice', { currency }) }}
                            <input v-model="l.price" type="number" min="0" step="0.01" inputmode="decimal" class="input mt-1" dir="ltr" /></label>
                        <label class="text-xs font-semibold text-gray-600">{{ t('staff.courses.minSessions') }}
                            <input v-model="l.min_sessions" type="number" min="0" step="1" inputmode="numeric" class="input mt-1" dir="ltr" /></label>
                    </div>
                    <FieldError :errors="errors" :field="`levels.${i}.price`" /><FieldError :errors="errors" :field="`levels.${i}.min_sessions`" />
                </div>
                <FieldError :errors="errors" field="levels" />
                <button type="button" class="btn-ghost btn-sm" @click="editing.levels.push(levelForm())"><Icon name="plus" :size="16" /> {{ t('staff.courses.addLevel') }}</button>
            </div>
            <button class="btn-gold mt-2" :disabled="busy">{{ t('staff.courses.save') }}</button>
        </form>
    </Modal>
</template>
