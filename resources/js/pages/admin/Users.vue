<script setup>
import { reactive, ref } from 'vue';
import api from '../../lib/api';
import { formatDate } from '../../i18n';
import Spinner from '../../components/Spinner.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

const langName = (x) => (x === 'ar' ? t('staff.common.arabic') : t('staff.common.english'));
const users = ref(null);
const filter = reactive({ role: '', q: '' });

async function load() {
    const params = Object.fromEntries(Object.entries(filter).filter(([, v]) => v));
    users.value = (await api.get('/admin/users', { params })).data.users;
}
load();
</script>

<template>
    <h1 class="section-title">{{ t('staff.nav.allUsers') }}</h1>
    <div class="card mb-5 flex flex-wrap gap-3">
        <input v-model="filter.q" class="input max-w-xs" :placeholder="t('staff.users.searchPh')" @keyup.enter="load" />
        <select v-model="filter.role" class="input max-w-[180px]" @change="load">
            <option value="">{{ t('staff.users.allRoles') }}</option><option value="student">{{ t('staff.users.parents') }}</option><option value="teacher">{{ t('staff.users.teachers') }}</option><option value="admin">{{ t('staff.users.admins') }}</option>
        </select>
        <button class="btn-outline" @click="load">{{ t('staff.common.search') }}</button>
    </div>
    <Spinner v-if="!users" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ t('staff.cols.name') }}</th><th>{{ t('staff.cols.email') }}</th><th>{{ t('staff.cols.role') }}</th><th>{{ t('staff.cols.child') }}</th><th>{{ t('staff.cols.language') }}</th><th>{{ t('staff.cols.terms') }}</th><th>{{ t('staff.cols.joined') }}</th></tr></thead>
                <tbody>
                    <tr v-for="u in users" :key="u.id">
                        <td class="font-semibold">{{ u.name }}</td>
                        <td class="text-gray-600">{{ u.email }}</td>
                        <td>{{ t(`staff.common.roles.${u.role}`) }}</td>
                        <td>{{ u.child_name || '—' }}</td>
                        <td>{{ langName(u.locale) }}</td>
                        <td><span :class="u.terms_up_to_date ? 'pill-active' : 'pill-pending'">{{ u.terms_up_to_date ? t('staff.users.upToDate') : t('staff.users.mustAccept') }}</span></td>
                        <td>{{ formatDate(u.created_at) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
