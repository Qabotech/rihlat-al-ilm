<script setup>
import Icon from '../../components/Icon.vue';
import { deviceTimezone } from '../../lib/api';
import { useAuthStore } from '../../stores/auth';
import { formatDate } from '../../i18n';
import StatusPill from '../../components/StatusPill.vue';
import LanguageSwitcher from '../../components/LanguageSwitcher.vue';
import TeacherCodeCard from '../../components/TeacherCodeCard.vue';
import ChangePasswordCard from '../../components/ChangePasswordCard.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const auth = useAuthStore();
const docs = ['terms', 'privacy'];
</script>

<template>
    <h1 class="section-title">{{ t('profile.title') }}</h1>
    <div class="grid gap-5 md:grid-cols-2">
        <section class="card">
            <h2 class="card-title">{{ t('profile.account') }}</h2>
            <p class="font-semibold">{{ auth.user?.name }}</p>
            <p class="muted">{{ auth.user?.email }}</p>
            <p class="mt-2 flex items-center gap-1 text-sm text-gray-600"><Icon name="clock" :size="16" /> {{ t('profile.timezone', { tz: deviceTimezone() || auth.user?.timezone || 'UTC' }) }}</p>
            <p class="mt-2 text-sm">{{ t('staff.profile.role') }} <b>{{ t(`staff.common.roles.${auth.user?.role}`) }}</b></p>
            <p class="mt-3 text-xs text-gray-500">{{ t('staff.profile.languageHint') }}</p>
            <LanguageSwitcher class="mt-2" />
        </section>
        <section v-if="auth.isTeacher" class="card">
            <h2 class="card-title">{{ t('staff.profile.teacherSub') }}</h2>
            <StatusPill :status="auth.teacher?.subscription_status || 'inactive'" />
            <p v-if="auth.teacher?.subscription_expires_at" class="muted mt-2">{{ t('staff.profile.validUntil', { date: formatDate(auth.teacher.subscription_expires_at) }) }}</p>
        </section>
        <ChangePasswordCard />
        <TeacherCodeCard v-if="auth.isTeacher" class="md:col-span-2" />
        <section class="card md:col-span-2">
            <h2 class="card-title">{{ t('profile.legal') }}</h2>
            <ul class="space-y-2 text-sm">
                <li v-for="d in docs" :key="d" class="flex flex-wrap justify-between gap-2">
                    <RouterLink :to="{ name: 'legal', params: { slug: d } }" class="font-semibold text-brand-600 underline decoration-gold-500">{{ t(`legal.${d}`) }}</RouterLink>
                    <span v-if="auth.acceptanceFor(d)" class="text-gray-600">{{ t('legal.acceptedOn', { date: formatDate(auth.acceptanceFor(d).accepted_at), v: auth.acceptanceFor(d).version }) }}</span>
                    <span v-else class="text-brick-500">{{ t('legal.notAccepted') }}</span>
                </li>
            </ul>
        </section>
    </div>
</template>
