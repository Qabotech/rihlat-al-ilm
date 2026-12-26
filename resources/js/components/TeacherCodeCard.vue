<script setup>
// The teacher's own join code + QR code. Parents scan the QR (or type the
// code) when signing up, and the child is linked to this teacher.
import { onMounted, ref, watch } from 'vue';
import { useI18n } from 'vue-i18n';
import QRCode from 'qrcode';
import api from '../lib/api';
import { useAuthStore } from '../stores/auth';
import Icon from './Icon.vue';

const props = defineProps({ compact: { type: Boolean, default: false } });
const { t } = useI18n();
const auth = useAuthStore();

const code = ref(auth.teacher?.code || '');
const joinUrl = ref('');
const qr = ref('');          // data: URL of the PNG
const copied = ref('');
const busy = ref(false);
const showQr = ref(!props.compact);

async function load() {
    const { data } = await api.get('/teacher/code');
    code.value = data.code;
    joinUrl.value = data.join_url;
}

watch(joinUrl, async (url) => {
    if (!url) return;
    qr.value = await QRCode.toDataURL(url, { width: 640, margin: 2, errorCorrectionLevel: 'M', color: { dark: '#1d3e1e', light: '#ffffff' } });
});

async function copy(text, which) {
    try {
        await navigator.clipboard.writeText(text);
        copied.value = which;
        setTimeout(() => (copied.value = ''), 2000);
    } catch (_) { /* clipboard blocked: the text stays visible */ }
}

async function regenerate() {
    if (!window.confirm(t('teacherCode.regenerateConfirm'))) return;
    busy.value = true;
    try {
        const { data } = await api.post('/teacher/code/regenerate');
        code.value = data.code;
        joinUrl.value = data.join_url;
        if (auth.teacher) auth.teacher.code = data.code;
    } finally {
        busy.value = false;
    }
}

function print() {
    const w = window.open('', '_blank', 'width=600,height=800');
    if (!w) return;
    const doc = w.document;
    doc.title = t('teacherCode.title');
    const box = doc.createElement('div');
    box.style.cssText = 'font-family:Cairo,system-ui,sans-serif;text-align:center;padding:40px';
    const h = doc.createElement('h1'); h.textContent = auth.user?.name || ''; h.style.color = '#38783a';
    const p = doc.createElement('p'); p.textContent = t('teacherCode.printLine');
    const img = doc.createElement('img'); img.src = qr.value; img.style.width = '320px';
    const c = doc.createElement('p'); c.textContent = code.value; c.style.cssText = 'font:700 40px monospace;letter-spacing:.3em';
    box.append(h, p, img, c);
    doc.body.append(box);
    img.onload = () => w.print();
}

onMounted(load);
</script>

<template>
    <section class="card">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h2 class="card-title mb-1">{{ t('teacherCode.title') }}</h2>
                <p class="max-w-md text-sm text-gray-600">{{ t('teacherCode.intro') }}</p>
            </div>
            <div class="text-center">
                <p class="font-mono text-3xl font-bold tracking-[0.3em] text-brand-600" dir="ltr">{{ code || '······' }}</p>
                <button type="button" class="btn-ghost btn-sm" @click="copy(code, 'code')">{{ copied === 'code' ? t('staff.teachers.copied') : t('teacherCode.copyCode') }}</button>
            </div>
        </div>

        <button v-if="compact && !showQr" type="button" class="btn-outline btn-sm mt-3" @click="showQr = true">{{ t('teacherCode.showQr') }}</button>

        <div v-if="showQr" class="mt-4 flex flex-wrap items-center gap-5">
            <img v-if="qr" :src="qr" :alt="t('teacherCode.qrAlt', { code })" class="h-44 w-44 rounded-2xl border border-gray-100 bg-white p-1" />
            <div class="grid min-w-0 flex-1 gap-2">
                <p class="break-all rounded-2xl bg-brand-50 px-3 py-2 text-xs text-brand-700" dir="ltr">{{ joinUrl }}</p>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn-gold btn-sm" @click="copy(joinUrl, 'link')"><Icon name="doc" :size="16" /> {{ copied === 'link' ? t('staff.teachers.copied') : t('teacherCode.copyLink') }}</button>
                    <a v-if="qr" :href="qr" :download="`rihlat-teacher-${code}.png`" class="btn-outline btn-sm"><Icon name="download" :size="16" /> {{ t('teacherCode.download') }}</a>
                    <button type="button" class="btn-outline btn-sm" :disabled="!qr" @click="print">{{ t('teacherCode.print') }}</button>
                    <button type="button" class="btn-ghost btn-sm text-brick-500" :disabled="busy" @click="regenerate">{{ t('teacherCode.regenerate') }}</button>
                </div>
            </div>
        </div>
    </section>
</template>
