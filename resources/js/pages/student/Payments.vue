<script setup>
// Payment confirmations for the parent, with the "governed by the Terms" line.
import { useI18n } from 'vue-i18n';
import { useFetch } from '../../lib/useFetch';
import { formatDate, formatMoney } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Spinner from '../../components/Spinner.vue';
import LegalLink from '../../components/LegalLink.vue';

const { t } = useI18n();
const { data, loading } = useFetch('/student/payments');
</script>

<template>
    <h1 class="section-title">{{ t('payments.title') }}</h1>
    <Spinner v-if="loading && !data" />
    <div v-else-if="data" class="space-y-5">
        <section class="card flex items-center gap-4">
            <span class="badge-icon bg-brand-500"><Icon name="wallet" /></span>
            <div>
                <p class="muted">{{ t('payments.total') }}</p>
                <p class="text-3xl font-bold text-brand-600">{{ formatMoney(data.total_paid, data.currency) }}</p>
            </div>
        </section>

        <section class="card">
            <ul v-if="data.payments.length" class="divide-y divide-gray-100">
                <li v-for="p in data.payments" :key="p.id" class="flex flex-wrap items-center justify-between gap-2 py-3">
                    <div>
                        <p class="text-lg font-bold text-brand-800">{{ formatMoney(p.amount, p.currency) }}</p>
                        <p class="muted">{{ t('payments.paidOn', { date: formatDate(p.paid_at) }) }}</p>
                    </div>
                    <span :class="p.confirmed ? 'pill-active' : 'pill-pending'">{{ p.confirmed ? t('payments.confirmed') : t('payments.awaiting') }}</span>
                </li>
            </ul>
            <p v-else class="muted">{{ t('payments.empty') }}</p>
            <p class="mt-4 border-t pt-3 text-xs text-gray-500">
                <Icon name="shield" :size="14" class="inline" /> {{ t('legal.paymentsGoverned') }}
                <LegalLink slug="terms" :label="t('legal.terms')" />
            </p>
        </section>
    </div>
</template>
