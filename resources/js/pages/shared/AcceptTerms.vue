<script setup>
// Re-acceptance screen (§3.3). Lists each outstanding document with what
// changed, links to the full text in the user's language, and requires an
// explicit tick per document. Students: bilingual + RTL. Staff: English.
// With ?upcoming=1 it accepts scheduled versions early (from the banner).
import { computed, reactive, ref, watch } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { useI18n } from 'vue-i18n';
import { useAuthStore } from '../../stores/auth';
import api from '../../lib/api';
import { formatDate } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';

const { t, locale } = useI18n();
const auth = useAuthStore();
const route = useRoute();
const router = useRouter();

const upcomingMode = computed(() => route.query.upcoming === '1');
const outstanding = computed(() => (upcomingMode.value ? auth.legal.upcoming : auth.legal.outstanding) || {});
const slugs = computed(() => Object.keys(outstanding.value));

const docs = ref({});
const guardian = ref(null);
const loading = ref(true);
const checked = reactive({});
const busy = ref(false);
const error = ref('');
const expanded = reactive({});

const staffText = { terms: 'Terms of Service', privacy: 'Privacy Policy' };

async function load() {
    loading.value = true;
    try {
        const { data } = await api.get('/legal');
        docs.value = Object.fromEntries(data.documents.map((d) => [d.slug, d]));
        guardian.value = data.guardian_consent;
        // Full text of each outstanding doc (in the user's locale).
        for (const slug of slugs.value.filter((s) => s !== 'guardian_consent')) {
            const version = upcomingMode.value ? outstanding.value[slug].version : undefined;
            const res = await api.get(`/legal/${slug}`, { params: version ? { version } : {} });
            docs.value[slug] = { ...docs.value[slug], ...res.data };
        }
    } finally {
        loading.value = false;
    }
}
load();
watch(locale, load);

const allChecked = computed(() => slugs.value.length > 0 && slugs.value.every((s) => checked[s]));

function title(slug) {
    if (slug === 'guardian_consent') return auth.isStaff ? 'Parent / guardian consent' : t('legal.guardianConsent');
    return auth.isStaff ? staffText[slug] : t(`legal.${slug}`);
}
const tx = (key, en, params) => (auth.isStaff ? en : t(key, params));

async function submit() {
    if (!allChecked.value) return;
    busy.value = true;
    error.value = '';
    try {
        await api.post('/legal/accept', { documents: slugs.value, upcoming: upcomingMode.value || undefined });
        await auth.fetchMe();
        const redirect = route.query.redirect;
        router.replace(typeof redirect === 'string' && redirect.startsWith('/') && redirect !== '/accept-terms' ? redirect : auth.homeRoute);
    } catch (e) {
        error.value = e.userMessage;
    } finally {
        busy.value = false;
    }
}
</script>

<template>
    <div class="mx-auto max-w-3xl">
        <div class="mb-6 flex items-center gap-4">
            <span class="badge-icon bg-ocean-500"><Icon name="shield" /></span>
            <div>
                <h1 class="text-2xl font-bold text-brand-600">{{ tx('legal.acceptTitle', 'Please review our updated documents') }}</h1>
                <p class="muted">{{ tx('legal.acceptIntro', 'Before you continue, please read and accept the current versions below.') }}</p>
            </div>
        </div>

        <Spinner v-if="loading" />

        <form v-else class="space-y-4" @submit.prevent="submit">
            <section v-for="slug in slugs" :key="slug" class="card">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <h2 class="text-lg font-bold text-brand-700">{{ title(slug) }}</h2>
                    <span class="pill bg-ocean-100 text-ocean-700" dir="ltr">{{ slug }}@{{ outstanding[slug].current || outstanding[slug].version }}</span>
                </div>

                <p class="mt-1 text-sm text-gray-500">
                    <template v-if="outstanding[slug].accepted">{{ tx('legal.previouslyAccepted', `You previously accepted version ${outstanding[slug].accepted}.`, { v: outstanding[slug].accepted }) }}</template>
                    <template v-else-if="!upcomingMode">{{ tx('legal.neverAccepted', 'You have not accepted this document yet.') }}</template>
                </p>

                <!-- Guardian consent: the full statement IS the document. -->
                <p v-if="slug === 'guardian_consent'" class="mt-3 rounded-2xl bg-brand-50 p-4 text-sm leading-6">{{ guardian?.text }}</p>

                <template v-else-if="docs[slug]">
                    <div v-if="docs[slug].summary_of_changes" class="mt-3 rounded-2xl border-s-4 border-gold-500 bg-gold-50 p-3 text-sm">
                        <strong class="block text-gold-700">{{ tx('legal.whatChanged', 'What changed') }}</strong>
                        {{ docs[slug].summary_of_changes }}
                    </div>
                    <button type="button" class="btn-ghost btn-sm mt-3 px-0" @click="expanded[slug] = !expanded[slug]">
                        <Icon name="doc" :size="16" /> {{ tx('legal.readFull', 'Read the full document') }}
                        <Icon name="chevron" :size="16" :class="expanded[slug] ? 'rotate-90' : ''" />
                    </button>
                    <div v-if="expanded[slug]" class="legal-prose mt-2 max-h-[50vh] overflow-y-auto rounded-2xl border border-gray-200 p-4" v-html="docs[slug].html" />
                </template>

                <label class="mt-4 flex cursor-pointer items-start gap-3 text-sm font-semibold leading-6">
                    <input v-model="checked[slug]" type="checkbox" class="check" />
                    <span v-if="slug === 'guardian_consent'">{{ tx('legal.guardianConsent', 'Parent / guardian consent') }} ✓</span>
                    <span v-else-if="slug === 'terms'">{{ auth.isStaff ? 'I have read and agree to the Terms of Service' : t('legal.agreeTerms', { terms: t('legal.terms') }) }}</span>
                    <span v-else>{{ auth.isStaff ? 'I have read and agree to the Privacy Policy' : t('legal.agreePrivacy', { privacy: t('legal.privacy') }) }}</span>
                </label>
            </section>

            <p v-if="error" class="rounded-2xl bg-brick-100 px-4 py-2 text-sm text-brick-700">{{ error }}</p>

            <div class="flex flex-wrap items-center justify-between gap-3">
                <p class="text-xs text-gray-400">{{ tx('legal.notLegalAdvice', 'Draft documents — to be reviewed by legal counsel before production use.') }}</p>
                <button type="submit" class="btn-gold" :disabled="!allChecked || busy">
                    {{ busy ? tx('legal.accepting', 'Saving…') : tx('legal.accept', 'Accept and continue') }}
                    <Icon name="arrow" :size="16" />
                </button>
            </div>
        </form>
    </div>
</template>
