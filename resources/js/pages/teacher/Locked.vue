<script setup>
// Shown when EnsureTeacherSubscribed returns 403.
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '../../stores/auth';
import { formatDate } from '../../i18n';
import Icon from '../../components/Icon.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const auth = useAuthStore();
const router = useRouter();
const busy = ref(false);

async function check() {
    busy.value = true;
    await auth.fetchMe();
    busy.value = false;
    if (auth.teacherActive) router.replace({ name: 'teacher.students' });
}
</script>

<template>
    <div class="card mx-auto max-w-lg text-center">
        <span class="badge-icon mx-auto mb-4 h-20 w-20 bg-brick-500"><Icon name="lock" :size="36" /></span>
        <h1 class="text-2xl font-bold text-brand-600">{{ t('staff.locked.title') }}</h1>
        <p class="mt-3 text-gray-600">{{ t('staff.locked.body', { status: t(`status.${auth.teacher?.subscription_status || 'inactive'}`) }) }}
            <template v-if="auth.teacher?.subscription_expires_at"> {{ t('staff.locked.ended', { date: formatDate(auth.teacher.subscription_expires_at) }) }}</template>
        </p>
        <p class="mt-2 text-gray-600">{{ t('staff.locked.contact') }}</p>
        <button type="button" class="btn-gold mt-6" :disabled="busy" @click="check">{{ t('staff.locked.check') }}</button>
    </div>
</template>
