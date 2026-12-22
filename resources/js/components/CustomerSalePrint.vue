<script setup>
import { computed, inject } from 'vue';

const props = defineProps({ receipt: { type: Object, required: true }, date: { type: String, required: true } });
const { tr, language } = inject('locale');
const locale = computed(() => language.value === 'my' ? 'my-MM' : 'en-GB');
const integer = computed(() => new Intl.NumberFormat(locale.value));
const fraction = computed(() => new Intl.NumberFormat(locale.value, { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
const number = value => integer.value.format(BigInt(value));
const money = value => number(value) + ' MMK';
const stones = gems => gems.map(gem => `${tr('inventory.gems.' + gem.type)} × ${number(gem.quantity)}`).join(' · ');

function weight(hundredths, wastage = false) {
    const n = BigInt(hundredths);
    const kyattha = n / 12800n;
    const pae = n % 12800n / 800n;
    const yway = fraction.value.format(Number(n % 800n) / 100);
    const parts = [];
    if (!wastage || kyattha) parts.push(number(kyattha) + ' ' + tr('inventory.kyattha'));
    if (!wastage || pae) parts.push(number(pae) + ' ' + tr('inventory.pae'));
    parts.push(yway + ' ' + tr('inventory.yway'));
    return parts.join(' · ');
}
</script>

<template>
    <article class="customer-print" :aria-label="tr('sale.receipt')">
        <div class="customer-paid-watermark" aria-hidden="true">PAID</div>
        <div class="customer-print-content">
            <header class="customer-shop">
                <div class="customer-shop-rule" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none"><path d="m12 1 11 11-11 11L1 12Zm0 6 5 5-5 5-5-5Z" stroke="currentColor" stroke-width="1.2"/></svg>
                </div>
                <h1>{{ receipt.shop.name }}</h1>
                <address v-if="receipt.shop.address || receipt.shop.phone">
                    <span v-if="receipt.shop.address">{{ receipt.shop.address }}</span>
                    <span v-if="receipt.shop.phone">{{ receipt.shop.phone }}</span>
                </address>
            </header>
            <div class="customer-meta">
                <div><b>{{ tr('sale.receipt') }}</b><code>{{ receipt.code }}</code></div>
                <div><b>{{ tr('shopProfile.issued') }}</b><time :datetime="receipt.soldAt">{{ date }}</time></div>
            </div>
            <dl v-if="receipt.channel" class="customer-sale-route customer-summary-table">
                <div><dt>{{ tr('sale.sourceLabel') }}</dt><dd>{{ tr(receipt.channel === 'online' ? 'sale.sourceOnline' : 'sale.sourceInStore') }}</dd></div>
                <div><dt>{{ tr('sale.handoverLabel') }}</dt><dd>{{ tr(receipt.fulfilment === 'delivery' ? 'sale.handoverDelivery' : receipt.fulfilment === 'pickup' ? 'sale.handoverPickup' : 'sale.handoverCounter') }}</dd></div>
                <div><dt>{{ tr('sale.paymentMethodLabel') }}</dt><dd>{{ tr(receipt.fulfilment === 'delivery' && receipt.payment.method === 'cash' ? 'sale.paymentCod' : 'sale.' + receipt.payment.method) }}</dd></div>
            </dl>
            <table class="customer-lines">
                <colgroup><col><col class="customer-charges-column"></colgroup>
                <thead><tr><th scope="col">{{ tr('shopProfile.itemDetails') }}</th><th scope="col">{{ tr('sale.receiptAmount') }}</th></tr></thead>
                <tbody>
                    <tr v-for="(item, index) in receipt.items" :key="item.code">
                        <td>
                            <h2><small>{{ number(index + 1) }}</small> {{ item.name }}</h2>
                            <div class="customer-line-meta">
                                <div><code>{{ item.code }}</code> <b>{{ language === 'my' ? item.grade.label_my : item.grade.label_en }}</b></div>
                                <template v-if="item.net != null">
                                    <div>{{ tr('inventory.weight') }}: {{ weight(item.gross) }}</div>
                                    <div>{{ tr('inventory.gems.net') }}: {{ weight(item.net) }}</div>
                                </template>
                                <div v-else>{{ weight(item.gross) }}</div>
                                <div>{{ tr('shopRates.goldRate') }}: {{ number(item.rate) }} {{ tr('shopRates.unit') }}</div>
                                <div v-if="item.gemstones?.length">{{ tr('inventory.gems.heading') }}: {{ stones(item.gemstones) }}</div>
                            </div>
                        </td>
                        <td>
                            <b class="customer-line-total">{{ number(item.total) }}</b>
                            <dl class="customer-costs">
                                <div><dt>{{ tr('sale.reviewGoldValue') }}</dt><dd>{{ number(item.gold) }}</dd></div>
                                <div v-if="item.gemstoneValue != null" class="customer-gemstone-cost"><dt>{{ tr('sale.stoneValue') }}</dt><dd>{{ number(item.gemstoneValue) }}</dd></div>
                                <div><dt>{{ tr('sale.reviewWastageValue') }} <small>({{ weight(item.wastageWeight, true) }})</small></dt><dd>{{ number(item.wastage) }}</dd></div>
                                <div><dt>{{ tr('inventory.workmanship') }}</dt><dd>{{ number(item.workmanship) }}</dd></div>
                            </dl>
                        </td>
                    </tr>
                </tbody>
            </table>
            <footer class="customer-summary">
                <dl class="customer-summary-table">
                    <div><dt>{{ tr('sale.reviewSubtotal') }}</dt><dd>{{ number(receipt.subtotal) }}</dd></div>
                    <div><dt>{{ tr('sale.reviewDiscount') }}</dt><dd>{{ BigInt(receipt.discount) > 0n ? '−' : '' }}{{ number(receipt.discount) }}</dd></div>
                </dl>
                <div class="customer-due">
                    <b>{{ tr('sale.receiptPaid') }} · {{ tr(receipt.fulfilment === 'delivery' && receipt.payment.method === 'cash' ? 'sale.paymentCod' : 'sale.' + receipt.payment.method) }}</b>
                    <dl><div><dt>{{ tr('sale.paidTotal') }}</dt><dd>{{ money(receipt.total) }}</dd></div></dl>
                </div>
                <dl v-if="receipt.payment.method === 'cash'" class="customer-summary-table">
                    <div><dt>{{ tr('sale.cashReceived') }}</dt><dd>{{ money(receipt.payment.received) }}</dd></div>
                    <div><dt>{{ tr('sale.cashChange') }}</dt><dd>{{ money(receipt.payment.change) }}</dd></div>
                </dl>
                <dl v-else class="customer-summary-table"><div><dt>{{ tr('pickup.transactionReference') }}</dt><dd>{{ receipt.payment.reference }}</dd></div></dl>
                <p class="customer-keep">{{ tr('shopProfile.keepReceipt') }}</p>
            </footer>
        </div>
    </article>
</template>
