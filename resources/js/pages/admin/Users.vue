<script setup>
import { reactive, ref } from 'vue';
import api from '../../lib/api';
import { formatDate } from '../../i18n';
import Spinner from '../../components/Spinner.vue';

const users = ref(null);
const filter = reactive({ role: '', q: '' });

async function load() {
    const params = Object.fromEntries(Object.entries(filter).filter(([, v]) => v));
    users.value = (await api.get('/admin/users', { params })).data.users;
}
load();
</script>

<template>
    <h1 class="section-title">All users</h1>
    <div class="card mb-5 flex flex-wrap gap-3">
        <input v-model="filter.q" class="input max-w-xs" placeholder="Name or email" @keyup.enter="load" />
        <select v-model="filter.role" class="input max-w-[180px]" @change="load">
            <option value="">All roles</option><option value="student">Parents</option><option value="teacher">Teachers</option><option value="admin">Admins</option>
        </select>
        <button class="btn-outline" @click="load">Search</button>
    </div>
    <Spinner v-if="!users" />
    <div v-else class="card">
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Child</th><th>Language</th><th>Terms</th><th>Joined</th></tr></thead>
                <tbody>
                    <tr v-for="u in users" :key="u.id">
                        <td class="font-semibold">{{ u.name }}</td>
                        <td class="text-gray-600">{{ u.email }}</td>
                        <td class="capitalize">{{ u.role === 'student' ? 'parent' : u.role }}</td>
                        <td>{{ u.child_name || '—' }}</td>
                        <td>{{ u.role === 'student' ? (u.locale === 'ar' ? 'Arabic' : 'English') : 'English' }}</td>
                        <td><span :class="u.terms_up_to_date ? 'pill-active' : 'pill-pending'">{{ u.terms_up_to_date ? 'Up to date' : 'Must accept' }}</span></td>
                        <td>{{ formatDate(u.created_at) }}</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
