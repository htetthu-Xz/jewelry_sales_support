<script setup>
import { computed, inject, onBeforeUnmount, onMounted, ref } from 'vue';
import CustomerSalePrint from '../components/CustomerSalePrint.vue';
import { takeReceiptArrival } from '../sales/receiptArrival.js';

const props = defineProps({ receipt: { type: Object, required: true } });
const { tr, language } = inject('locale');
const locale = computed(() => language.value === 'my' ? 'my-MM' : 'en-GB');
const date = computed(() => new Intl.DateTimeFormat(locale.value, {
    timeZone: 'Asia/Yangon', dateStyle: 'medium', timeStyle: 'short',
}).format(new Date(props.receipt.soldAt)));
const formatter = computed(() => new Intl.NumberFormat(locale.value));
const number = value => formatter.value.format(BigInt(value));
const money = value => number(value) + ' MMK';
const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
const playing = ref(takeReceiptArrival(window.location.pathname) && !reducedMotion.matches);
let endTimer;
function finish() {
    playing.value = false;
    window.clearTimeout(endTimer);
}
function handleMotion(e) {
    if (e.matches) finish();
}
function handlePageShow(e) {
    if (e.persisted) finish();
}
function printReceipt() {
    if (props.receipt.shop && !playing.value) window.print();
}
onMounted(() => {
    if (playing.value) endTimer = window.setTimeout(finish, 2500);
    reducedMotion.addEventListener('change', handleMotion);
    window.addEventListener('pageshow', handlePageShow);
});
onBeforeUnmount(() => {
    finish();
    reducedMotion.removeEventListener('change', handleMotion);
    window.removeEventListener('pageshow', handlePageShow);
});
</script>

