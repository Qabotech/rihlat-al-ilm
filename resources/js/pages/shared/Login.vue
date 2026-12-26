<script setup>
// Bilingual login. Parents, teachers and admins all sign in here; staff land
// in the English panel afterwards.
import { reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../../stores/auth';
import FieldError from '../../components/FieldError.vue';

const { t } = useI18n();
const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const form = reactive({ email: '', password: '' });
const errors = ref({});
const message = ref('');
const busy = ref(false);

async function submit() {
    busy.value = true;
    errors.value = {};
    message.value = '';
    try {
        await auth.login(form.email, form.password);
        const redirect = route.query.redirect;
        router.replace(typeof redirect === 'string' && redirect.startsWith('/') ? redirect : auth.homeRoute);
    } catch (e) {
        errors.value = e.fieldErrors || {};
        if (!Object.keys(errors.value).length) message.value = e.userMessage;
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <form class="card" @submit.prevent="submit" novalidate>
        <h2 class="text-xl font-bold text-brand-600">{{ t('auth.loginTitle') }}</h2>
        <p class="muted mb-5">{{ t('auth.loginSubtitle') }}</p>

        <p v-if="message" class="mb-4 rounded-2xl bg-brick-100 px-4 py-2 text-sm text-brick-700">{{ message }}</p>

        <label class="field-label" for="email">{{ t('auth.email') }}</label>
        <input id="email" v-model.trim="form.email" type="email" autocomplete="username" class="input" dir="ltr" required />
        <FieldError :errors="errors" field="email" />

        <label class="field-label mt-4" for="password">{{ t('auth.password') }}</label>
        <input id="password" v-model="form.password" type="password" autocomplete="current-password" class="input" dir="ltr" required />
        <FieldError :errors="errors" field="password" />

        <button type="submit" class="btn-gold mt-6 w-full" :disabled="busy">{{ busy ? t('common.loading') : t('auth.login') }}</button>

        <p class="mt-5 text-center text-sm text-gray-600">
            {{ t('auth.noAccount') }}
            <RouterLink :to="{ name: 'register' }" class="inline-flex min-h-[44px] items-center font-semibold text-brand-600 underline decoration-gold-500 underline-offset-4">{{ t('auth.createAccount') }}</RouterLink>
        </p>
        <p class="text-center text-xs text-gray-400">{{ t('auth.staffHint') }}</p>
    </form>
</template>
