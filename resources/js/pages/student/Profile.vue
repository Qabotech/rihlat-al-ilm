<script setup>
import { deviceTimezone } from '../../lib/api';
// Profile: account, child, language switcher, and the "Accepted on <date> —
// version <x>" line per legal document.
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../../stores/auth';
import { formatDate } from '../../i18n';
import Icon from '../../components/Icon.vue';
import LanguageSwitcher from '../../components/LanguageSwitcher.vue';
import StatusPill from '../../components/StatusPill.vue';
import LegalLink from '../../components/LegalLink.vue';

const { t } = useI18n();
const auth = useAuthStore();
const router = useRouter();

async function logout() {
    await auth.logout();
    router.push({ name: 'login' });
}
</script>

<template>
    <h1 class="section-title">{{ t('profile.title') }}</h1>
    <div class="grid gap-5 md:grid-cols-2">
        <section class="card">
            <h2 class="card-title">{{ t('profile.account') }}</h2>
            <p class="font-semibold">{{ auth.user?.name }}</p>
            <p class="muted" dir="ltr">{{ auth.user?.email }}</p>
            <p v-if="auth.user?.phone" class="muted" dir="ltr">{{ auth.user.phone }}</p>
            <p class="mt-2 flex items-center gap-1 text-sm text-gray-600"><Icon name="clock" :size="16" /> {{ t('profile.timezone', { tz: deviceTimezone() || auth.user?.timezone || 'UTC' }) }}</p>
            <div class="mt-4 border-t pt-4">
                <p class="field-label">{{ t('common.language') }}</p>
                <LanguageSwitcher />
                <p class="muted mt-2">{{ t('profile.languageHint') }}</p>
            </div>
        </section>

        <section v-if="auth.student" class="card">
            <h2 class="card-title">{{ t('profile.child') }}</h2>
            <p class="text-lg font-bold text-brand-700">{{ auth.student.child_name }}</p>
            <p class="mt-2 flex items-center gap-2"><span class="muted">{{ t('dashboard.subscription') }}:</span> <StatusPill :status="auth.student.subscription_status" /></p>
            <p v-if="auth.student.teacher_name" class="muted mt-1">{{ t('dashboard.teacher') }}: {{ auth.student.teacher_name }}</p>
        </section>

        <section class="card md:col-span-2">
            <h2 class="card-title">{{ t('profile.legal') }}</h2>
            <ul class="space-y-3 text-sm">
                <li v-for="slug in ['terms', 'privacy', 'guardian_consent']" :key="slug" class="flex flex-wrap items-center justify-between gap-2">
                    <span class="flex items-center gap-2">
                        <Icon name="doc" :size="16" class="text-brand-500" />
                        <LegalLink v-if="slug !== 'guardian_consent'" :slug="slug" :label="t(`legal.${slug}`)" />
                        <span v-else class="font-semibold text-brand-600">{{ t('legal.guardianConsent') }}</span>
                    </span>
                    <span v-if="auth.acceptanceFor(slug)" class="text-gray-600">
                        {{ t('legal.acceptedOn', { date: formatDate(auth.acceptanceFor(slug).accepted_at), v: auth.acceptanceFor(slug).version }) }}
                    </span>
                    <span v-else class="text-brick-500">{{ t('legal.notAccepted') }}</span>
                </li>
            </ul>
        </section>
    </div>

    <button type="button" class="btn-danger mt-6 w-full md:w-auto" @click="logout">
        <Icon name="logout" :size="18" /> {{ t('common.logout') }}
    </button>
</template>
