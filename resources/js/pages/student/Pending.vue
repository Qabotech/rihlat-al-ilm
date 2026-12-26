<script setup>
// Shown when EnsureStudentSubscribed returns 403 (pending / expired).
import { computed, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../../stores/auth';
import Icon from '../../components/Icon.vue';

const { t, locale } = useI18n();
const auth = useAuthStore();
const router = useRouter();
const busy = ref(false);
const expired = computed(() => auth.student?.subscription_status === 'expired');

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
        <div class="mt-6 flex flex-wrap justify-center gap-3">
            <button type="button" class="btn-gold" :disabled="busy" @click="check">{{ t('pending.check') }}</button>
            <RouterLink :to="{ name: 'student.profile' }" class="btn-outline">{{ t('nav.profile') }}</RouterLink>
        </div>
        <p class="muted mt-6">{{ t('pending.contact') }}</p>
        <a :href="`/guide/parent?lang=${locale}#status`" class="mt-2 inline-flex min-h-[44px] items-center text-sm font-semibold text-brand-600 underline decoration-gold-500 underline-offset-4">{{ t('footer.guide') }}</a>
    </div>
</template>
