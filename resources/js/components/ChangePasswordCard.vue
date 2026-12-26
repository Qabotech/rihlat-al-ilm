<script setup>
// Change your own password: current one, then the new one twice.
// Other devices are signed out; this one stays signed in.
import { reactive, ref } from 'vue';
import { useI18n } from 'vue-i18n';
import api, { ensureCsrf } from '../lib/api';
import FieldError from './FieldError.vue';
import Icon from './Icon.vue';

const { t } = useI18n();
const blank = () => ({ current_password: '', password: '', password_confirmation: '' });
const form = reactive(blank());
const errors = ref({});
const busy = ref(false);
const done = ref('');
const show = ref(false);

async function save() {
    busy.value = true;
    errors.value = {};
    done.value = '';
    try {
        await ensureCsrf();
        const { data } = await api.put('/me/password', form);
        Object.assign(form, blank());
        done.value = data.message;
    } catch (e) {
        errors.value = e.fieldErrors || {};
        if (!Object.keys(errors.value).length) errors.value = { current_password: [e.userMessage] };
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <section class="card">
        <h2 class="card-title">{{ t('staff.profile.passwordTitle') }}</h2>
        <form class="grid gap-3" autocomplete="on" @submit.prevent="save">
            <div><label class="field-label" for="pw-current">{{ t('staff.profile.currentPassword') }}</label>
                <input id="pw-current" v-model="form.current_password" :type="show ? 'text' : 'password'" class="input" dir="ltr" autocomplete="current-password" required />
                <FieldError :errors="errors" field="current_password" /></div>
            <div><label class="field-label" for="pw-new">{{ t('staff.profile.newPassword') }}</label>
                <input id="pw-new" v-model="form.password" :type="show ? 'text' : 'password'" class="input" dir="ltr" autocomplete="new-password" minlength="8" required />
                <p class="mt-1 text-xs text-gray-500">{{ t('staff.profile.passwordHint') }}</p>
                <FieldError :errors="errors" field="password" /></div>
            <div><label class="field-label" for="pw-confirm">{{ t('staff.profile.confirmPassword') }}</label>
                <input id="pw-confirm" v-model="form.password_confirmation" :type="show ? 'text' : 'password'" class="input" dir="ltr" autocomplete="new-password" required /></div>
            <label class="flex items-center gap-2 text-sm"><input v-model="show" type="checkbox" class="check mt-0" /> {{ t('staff.profile.showPasswords') }}</label>
            <p v-if="done" class="flex items-center gap-2 rounded-2xl bg-brand-50 p-3 text-sm text-brand-700" role="status"><Icon name="check" :size="16" /> {{ done }}</p>
            <button class="btn-gold" :disabled="busy">{{ t('staff.profile.changePassword') }}</button>
        </form>
    </section>
</template>
