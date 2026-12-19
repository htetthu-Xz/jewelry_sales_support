<script setup>
import { computed, inject } from 'vue';
import CustomerSalePrint from '../components/CustomerSalePrint.vue';

const props = defineProps({ receipt: { type: Object, required: true } });
const { tr, language } = inject('locale');
const date = computed(() => new Intl.DateTimeFormat(language.value === 'my' ? 'my-MM' : 'en-GB', {
    timeZone: 'Asia/Yangon', dateStyle: 'medium', timeStyle: 'short',
}).format(new Date(props.receipt.soldAt)));

function printReceipt() {
    if (props.receipt.shop) window.print();
}
</script>

<template>
    <div class="workarea sale-receipt-page history-receipt-preview">
        <header class="history-receipt-toolbar">
            <div>
                <a class="back-action" href="/sales/history">
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m12 5-7 7 7 7M5 12h14" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    {{ tr('salesHistory.backToHistory') }}
                </a>
                <h1>{{ tr('salesHistory.receiptPreview') }}</h1>
            </div>
            <button v-if="receipt.shop" type="button" class="history-receipt-print" @click="printReceipt">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V3h10v5M7 17H4V8h16v9h-3M7 14h10v7H7zM16 11h1" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                {{ tr('sale.printReceipt') }}
            </button>
        </header>
        <CustomerSalePrint v-if="receipt.shop" :receipt="receipt" :date="date" />
        <p v-else class="receipt-unavailable" role="status">{{ tr('shopProfile.legacyReceipt') }}</p>
    </div>
</template>