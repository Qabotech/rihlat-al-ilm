<script setup>
// Payment confirmation screen (staff): amount + subscription dates + the
// "payments are governed by the Terms" line.
import { formatDate, formatMoney } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';
import { useI18n } from 'vue-i18n';

const { t } = useI18n();

defineProps({ receipt: Object });
const emit = defineEmits(['close']);
</script>

<template>
    <Modal :open="!!receipt" :title="t('staff.receipt.title')" @close="emit('close')">
        <div v-if="receipt" class="text-center">
            <span class="badge-icon mx-auto mb-3 h-16 w-16 bg-brand-500"><Icon name="check" :size="30" /></span>
            <p class="text-3xl font-bold text-brand-600">{{ formatMoney(receipt.payment.amount, receipt.payment.currency) }}</p>
            <p class="muted">{{ t('staff.receipt.paid', { name: receipt.child_name, date: formatDate(receipt.payment.paid_at) }) }}</p>
            <p class="mt-3">
                <span :class="receipt.payment.confirmed ? 'pill-active' : 'pill-pending'">{{ receipt.payment.confirmed ? t('staff.common.confirmed') : t('staff.receipt.awaiting') }}</span>
            </p>
            <p v-if="receipt.subscription?.status === 'active'" class="mt-3 text-sm">
                {{ t('staff.receipt.active') }} <b>{{ formatDate(receipt.subscription.start_at) }}</b> → <b>{{ formatDate(receipt.subscription.end_at) }}</b>
            </p>
            <p class="mt-4 border-t pt-3 text-xs text-gray-500">
                <i18n-t keypath="staff.receipt.governedBy" tag="span">
                    <template #terms><RouterLink :to="{ name: 'legal', params: { slug: 'terms' } }" class="font-semibold text-brand-600 underline">{{ t('legal.terms') }}</RouterLink></template>
                </i18n-t>
            </p>
            <button class="btn-gold mt-4" @click="emit('close')">{{ t('staff.receipt.done') }}</button>
        </div>
    </Modal>
</template>
