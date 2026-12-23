<script setup>
import { computed, inject, reactive, ref } from 'vue';
import { salesChart } from '../sales/dashboardChart';

const role=inject('internalRole','admin');
const { tr, language } = inject('locale');
const props = defineProps({ payload: { type: Object, required: true }, token: { type: String, required: true } });
const goldRates = ref(props.payload.goldRates ?? { status: 'unavailable', rates: [] });
const refreshing = ref(false);
const refreshFeedback = ref('');
const referenceRates = computed(() => goldRates.value.rates ?? []);
const ratesStatus = computed(() => goldRates.value.status ?? 'unavailable');
const ratesUsable = computed(() => ratesStatus.value === 'current' && referenceRates.value.length > 0);

async function refreshRates() {
    if (refreshing.value) return;
    refreshing.value = true;
    refreshFeedback.value = '';
    try {
        const response = await fetch('/dashboard/gold-rates/refresh', {
            method: 'POST', credentials: 'same-origin',
            headers: { 'X-CSRF-TOKEN': props.token, Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('Refresh request failed');
        const result = await response.json();
        if (!result.goldRates || !['current', 'stale', 'unavailable'].includes(result.goldRates.status)
            || !Array.isArray(result.goldRates.rates)) throw new Error('Invalid refresh response');
        goldRates.value = result.goldRates;
        refreshFeedback.value = ['completed', 'cooldown', 'backoff', 'failed', 'unavailable'].includes(result.feedback)
            ? result.feedback : 'failed';
    } catch {
        refreshFeedback.value = 'failed';
    } finally {
        refreshing.value = false;
    }
}

const mode = ref('exchange');
const oldGrade = ref('');
const newGrade = ref('');
const oldWeight = reactive({ kyattha: '0', pae: '8', yway: '0' });
const newWeight = reactive({ kyattha: '0', pae: '8', yway: '0' });
const number = value => new Intl.NumberFormat(language.value === 'my' ? 'my-MM' : 'en-US').format(value);
const money = value => `${number(value)} MMK`;
const rateName = rate => language.value === 'my' ? rate.labelMy : rate.labelEn;
const time = value => new Intl.DateTimeFormat(language.value === 'my' ? 'my-MM' : 'en-GB', {
    dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Yangon',
}).format(new Date(value));

// Reference calculation only; never used for checkout or stored transactions.
const hundredths = weight => {
    if (!/^(0|[1-9]\d{0,3})$/.test(weight.kyattha) || !/^(?:[0-9]|1[0-5])$/.test(weight.pae)
        || !/^[0-7](?:\.\d{1,2})?$/.test(weight.yway)) return null;
    const [whole, fraction = ''] = weight.yway.split('.');
    return BigInt(weight.kyattha) * 12800n + BigInt(weight.pae) * 800n
        + BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0') || '0');
};
const estimateAmount = (weight, gradeCode, side) => {
    const units = hundredths(weight);
    const rate = referenceRates.value.find(row => row.code === (gradeCode || referenceRates.value[0]?.code));
    if (units === null || !rate) return null;
    const numerator = units * BigInt(rate[side]);
    // Whole-MMK display for the illustration; this is not a shop rounding rule.
    return (numerator + 6400n) / 12800n;
};
const estimate = computed(() => {
    if (!ratesUsable.value) return null;
    const oldAmount = estimateAmount(oldWeight, oldGrade.value, 'buy');
    const newAmount = estimateAmount(newWeight, newGrade.value, 'sell');
    if (mode.value === 'sell') return newAmount;
    if (mode.value === 'buyback') return oldAmount;
    return oldAmount === null || newAmount === null ? null : newAmount - oldAmount;
});
const estimateLabel = computed(() => tr(`dashboard.estimate.${mode.value}`));
const sales = props.payload.sales;
const chart = salesChart(sales.trend);
const chartLocale = computed(() => language.value === 'my' ? 'my-MM' : 'en-GB');
const chartDay = value => new Intl.DateTimeFormat(chartLocale.value, {
    month: 'short', day: 'numeric', timeZone: 'Asia/Yangon',
}).format(new Date(value + 'T00:00:00Z'));
const axisAmount = value => new Intl.NumberFormat(chartLocale.value, {
    notation: value >= 1000000000000000n ? 'scientific' : 'compact',
    maximumFractionDigits: 1,
}).format(value);
</script>

<template>
    <div class="workarea dashboard-overview-page">
        <div class="crumb">{{ tr('navigation.workspace') }}</div>
        <div class="dashboard-page-heading">
            <h1 id="dashboard-title">{{ tr('dashboard.title') }}</h1>
        </div>

        <div v-if="payload.missingShopGrades?.length" class="shop-rate-banner" role="status">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>
            <div>
                <strong>{{ tr('shopRates.dashboardMissing') }}</strong>
                <p>{{ payload.missingShopGrades.map(grade => language === 'my' ? grade.label_my : grade.label_en).join(', ') }} · {{ tr('shopRates.dashboardReference') }}</p>
            </div>
            <a class="shop-rate-primary" href="/shop-rates">{{ role==='staff'?tr('team.viewRates'):tr('shopRates.set') }}</a>
        </div>
        <div class="dashboard-panel-grid">
            <div class="dashboard-panel-stack">
<section class="dashboard-panel dashboard-shop-panel" :aria-label="tr('dashboard.shopOverview')">
                <div class="dashboard-panel-heading"><h2>{{ role==='staff'?tr('team.staffOverview'):tr('dashboard.shopOverview') }}</h2><span class="dashboard-small-badge">{{ tr('dashboard.today') }}</span></div>
                <div class="dashboard-stat-grid">
                    <div class="dashboard-stat"><span>{{ tr('dashboard.salesToday') }}</span><strong>{{ money(BigInt(sales.amount)) }}</strong></div>
                    <div class="dashboard-stat"><span>{{ tr('dashboard.salesReceipts') }}</span><strong>{{ number(sales.receipts) }}</strong></div>
                    <div class="dashboard-stat"><span>{{ tr('dashboard.piecesSold') }}</span><strong>{{ number(sales.pieces) }}</strong></div>
                    <div class="dashboard-stat"><span>{{ tr('dashboard.availableStock') }}</span><strong>{{ number(payload.available) }}</strong></div>
                </div>
                <div class="dashboard-shop-foot"><span>{{ tr('dashboard.unavailable') }}: <strong>{{ number(payload.unavailable) }}</strong></span><span>{{ tr('dashboard.newToday') }}: <strong>{{ number(payload.newToday) }}</strong></span></div>
            </section>
<section class="dashboard-panel dashboard-trend-panel" :aria-label="tr('dashboard.salesTrend')">
                <div class="dashboard-panel-heading"><h2>{{ tr('dashboard.salesTrend') }}</h2><span class="dashboard-small-badge">{{ tr('dashboard.lastSevenDays') }}</span></div>
                <svg class="dashboard-chart" viewBox="0 0 520 260" role="img" :aria-label="tr('dashboard.trendDescription')">
                    <g v-for="tick in chart.ticks" :key="String(tick.value)"><line x1="42" :y1="tick.y" x2="500" :y2="tick.y" class="dashboard-chart-grid"/><text x="35" :y="tick.y + 4" text-anchor="end">{{ axisAmount(tick.value) }}</text></g>
                    <path :d="chart.fill" class="dashboard-chart-fill"/><path :d="chart.line" class="dashboard-chart-line"/>
                    <g v-for="point in chart.points" :key="point.date"><title>{{ chartDay(point.date) }}: {{ money(BigInt(point.amount)) }}</title><circle :cx="point.x" :cy="point.y" r="4" class="dashboard-chart-point"/><text :x="point.x" y="242" text-anchor="middle">{{ chartDay(point.date) }}</text></g>
                </svg>
                <ul class="dashboard-visually-hidden"><li v-for="point in chart.points" :key="point.date">{{ chartDay(point.date) }}: {{ money(BigInt(point.amount)) }}</li></ul>
                <p class="dashboard-data-foot">{{ tr('dashboard.trendFoot') }}</p>
            </section>
</div>
<div class="dashboard-panel-stack">
<section class="dashboard-panel dashboard-rates-panel" :aria-label="tr('dashboard.goldRates')">
                <div class="dashboard-panel-heading"><h2>{{ tr('dashboard.goldRates') }}</h2><div class="dashboard-rate-actions"><span v-if="ratesStatus !== 'current'" class="dashboard-small-badge">{{ tr(`dashboard.rateStatus.${ratesStatus}`) }}</span><button class="dashboard-refresh-button" type="button" :disabled="refreshing" :aria-busy="refreshing" @click="refreshRates"><svg class="dashboard-refresh-icon" :class="{ 'is-spinning': refreshing }" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="M20 7v5h-5M4 17v-5h5M5.9 9A7 7 0 0 1 18 7l2 5M4 12l2 5a7 7 0 0 0 12.1-2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg><span>{{ tr('dashboard.refresh') }}</span></button></div></div>
                <span v-if="refreshing" class="dashboard-visually-hidden" role="status" aria-live="polite">{{ tr('dashboard.refreshing') }}</span>
                <p v-if="refreshFeedback" class="dashboard-refresh-feedback" role="status" aria-live="polite">{{ tr(`dashboard.refreshFeedback.${refreshFeedback}`) }}</p>
                <p class="dashboard-panel-subtitle">{{ tr('dashboard.referenceRates') }}</p>
                <div v-if="referenceRates.length" class="dashboard-table-wrap" :class="{ 'is-refreshing': refreshing }"><table><thead><tr><th scope="col">{{ tr('dashboard.purity') }}</th><th scope="col">{{ tr('dashboard.buy') }}</th><th scope="col">{{ tr('dashboard.sell') }}</th><th scope="col">{{ tr('dashboard.change') }}</th></tr></thead><tbody><tr v-for="rate in referenceRates" :key="rate.code"><th scope="row">{{ rateName(rate) }}</th><td :data-label="tr('dashboard.buy')">{{ number(rate.buy) }}</td><td :data-label="tr('dashboard.sell')">{{ number(rate.sell) }}</td><td :data-label="tr('dashboard.change')" :class="rate.change >= 0 ? 'is-positive' : 'is-negative'">{{ rate.change >= 0 ? '▲ +' : '▼ −' }}{{ number(Math.abs(rate.change)) }}</td></tr></tbody></table></div>
                <p v-else class="dashboard-data-foot">{{ tr('dashboard.ratesUnavailable') }}</p>
                <p v-if="referenceRates.length" class="dashboard-data-foot">{{ tr('dashboard.rateSource') }} · {{ time(referenceRates[0].recordedAt) }}</p>
            </section>
<section class="dashboard-panel dashboard-estimate-panel" :aria-label="tr('dashboard.quickEstimate')">
                <div class="dashboard-panel-heading"><h2>{{ tr('dashboard.quickEstimate') }}</h2><span v-if="ratesStatus !== 'current'" class="dashboard-small-badge">{{ tr(`dashboard.rateStatus.${ratesStatus}`) }}</span></div>
                <template v-if="ratesUsable">
                <div class="dashboard-estimate-tabs" role="group" :aria-label="tr('dashboard.estimateMode')"><button v-for="option in ['sell', 'buyback', 'exchange']" :key="option" type="button" :aria-pressed="mode === option" :class="{ active: mode === option }" @click="mode = option">{{ tr(`dashboard.mode.${option}`) }}</button></div>
                <div v-if="mode !== 'sell'" class="dashboard-estimate-piece"><h3>{{ tr('dashboard.oldPiece') }}</h3><div class="dashboard-estimate-fields"><label>{{ tr('dashboard.purity') }}<select v-model="oldGrade"><option v-for="rate in referenceRates" :key="rate.code" :value="rate.code">{{ rateName(rate) }}</option></select></label><label>{{ tr('inventory.kyattha') }}<input v-model="oldWeight.kyattha" inputmode="numeric"></label><label>{{ tr('inventory.pae') }}<input v-model="oldWeight.pae" inputmode="numeric"></label><label>{{ tr('inventory.yway') }}<input v-model="oldWeight.yway" inputmode="decimal"></label></div></div>
                <div v-if="mode !== 'buyback'" class="dashboard-estimate-piece"><h3>{{ tr('dashboard.newPiece') }}</h3><div class="dashboard-estimate-fields"><label>{{ tr('dashboard.purity') }}<select v-model="newGrade"><option v-for="rate in referenceRates" :key="rate.code" :value="rate.code">{{ rateName(rate) }}</option></select></label><label>{{ tr('inventory.kyattha') }}<input v-model="newWeight.kyattha" inputmode="numeric"></label><label>{{ tr('inventory.pae') }}<input v-model="newWeight.pae" inputmode="numeric"></label><label>{{ tr('inventory.yway') }}<input v-model="newWeight.yway" inputmode="decimal"></label></div></div>
                <div class="dashboard-estimate-result"><span>{{ estimateLabel }}</span><strong>{{ estimate === null ? tr('dashboard.invalidWeight') : money(estimate) }}</strong></div>
                </template>
                <p v-else class="dashboard-data-foot">{{ tr('dashboard.estimateUnavailable') }}</p>
                <p class="dashboard-estimate-note">{{ tr('dashboard.estimateReferenceDisclaimer') }}</p>
            </section>
</div>

            <section class="dashboard-panel dashboard-transactions-panel" :aria-label="tr('dashboard.recentTransactions')">
                <div class="dashboard-panel-heading"><h2>{{ tr('dashboard.recentTransactions') }}</h2><a href="/sales/history" class="dashboard-small-badge dashboard-history-link">{{ tr('dashboard.viewAllSales') }}</a></div>
                <div class="dashboard-table-wrap"><table><thead><tr><th scope="col">{{ tr('dashboard.reference') }}</th><th scope="col">{{ tr('dashboard.type') }}</th><th scope="col">{{ tr('dashboard.time') }}</th><th scope="col">{{ tr('dashboard.amount') }}</th></tr></thead><tbody>
                    <tr v-for="entry in sales.recent" :key="entry.reference"><th scope="row">{{ entry.reference }}</th><td><span class="dashboard-type-pill type-sale">{{ tr('dashboard.mode.sale') }}</span></td><td>{{ time(entry.at) }}</td><td>{{ money(BigInt(entry.amount)) }}</td></tr>
                    <tr v-if="!sales.recent.length"><td colspan="4">{{ tr('dashboard.noCompletedSales') }}</td></tr>
                </tbody></table></div>
            </section>
        </div>
    </div>
</template>
