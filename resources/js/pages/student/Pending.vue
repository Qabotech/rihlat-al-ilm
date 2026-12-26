<script setup>
// Shown when EnsureStudentSubscribed returns 403 (pending / expired).
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../../stores/auth';
import Icon from '../../components/Icon.vue';
import FieldError from '../../components/FieldError.vue';
import TeacherCodeField from '../../components/TeacherCodeField.vue';
import api from '../../lib/api';
import { forgetCode, rememberedCode } from '../../lib/teacherCode';

const { t, locale } = useI18n();
const auth = useAuthStore();
const router = useRouter();
const busy = ref(false);
const expired = computed(() => auth.student?.subscription_status === 'expired');

// No teacher yet: the parent enters (or scanned) their teacher's code.
const needsTeacher = computed(() => auth.student && auth.student.has_teacher === false);
const code = ref(rememberedCode());
const codeTeacher = ref(null);
const codeErrors = ref({});
const linked = ref('');
async function linkTeacher() {
    busy.value = true;
    codeErrors.value = {};
    try {
        const { data } = await api.post('/student/link-teacher', { teacher_code: code.value });
        linked.value = data.message;
        forgetCode();
        await auth.fetchMe();
    } catch (e) {
        codeErrors.value = e.fieldErrors || { teacher_code: [e.userMessage] };
    } finally {
        busy.value = false;
    }
}

async function check() {
    busy.value = true;
    await auth.fetchMe();
    busy.value = false;
    if (auth.studentActive) router.replace({ name: 'student.dashboard' });
}
</script>

<template>
    <div class="card mx-auto max-w-lg text-center">
        <span class="badge-icon mx-auto mb-4 h-20 w-20" :class="expired ? 'bg-brick-500' : 'bg-gold-500 !text-brand-900'">
            <Icon :name="expired ? 'lock' : 'clock'" :size="36" />
        </span>
        <h1 class="text-2xl font-bold text-brand-600">{{ expired ? t('pending.expiredTitle') : t('pending.title') }}</h1>
        <p v-if="auth.student" class="mt-1 font-semibold text-gold-700">{{ auth.student.child_name }}</p>
        <p class="mx-auto mt-3 max-w-md text-gray-600">{{ expired ? t('pending.expiredBody') : t('pending.body') }}</p>

        <p v-if="linked" class="mx-auto mt-4 max-w-md rounded-2xl bg-brand-50 p-3 text-sm font-semibold text-brand-700" role="status">{{ linked }}</p>
        <form v-else-if="needsTeacher" class="mx-auto mt-5 max-w-sm rounded-2xl border-2 border-gold-400 bg-gold-100/50 p-4 text-start" @submit.prevent="linkTeacher">
            <label class="field-label" for="link_code">{{ t('teacherCode.label') }}</label>
            <p class="mb-2 text-xs text-gray-600">{{ t('teacherCode.pendingIntro') }}</p>
            <TeacherCodeField v-model="code" input-id="link_code" @teacher="codeTeacher = $event" />
            <FieldError :errors="codeErrors" field="teacher_code" />
            <button type="submit" class="btn-gold mt-3 w-full" :disabled="busy || !codeTeacher">{{ t('teacherCode.link') }}</button>
        </form>
        <p v-else-if="auth.student?.teacher_name && !expired" class="mt-3 text-sm text-gray-500">{{ t('teacherCode.yourTeacher', { name: auth.student.teacher_name }) }}</p>
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <button type="button" class="btn-gold" :disabled="busy" @click="check">{{ t('pending.check') }}</button>
            <RouterLink :to="{ name: 'student.profile' }" class="btn-outline">{{ t('nav.profile') }}</RouterLink>
        </div>
        <p class="muted mt-6">{{ t('pending.contact') }}</p>
        <a :href="`/guide/parent?lang=${locale}#status`" class="mt-2 inline-flex min-h-[44px] items-center text-sm font-semibold text-brand-600 underline decoration-gold-500 underline-offset-4">{{ t('footer.guide') }}</a>
    </div>
</template>
