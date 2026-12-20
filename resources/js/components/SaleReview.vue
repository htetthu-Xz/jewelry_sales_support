<script setup>
import { computed, inject, ref } from 'vue';
import { isStoneSet, normalizeDigits, reviewTotals } from '../sales/reviewPricing.js';

const props = defineProps({
    items: { type: Array, required: true },
    discount: { type: String, required: true },
    busy: Boolean, locked: Boolean, checkoutError: String,
    customerName: String, customerPhone: String, customerError: String,
});
const emit = defineEmits(['update:discount', 'update:customerName', 'update:customerPhone', 'confirm']);
const { tr, language } = inject('locale');
const totals = computed(() => reviewTotals(props.items, props.discount));
const cash = ref('');
const digits = computed(() => normalizeDigits(cash.value));
const received = computed(() => /^[0-9]{1,30}$/.test(digits.value) ? BigInt(digits.value) : null);
const change = computed(() => received.value !== null && totals.value.due !== null && received.value >= totals.value.due
    ? received.value - totals.value.due : null);
const cashError = computed(() => {
    if (!digits.value || totals.value.due === null) return '';
    if (received.value === null) return 'sale.reviewDiscountInvalid';
    return change.value === null ? 'sale.cashShort' : '';
});
function confirm() {
    if (props.busy) return;
    if (props.locked) emit('confirm');
    else if (change.value !== null) emit('confirm', {
        received: received.value.toString(), due: totals.value.due.toString(), discount: totals.value.discount.toString(),
    });
}
const formatter = computed(() => new Intl.NumberFormat(language.value === 'my' ? 'my-MM' : 'en-US'));
const amount = value => formatter.value.format(value);
const stoneLabels = stones => stones.map(stone => `${tr('inventory.gems.' + stone.type)} × ${amount(stone.quantity)}`).join(' · ');
const goldWeight = ({ kyattha, pae, yway }) => `${amount(kyattha)} / ${amount(pae)} / ${new Intl.NumberFormat(language.value === 'my' ? 'my-MM' : 'en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(Number(yway))}`;
const gradeLabel = grade => language.value === 'my' ? grade.label_my : grade.label_en;
</script>