<template>
    <div class="sale-receipt-page" :class="{ 'receipt-playing': playing }">
        <p class="receipt-complete" role="status">{{ tr('sale.complete') }}</p>
        <div class="receipt-stage">
            <div class="receipt-printer" aria-hidden="true"></div>
            <div class="receipt-feed">
                <article class="receipt-paper" aria-labelledby="receipt-title">
                    <header class="receipt-heading">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m12 2 10 10-10 10L2 12Z" stroke="currentColor" stroke-width="1.5"/></svg>
                        <h1 id="receipt-title">{{ tr('sale.receipt') }}</h1>
                        <p><code>{{ receipt.code }}</code> · <time :datetime="receipt.soldAt">{{ date }}</time></p>
                    </header>
                    <table class="receipt-lines">
                        <thead><tr><th scope="col">{{ tr('sale.receiptItem') }}</th><th scope="col">{{ tr('sale.receiptAmount') }}</th></tr></thead>
                        <tbody>
                            <tr v-for="item in receipt.items" :key="item.code">
                                <td>
                                    <strong>{{ item.name }}</strong>
                                    <small>{{ language === 'my' ? item.grade.label_my : item.grade.label_en }} / <code>{{ item.code }}</code></small>
                                    <details class="receipt-breakdown">
                                        <summary>{{ tr('sale.reviewBreakdown') }}</summary>
                                        <dl>
                                            <div><dt>{{ tr('sale.receiptRate.' + item.source) }}</dt><dd>{{ number(item.rate) }} {{ tr('shopRates.unit') }}</dd></div>
                                            <div><dt>{{ tr('sale.reviewGoldValue') }}</dt><dd>{{ money(item.gold) }}</dd></div>
                                            <div v-if="item.gemstoneValue != null"><dt>{{ tr('sale.stoneValue') }}</dt><dd>{{ money(item.gemstoneValue) }}</dd></div>
                                            <div><dt>{{ tr('sale.reviewWastageValue') }}</dt><dd>{{ money(item.wastage) }}</dd></div>
                                            <div><dt>{{ tr('inventory.workmanship') }}</dt><dd>{{ money(item.workmanship) }}</dd></div>
                                        </dl>
                                    </details>
                                </td>
                                <td>{{ number(item.total) }}</td>
                            </tr>
                        </tbody>
                    </table>
                    <footer class="receipt-settlement">
                        <div class="receipt-stamp">
                            <svg class="receipt-seal" viewBox="0 0 108 75" role="img" :aria-label="tr('sale.receiptPaid')">
                                <g fill="none" stroke="currentColor" transform="rotate(-12 54 37.5)">
                                    <ellipse cx="54" cy="37.5" rx="49" ry="32" stroke-width="2"/>
                                    <ellipse cx="54" cy="37.5" rx="45" ry="28"/>
                                    <path d="m54 16 3 3-3 3-3-3zm0 37 3 3-3 3-3-3zM39 19h8m14 0h8M39 56h8m14 0h8m-49-21 2 2-2 2-2-2zm68 0 2 2-2 2-2-2z"/>
                                    <text x="54" y="45" text-anchor="middle" fill="currentColor" stroke="none">PAID</text>
                                </g>
                            </svg>
                            <svg v-if="playing" class="receipt-stamp-tool" viewBox="0 0 122 145" aria-hidden="true">
                                <defs><linearGradient id="receipt-brass"><stop stop-color="#8d5c2e"/><stop offset=".45" stop-color="#ebc889"/><stop offset="1" stop-color="#a4733c"/></linearGradient></defs>
                                <ellipse cx="61" cy="105" rx="42" ry="14" fill="#301d12" opacity=".16"/>
                                <ellipse cx="61" cy="94" rx="35" ry="15" fill="#261c1b"/>
                                <path d="M26 86v8c0 16 70 16 70 0v-8Z" fill="url(#receipt-brass)" stroke="#76502c"/>
                                <ellipse cx="61" cy="86" rx="35" ry="13" fill="url(#receipt-brass)" stroke="#76502c"/>
                                <ellipse cx="61" cy="85" rx="28" ry="9" fill="none" stroke="#f4dca2"/>
                                <ellipse cx="61" cy="81" rx="14" ry="7" fill="#9a6a40" stroke="#694529"/>
                                <rect x="53" y="46" width="16" height="35" rx="4" fill="#282227"/>
                                <rect x="52" y="61" width="18" height="9" rx="2" fill="url(#receipt-brass)"/>
                                <path d="m36 28 12-11h26l12 11-5 16-11 11H52L41 44Z" fill="#292429" stroke="#bd9259" stroke-width="2"/>
                                <path d="m48 19 26 0 8 10-10 6H50L40 28Z" fill="#494148"/>
                                <path d="m38 28 11-10h24l11 9m-23-3 6 6-6 6-6-6Z" fill="none" stroke="#e4c488"/>
                            </svg>
                        </div>
                        <dl>
                            <div v-if="BigInt(receipt.discount) > 0n" class="receipt-subtotal"><dt>{{ tr('sale.reviewSubtotal') }}</dt><dd>{{ money(receipt.subtotal) }}</dd></div>
                            <div v-if="BigInt(receipt.discount) > 0n" class="receipt-discount"><dt>{{ tr('sale.reviewDiscount') }}</dt><dd>−{{ money(receipt.discount) }}</dd></div>
                            <div class="receipt-total"><dt>{{ tr('sale.paidTotal') }}</dt><dd>{{ money(receipt.total) }}</dd></div>
                            <div><dt>{{ tr('sale.cashReceived') }}</dt><dd>{{ money(receipt.payment.received) }}</dd></div>
                            <div><dt>{{ tr('sale.cashChange') }}</dt><dd>{{ money(receipt.payment.change) }}</dd></div>
                        </dl>
                        <p class="receipt-thanks">{{ tr('sale.receiptThanks') }}</p>
                    </footer>
                </article>
            </div>
        </div>
        <p v-if="!receipt.shop" class="receipt-unavailable">{{ tr('shopProfile.legacyReceipt') }}</p>
        <CustomerSalePrint v-else :receipt="receipt" :date="date" />
        <div class="receipt-actions" :inert="playing ? '' : undefined">
            <button v-if="receipt.shop" class="receipt-print" type="button" :disabled="playing" @click="printReceipt">
                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M7 8V3h10v5M7 17H4V8h16v9h-3M7 13h10v8H7Zm10-2h.01" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" stroke-linecap="round"/></svg>
                {{ tr('sale.printReceipt') }}
            </button>
            <a href="/sales/new">{{ tr('sale.title') }}</a>
        </div>
    </div>
</template>
