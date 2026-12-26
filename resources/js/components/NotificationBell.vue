<script setup>
// Bell in the staff header: unread count + list. Polls every 60 s.
// "A new family joined with your code" → opens the student to activate the plan.
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import api from '../lib/api';
import { formatDate } from '../i18n';
import Icon from './Icon.vue';

const { t } = useI18n();
const router = useRouter();
const open = ref(false);
const unread = ref(0);
const items = ref([]);
let timer;

async function load() {
    try {
        const { data } = await api.get('/teacher/notifications', { skipAuthRedirect: true });
        unread.value = data.unread;
        items.value = data.notifications;
    } catch (_) { /* offline or locked: keep the last state */ }
}

async function markAll() {
    const { data } = await api.post('/teacher/notifications/read');
    unread.value = data.unread;
    items.value.forEach((n) => (n.read = true));
}

async function openItem(n) {
    open.value = false;
    if (!n.read) {
        const { data } = await api.post('/teacher/notifications/read', { id: n.id });
        unread.value = data.unread;
        n.read = true;
    }
    if (n.data.student_id) router.push({ name: 'teacher.student', params: { id: n.data.student_id } });
}

function onKey(e) { if (e.key === 'Escape') open.value = false; }

onMounted(() => { load(); timer = setInterval(load, 60000); window.addEventListener('keydown', onKey); });
onBeforeUnmount(() => { clearInterval(timer); window.removeEventListener('keydown', onKey); });
</script>

<template>
    <div class="relative">
        <button type="button" class="btn-ghost btn-sm relative min-h-[44px] min-w-[44px] px-2 text-white" :aria-label="t('notifications.title')" :aria-expanded="open" @click="open = !open; if (open) load()">
            <Icon name="bell" />
            <span v-if="unread" class="absolute -top-0.5 end-0 grid h-5 min-w-[20px] place-items-center rounded-full bg-brick-500 px-1 text-[11px] font-bold text-white">{{ unread > 9 ? '9+' : unread }}</span>
        </button>
        <div v-if="open" class="fixed inset-0 z-40" @click="open = false" />
        <div v-if="open" class="absolute end-0 z-50 mt-2 w-[min(22rem,calc(100vw-2rem))] overflow-hidden rounded-3xl bg-white text-gray-800 shadow-card" role="dialog" :aria-label="t('notifications.title')">
            <div class="flex items-center justify-between border-b border-gray-100 px-4 py-3">
                <b class="text-brand-600">{{ t('notifications.title') }}</b>
                <button v-if="unread" type="button" class="text-xs font-semibold text-brand-600 underline" @click="markAll">{{ t('notifications.markAll') }}</button>
            </div>
            <ul class="max-h-96 overflow-y-auto">
                <li v-for="n in items" :key="n.id">
                    <button type="button" class="flex w-full items-start gap-3 px-4 py-3 text-start hover:bg-brand-50" :class="n.read ? 'opacity-70' : ''" @click="openItem(n)">
                        <span class="mt-1 h-2.5 w-2.5 shrink-0 rounded-full" :class="n.read ? 'bg-gray-200' : 'bg-gold-500'" />
                        <span class="min-w-0">
                            <span class="block text-sm font-semibold">{{ t('notifications.familyJoined', { child: n.data.child_name, parent: n.data.parent_name }) }}</span>
                            <span class="block text-xs text-gray-500">{{ t('notifications.familyJoinedHint') }}</span>
                            <span class="block text-[11px] text-gray-400">{{ formatDate(n.created_at, { dateStyle: 'medium', timeStyle: 'short' }) }}</span>
                        </span>
                    </button>
                </li>
                <li v-if="!items.length" class="px-4 py-6 text-center text-sm text-gray-400">{{ t('notifications.empty') }}</li>
            </ul>
        </div>
    </div>
</template>