<template>
    <div class="sale-preview-grid sale-price-grid">
        <section class="sale-preview-panel" aria-labelledby="sale-breakdown-heading">
            <h2 id="sale-breakdown-heading">{{ tr('sale.reviewBreakdown') }}</h2>
            <div class="sale-scroll-region sale-price-items" tabindex="0" role="region" :aria-label="tr('sale.reviewBreakdown')">
                <article v-for="item in items" :key="item.code" class="sale-summary-card">
                    <header class="sale-summary-head">
                        <div>
                            <strong>{{ item.name }}</strong>
                            <code>{{ item.code }} · {{ gradeLabel(item.grade) }}</code>
                        </div>
                        <span v-if="isStoneSet(item)" class="sale-stone-badge">{{ tr('inventory.gems.stoneSet') }}</span>
                    </header>
                    <dl>
                        <div><dt>{{ tr('shopRates.goldRate') }} <small class="sale-rate-source">{{ tr('shopRates.source.' + item.rate.source) }}</small></dt><dd>{{ amount(item.rate.amount) }} {{ tr('shopRates.unit') }}</dd></div>
                        <div v-if="isStoneSet(item)" class="sale-stone-net"><dt>{{ tr('inventory.gems.net') }} <small class="sale-rate-source">{{ tr('sale.stoneWeightHelp') }}</small></dt><dd>{{ goldWeight(item.goldWeight) }} <small class="sale-rate-source">{{ tr('inventory.weightUnits') }}</small></dd></div>
                        <div><dt>{{ tr('sale.reviewGoldValue') }}</dt><dd>{{ amount(item.gold) }} MMK</dd></div>
                        <div v-if="isStoneSet(item)" class="sale-stone-value"><dt>{{ tr('sale.stoneValue') }} <small class="sale-rate-source">{{ stoneLabels(item.gemstones) }}</small></dt><dd>{{ amount(item.gemstoneValue) }} MMK</dd></div>
                        <div><dt>{{ tr('sale.reviewWastageValue') }}</dt><dd>{{ amount(item.wastage) }} MMK</dd></div>
                        <div><dt>{{ tr('inventory.workmanship') }}</dt><dd>{{ amount(item.workmanship) }} MMK</dd></div>
                        <div class="sale-price-line-total"><dt>{{ tr('sale.reviewPieceTotal') }}</dt><dd>{{ amount(item.total) }} MMK</dd></div>
                    </dl>
                </article>
            </div>
        </section>

        <section class="sale-preview-panel sale-price-summary" aria-labelledby="sale-totals-heading">
            <h2 id="sale-totals-heading">{{ tr('sale.reviewSummary') }}</h2>
            <dl class="sale-totals sale-price-totals">
                <div><dt>{{ tr('sale.reviewSubtotal') }}</dt><dd>{{ amount(totals.subtotal) }} MMK</dd></div>
            </dl>
            <label class="sale-price-discount" for="sale-review-discount">{{ tr('sale.reviewDiscount') }} (MMK)</label>
            <input id="sale-review-discount" type="text" inputmode="numeric" autocomplete="off"
                :value="discount" :placeholder="amount(0)" :disabled="locked"
                :aria-invalid="Boolean(totals.error)" :aria-describedby="totals.error ? 'sale-review-discount-error' : undefined"
                @input="emit('update:discount', $event.target.value)">
            <p v-if="totals.error" id="sale-review-discount-error" class="sale-price-error" role="alert">{{ tr(totals.error) }}</p>
            <dl class="sale-totals sale-price-totals">
                <div class="sale-due" aria-live="polite">
                    <dt>{{ tr('sale.reviewAmountDue') }}</dt>
                    <dd>{{ totals.due === null ? '—' : amount(totals.due) + ' MMK' }}</dd>
                </div>
            </dl>
            <section class="sale-customer" aria-labelledby="sale-customer-heading">
                <div class="sale-payment-heading">
                    <h3 id="sale-customer-heading">{{ tr('salesHistory.customerDetails') }}</h3>
                    <span class="sale-payment-badge">{{ tr('salesHistory.optional') }}</span>
                </div>
                <div class="sale-customer-fields">
                    <div>
                        <label for="sale-customer-name">{{ tr('salesHistory.customerName') }}</label>
                        <input id="sale-customer-name" type="text" :value="customerName" maxlength="120" autocomplete="off" :disabled="locked"
                            :aria-invalid="customerError === 'name'" :aria-describedby="customerError === 'name' ? 'sale-customer-error' : 'sale-customer-help'"
                            @input="emit('update:customerName', $event.target.value)">
                    </div>
                    <div>
                        <label for="sale-customer-phone">{{ tr('salesHistory.phone') }}</label>
                        <input id="sale-customer-phone" type="tel" :value="customerPhone" maxlength="32" autocomplete="off" :disabled="locked"
                            :aria-invalid="customerError === 'phone'" :aria-describedby="customerError === 'phone' ? 'sale-customer-error' : 'sale-customer-help'"
                            @input="emit('update:customerPhone', $event.target.value)">
                    </div>
                </div>
                <p v-if="customerError" id="sale-customer-error" class="sale-price-error" role="alert">{{ tr('salesHistory.' + (customerError === 'phone' ? 'phoneInvalid' : 'nameInvalid')) }}</p>
                <p id="sale-customer-help" class="sale-preview-hint">{{ tr('salesHistory.customerHelp') }}</p>
            </section>
            <section class="sale-payment" aria-labelledby="sale-payment-heading">
                <div class="sale-payment-heading">
                    <h3 id="sale-payment-heading">{{ tr('sale.payment') }}</h3>
                    <span class="sale-payment-badge">{{ tr('sale.cash') }}</span>
                </div>
                <label for="sale-cash">{{ tr('sale.cashReceived') }} (MMK)</label>
                <div class="sale-payment-cash">
                    <input id="sale-cash" v-model="cash" inputmode="numeric" autocomplete="off" maxlength="30"
                        :disabled="locked" :aria-invalid="!!cashError" :aria-describedby="cashError ? 'sale-cash-error' : undefined">
                    <button type="button" class="sale-draft-secondary" :disabled="locked || totals.due === null"
                        @click="cash = totals.due.toString()">{{ tr('sale.cashExact') }}</button>
                </div>
                <p v-if="cashError" id="sale-cash-error" class="sale-price-error" role="alert">{{ tr(cashError) }}</p>
                <dl class="sale-totals sale-price-totals sale-payment-change">
                    <div aria-live="polite"><dt>{{ tr('sale.cashChange') }}</dt><dd>{{ change === null ? '—' : amount(change) + ' MMK' }}</dd></div>
                </dl>
                <button type="button" class="sale-review sale-payment-confirm" :aria-busy="busy"
                    :disabled="busy || (!locked && change === null)" @click="confirm">
                    <span v-if="busy" class="sale-review-spinner" aria-hidden="true"></span>
                    {{ tr(locked && !busy ? 'sale.checkoutRetryButton' : 'sale.confirmSale') }}
                </button>
                <p v-if="checkoutError" class="sale-price-error" role="alert">
                    {{ tr(checkoutError) }}
                    <a v-if="checkoutError === 'shopProfile.checkoutRequired'" class="shop-profile-open" href="/shop-settings" target="_blank" rel="noopener">{{ tr('shopProfile.open') }}</a>
                </p>
                <p v-else class="sale-preview-hint">{{ tr('sale.checkoutHelp') }}</p>
            </section>
        </section>
    </div>
</template>
