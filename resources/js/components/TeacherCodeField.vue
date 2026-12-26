<script setup>
// Teacher-code input with a live check: shows the teacher's name when the code
// is valid, so the parent knows they are joining the right class.
import { ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import api from '../lib/api';
import { normalizeCode } from '../lib/teacherCode';
import Icon from './Icon.vue';

const model = defineModel({ type: String, default: '' });
const emit = defineEmits(['teacher']);
defineProps({ inputId: { type: String, default: 'teacher_code' } });
const { t } = useI18n();

const teacher = ref(null);
const state = ref('idle'); // idle | checking | ok | bad
let timer;
let seq = 0;

async function check(raw) {
    const code = normalizeCode(raw);
    teacher.value = null;
    emit('teacher', null);
    if (code.length < 4) { state.value = 'idle'; return; }
    state.value = 'checking';
    const mine = ++seq;
    try {
        const { data } = await api.get(`/teacher-code/${code}`, { skipAuthRedirect: true });
        if (mine !== seq) return;
        teacher.value = data.teacher;
        state.value = 'ok';
        emit('teacher', data.teacher);
    } catch (_) {
        if (mine === seq) state.value = 'bad';
    }
}

watch(model, (v) => { clearTimeout(timer); timer = setTimeout(() => check(v), 350); }, { immediate: true });
</script>

<template>
    <div>
        <input :id="inputId" v-model.trim="model" class="input text-center font-mono text-lg uppercase tracking-[0.3em]" dir="ltr"
               autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="12" placeholder="K7QM4P" />
        <p v-if="state === 'ok'" class="mt-2 flex items-center gap-2 text-sm font-semibold text-brand-600">
            <Icon name="check" :size="16" /> {{ t('teacherCode.found', { name: teacher.name }) }}
        </p>
        <p v-else-if="state === 'bad'" class="mt-2 text-sm text-brick-600">{{ t('teacherCode.notFound') }}</p>
        <p v-else class="mt-2 text-xs text-gray-500">{{ t('teacherCode.hint') }}</p>
    </div>
</template>
