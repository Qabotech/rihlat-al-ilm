<script setup>
// Payment confirmation screen (staff): amount + subscription dates + the
// "payments are governed by the Terms" line.
import { formatDate, formatMoney } from '../../i18n';
import Icon from '../../components/Icon.vue';
import Modal from '../../components/Modal.vue';

defineProps({ receipt: Object });
const emit = defineEmits(['close']);
</script>

<template>
    <Modal :open="!!receipt" title="Payment recorded" @close="emit('close')">
        <div v-if="receipt" class="text-center">
            <span class="badge-icon mx-auto mb-3 h-16 w-16 bg-brand-500"><Icon name="check" :size="30" /></span>
            <p class="text-3xl font-bold text-brand-600">{{ formatMoney(receipt.payment.amount, receipt.payment.currency) }}</p>
            <p class="muted">{{ receipt.child_name }} · paid {{ formatDate(receipt.payment.paid_at) }}</p>
            <p class="mt-3">
                <span :class="receipt.payment.confirmed ? 'pill-active' : 'pill-pending'">{{ receipt.payment.confirmed ? 'Confirmed' : 'Awaiting confirmation' }}</span>
            </p>
            <p v-if="receipt.subscription?.status === 'active'" class="mt-3 text-sm">
                Subscription active: <b>{{ formatDate(receipt.subscription.start_at) }}</b> → <b>{{ formatDate(receipt.subscription.end_at) }}</b>
            </p>
            <p class="mt-4 border-t pt-3 text-xs text-gray-500">
                Payments are governed by the
                <RouterLink :to="{ name: 'legal', params: { slug: 'terms' } }" class="font-semibold text-brand-600 underline">Terms of Service</RouterLink>.
            </p>
            <button class="btn-gold mt-4" @click="emit('close')">Done</button>
        </div>
    </Modal>
</template>
