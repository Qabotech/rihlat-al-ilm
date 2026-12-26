<script setup>
// Parent registration. Two SEPARATE unchecked consents:
//  1) Terms + Privacy   2) guardian / child-data consent.
// The button stays disabled until both are ticked — and the server rejects
// the request anyway if any flag is missing (RegisterRequest).
import { computed, reactive, ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../../stores/auth';
import FieldError from '../../components/FieldError.vue';
import LegalLink from '../../components/LegalLink.vue';
import TeacherCodeField from '../../components/TeacherCodeField.vue';
import { forgetCode, rememberedCode } from '../../lib/teacherCode';

const { t, locale } = useI18n();
const auth = useAuthStore();
const router = useRouter();
const route = useRoute();

const form = reactive({
    // Pre-filled from a teacher's QR link (/register?teacher=CODE).
    teacher_code: (typeof route.query.teacher === 'string' && route.query.teacher) || rememberedCode(),
    name: '', email: '', phone: '', password: '', password_confirmation: '',
    child_name: '', child_dob: '',
    termsPrivacy: false, guardian_consent: false,
});
const errors = ref({});
const message = ref('');
const busy = ref(false);
// No course picker: the child's teacher enrols them in a course.

const teacher = ref(null);
const canSubmit = computed(() => form.termsPrivacy && form.guardian_consent && !!teacher.value && !busy.value);

async function submit() {
    if (!canSubmit.value) return;
    busy.value = true;
    errors.value = {};
    message.value = '';
    try {
        await auth.register({
            teacher_code: form.teacher_code,
            name: form.name, email: form.email, phone: form.phone || null,
            password: form.password, password_confirmation: form.password_confirmation,
            child_name: form.child_name, child_dob: form.child_dob,
            locale: locale.value,
            terms_accepted: form.termsPrivacy,
            privacy_accepted: form.termsPrivacy,
            guardian_consent: form.guardian_consent,
        });
        forgetCode();
        router.replace(auth.homeRoute);
    } catch (e) {
        errors.value = e.fieldErrors || {};
        message.value = e.userMessage;
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <form class="card" @submit.prevent="submit" novalidate>
        <h2 class="text-xl font-bold text-brand-600">{{ t('auth.registerTitle') }}</h2>
        <p class="muted mb-5">{{ t('auth.registerSubtitle') }}</p>

        <p v-if="message" class="mb-4 rounded-2xl bg-brick-100 px-4 py-2 text-sm text-brick-700">{{ message }}</p>

        <div class="mb-5 rounded-2xl border-2 border-gold-400 bg-gold-100/50 p-4">
            <label class="field-label" for="teacher_code">{{ t('teacherCode.label') }}</label>
            <TeacherCodeField v-model="form.teacher_code" @teacher="teacher = $event" />
            <FieldError :errors="errors" field="teacher_code" />
        </div>

        <div class="grid gap-4">
            <div>
                <label class="field-label" for="name">{{ t('auth.yourName') }}</label>
                <input id="name" v-model.trim="form.name" class="input" autocomplete="name" />
                <FieldError :errors="errors" field="name" />
            </div>
            <div>
                <label class="field-label" for="email">{{ t('auth.email') }}</label>
                <input id="email" v-model.trim="form.email" type="email" class="input" dir="ltr" autocomplete="email" />
                <FieldError :errors="errors" field="email" />
            </div>
            <div>
                <label class="field-label" for="phone">{{ t('auth.phone') }}</label>
                <input id="phone" v-model.trim="form.phone" type="tel" class="input" dir="ltr" autocomplete="tel" />
                <FieldError :errors="errors" field="phone" />
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label" for="password">{{ t('auth.password') }}</label>
                    <input id="password" v-model="form.password" type="password" class="input" dir="ltr" autocomplete="new-password" />
                    <FieldError :errors="errors" field="password" />
                </div>
                <div>
                    <label class="field-label" for="password2">{{ t('auth.passwordConfirm') }}</label>
                    <input id="password2" v-model="form.password_confirmation" type="password" class="input" dir="ltr" autocomplete="new-password" />
                </div>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="field-label" for="child">{{ t('auth.childName') }}</label>
                    <input id="child" v-model.trim="form.child_name" class="input" />
                    <FieldError :errors="errors" field="child_name" />
                </div>
                <div>
                    <label class="field-label" for="dob">{{ t('auth.childDob') }}</label>
                    <input id="dob" v-model="form.child_dob" type="date" class="input" />
                    <FieldError :errors="errors" field="child_dob" />
                </div>
            </div>
        </div>

        <!-- Consents (unchecked by default) -->
        <div class="mt-6 space-y-4 rounded-2xl bg-brand-50 p-4">
            <label class="flex cursor-pointer items-start gap-3 text-sm leading-6">
                <input v-model="form.termsPrivacy" type="checkbox" class="check" />
                <i18n-t keypath="legal.agreeTermsPrivacy" tag="span" scope="global">
                    <template #terms><LegalLink slug="terms" :label="t('legal.terms')" /></template>
                    <template #privacy><LegalLink slug="privacy" :label="t('legal.privacy')" /></template>
                </i18n-t>
            </label>
            <FieldError :errors="errors" field="terms_accepted" />
            <FieldError :errors="errors" field="privacy_accepted" />

            <label class="flex cursor-pointer items-start gap-3 text-sm leading-6">
                <input v-model="form.guardian_consent" type="checkbox" class="check" />
                <span><strong class="block text-brand-700">{{ t('legal.guardianConsent') }}</strong>{{ t('legal.guardianConsentText') }}</span>
            </label>
            <FieldError :errors="errors" field="guardian_consent" />
        </div>

        <button type="submit" class="btn-gold mt-6 w-full" :disabled="!canSubmit">{{ busy ? t('common.loading') : t('auth.register') }}</button>

        <p class="mt-5 text-center text-sm text-gray-600">
            {{ t('auth.haveAccount') }}
            <RouterLink :to="{ name: 'login', query: form.teacher_code ? { teacher: form.teacher_code } : {} }" class="inline-flex min-h-[44px] items-center font-semibold text-brand-600 underline decoration-gold-500 underline-offset-4">{{ t('auth.login') }}</RouterLink>
        </p>
    </form>
</template>
