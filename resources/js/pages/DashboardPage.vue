<script setup>
import { computed, inject, reactive, ref } from 'vue';
import { dashboardSample } from '../demo/dashboardSample';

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
const oldWeight = reactive({ ...dashboardSample.estimate.oldWeight });
const newWeight = reactive({ ...dashboardSample.estimate.newWeight });
const number = value => new Intl.NumberFormat(language.value === 'my' ? 'my-MM' : 'en-US').format(value);
const money = value => `${number(value)} MMK`;
const rateName = rate => language.value === 'my' ? rate.labelMy : rate.labelEn;
const time = value => new Intl.DateTimeFormat(language.value === 'my' ? 'my-MM' : 'en-GB', {
    dateStyle: 'medium', timeStyle: 'short', timeZone: 'Asia/Yangon',
}).format(new Date(value));

// Demo arithmetic only; never used for a sale, quote, or stored transaction.
const hundredths = weight => {
    if (!/^(0|[1-9]\d{0,3})$/.test(weight.kyattha) || !/^(?:[0-9]|1[0-5])$/.test(weight.pae)
        || !/^[0-7](?:\.\d{1,2})?$/.test(weight.yway)) return null;
    const [whole, fraction = ''] = weight.yway.split('.');
    return BigInt(weight.kyattha) * 12800n + BigInt(weight.pae) * 800n
        + BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0') || '0');
};
const sampleAmount = (weight, gradeCode, side) => {
    const units = hundredths(weight);
    const rate = referenceRates.value.find(row => row.code === (gradeCode || referenceRates.value[0]?.code));
    if (units === null || !rate) return null;
    const numerator = units * BigInt(rate[side]);
    // Whole-MMK display for the illustration; this is not a shop rounding rule.
    return (numerator + 6400n) / 12800n;
};
const estimate = computed(() => {
    if (!ratesUsable.value) return null;
    const oldAmount = sampleAmount(oldWeight, oldGrade.value, 'buy');
    const newAmount = sampleAmount(newWeight, newGrade.value, 'sell');
    if (mode.value === 'sell') return newAmount;
    if (mode.value === 'buyback') return oldAmount;
    return oldAmount === null || newAmount === null ? null : newAmount - oldAmount;
});
const estimateLabel = computed(() => tr(`dashboard.estimate.${mode.value}`));
const chartPoints = dashboardSample.trend.map((entry, index) => ({
    x: 42 + index * 72, y: 216 - entry.amount / dashboardSample.chartMax * 180, ...entry,
}));
const chartLine = chartPoints.map((point, index) => `${index ? 'L' : 'M'} ${point.x} ${point.y}`).join(' ');
const chartFill = `${chartLine} L ${chartPoints.at(-1).x} 216 L ${chartPoints[0].x} 216 Z`;
</script>

<template>
    <div class="workarea dashboard-overview-page">
        <div class="crumb">{{ tr('navigation.workspace') }}</div>
        <div class="dashboard-page-heading">
            <div><h1 id="dashboard-title">{{ tr('dashboard.title') }}</h1><p>{{ tr('dashboard.intro') }}</p></div>
            <span class="dashboard-demo-key">{{ tr('dashboard.dataKey') }}</span>
        </div>

        <div v-if="payload.missingShopGrades?.length" class="shop-rate-banner" role="status">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg>
            <div>
                <strong>{{ tr('shopRates.dashboardMissing') }}</strong>
                <p>{{ payload.missingShopGrades.map(grade => language === 'my' ? grade.label_my : grade.label_en).join(', ') }} · {{ tr('shopRates.dashboardReference') }}</p>
            </div>
            <a class="shop-rate-primary" href="/shop-rates">{{ tr('shopRates.set') }}</a>
        </div>
        <div class="dashboard-panel-grid">
            <div class="dashboard-panel-stack">
<section class="dashboard-panel dashboard-shop-panel" :aria-label="tr('dashboard.shopOverview')">
                <div class="dashboard-panel-heading"><h2>{{ tr('dashboard.shopOverview') }}</h2><span class="dashboard-small-badge">{{ tr('dashboard.today') }}</span></div>
                <div class="dashboard-stat-grid">
                    <div class="dashboard-stat"><span>{{ tr('dashboard.salesToday') }} <small>{{ tr('dashboard.sample') }}</small></span><strong>{{ money(dashboardSample.salesToday) }}</strong></div>
                    <div class="dashboard-stat"><span>{{ tr('dashboard.salesReceipts') }} <small>{{ tr('dashboard.sample') }}</small></span><strong>{{ number(dashboardSample.salesReceipts) }}</strong></div>
                    <div class="dashboard-stat"><span>{{ tr('dashboard.piecesSold') }} <small>{{ tr('dashboard.sample') }}</small></span><strong>{{ number(dashboardSample.piecesSold) }}</strong></div>
                    <div class="dashboard-stat"><span>{{ tr('dashboard.availableStock') }} <small>{{ tr('dashboard.real') }}</small></span><strong>{{ number(payload.available) }}</strong></div>
                </div>
                <div class="dashboard-shop-foot"><span>{{ tr('dashboard.unavailable') }}: <strong>{{ number(payload.unavailable) }}</strong> <small>{{ tr('dashboard.real') }}</small></span><span>{{ tr('dashboard.newToday') }}: <strong>{{ number(payload.newToday) }}</strong> <small>{{ tr('dashboard.real') }}</small></span></div>
            </section>
<section class="dashboard-panel dashboard-trend-panel" :aria-label="tr('dashboard.salesTrend')">
                <div class="dashboard-panel-heading"><h2>{{ tr('dashboard.salesTrend') }}</h2><span class="dashboard-small-badge">{{ tr('dashboard.sample') }} · {{ tr('dashboard.lastSevenDays') }}</span></div>
                <svg class="dashboard-chart" viewBox="0 0 520 260" role="img" :aria-label="tr('dashboard.trendDescription')">
                    <g v-for="tick in dashboardSample.chartTicks" :key="tick"><line x1="42" :y1="216 - tick / dashboardSample.chartMax * 180" x2="500" :y2="216 - tick / dashboardSample.chartMax * 180" class="dashboard-chart-grid"/><text x="35" :y="220 - tick / dashboardSample.chartMax * 180" text-anchor="end">{{ tick === 0 ? '0' : `${tick / 1000000}m` }}</text></g>
                    <path :d="chartFill" class="dashboard-chart-fill"/><path :d="chartLine" class="dashboard-chart-line"/>
                    <g v-for="point in chartPoints" :key="point.day"><circle :cx="point.x" :cy="point.y" r="4" class="dashboard-chart-point"/><text :x="point.x" y="242" text-anchor="middle">{{ point.day }}</text></g>
                </svg>
                <p class="dashboard-data-foot">{{ tr('dashboard.illustrativePeriod') }}</p>
            </section>
</div>
<div class="dashboard-panel-stack">
<section class="dashboard-panel dashboard-rates-panel" :aria-label="tr('dashboard.goldRates')">
                <div class="dashboard-panel-heading"><h2>{{ tr('dashboard.goldRates') }}</h2><div class="dashboard-rate-actions"><span v-if="ratesStatus !== 'current'" class="dashboard-small-badge">{{ tr(`dashboard.rateStatus.${ratesStatus}`) }}</span><button class="dashboard-refresh-button" type="button" :disabled="refreshing" :aria-busy="refreshing" @click="refreshRates"><svg class="dashboard-refresh-icon" :class="{ 'is-spinning': refreshing }" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="M20 7v5h-5M4 17v-5h5M5.9 9A7 7 0 0 1 18 7l2 5M4 12l2 5a7 7 0 0 0 12.1-2" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg><span>{{ tr('dashboard.refresh') }}</span></button></div></div>
                <span v-if="refreshing" class="dashboard-visually-hidden" role="status" aria-live="polite">{{ tr('dashboard.refreshing') }}</span>
                <p v-if="refreshFeedback" class="dashboard-refresh-feedback" role="status" aria-live="polite">{{ tr(`dashboard.refreshFeedback.${refreshFeedback}`) }}</p>
                <p class="dashboard-panel-subtitle">{{ tr('dashboard.referenceRates') }}</p>
                <div v-if="referenceRates.length" class="dashboard-table-wrap" :class="{ 'is-refreshing': refreshing }"><table><thead><tr><th scope="col">{{ tr('dashboard.purity') }}</th><th scope="col">{{ tr('dashboard.buy') }}</th><th scope="col">{{ tr('dashboard.sell') }}</th><th scope="col">{{ tr('dashboard.change') }}</th></tr></thead><tbody><tr v-for="rate in referenceRates" :key="rate.code"><th scope="row">{{ rateName(rate) }}</th><td>{{ number(rate.buy) }}</td><td>{{ number(rate.sell) }}</td><td :class="rate.change >= 0 ? 'is-positive' : 'is-negative'">{{ rate.change >= 0 ? '▲ +' : '▼ −' }}{{ number(Math.abs(rate.change)) }}</td></tr></tbody></table></div>
                <p v-else class="dashboard-data-foot">{{ tr('dashboard.ratesUnavailable') }}</p>
                <p v-if="referenceRates.length" class="dashboard-data-foot">{{ tr('dashboard.rateSource') }} · {{ time(referenceRates[0].recordedAt) }} · {{ tr(`dashboard.rateStatus.${ratesStatus}`) }}</p>
            </section>
<section class="dashboard-panel dashboard-estimate-panel" :aria-label="tr('dashboard.quickEstimate')">
                <div class="dashboard-panel-heading"><h2>{{ tr('dashboard.quickEstimate') }}</h2><span class="dashboard-small-badge">{{ tr(`dashboard.rateStatus.${ratesStatus}`) }}</span></div>
                <p class="dashboard-data-foot">{{ tr('dashboard.estimateReference') }} <span v-if="referenceRates.length">· {{ time(referenceRates[0].recordedAt) }}</span></p>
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
                <div class="dashboard-panel-heading"><h2>{{ tr('dashboard.recentTransactions') }}</h2><span class="dashboard-small-badge">{{ tr('dashboard.sample') }}</span></div>
                <div class="dashboard-table-wrap"><table><thead><tr><th scope="col">{{ tr('dashboard.reference') }}</th><th scope="col">{{ tr('dashboard.type') }}</th><th scope="col">{{ tr('dashboard.time') }}</th><th scope="col">{{ tr('dashboard.amount') }}</th></tr></thead><tbody><tr v-for="entry in dashboardSample.transactions" :key="entry.reference"><th scope="row">{{ entry.reference }}</th><td><span class="dashboard-type-pill" :class="`type-${entry.type}`">{{ tr(`dashboard.mode.${entry.type}`) }}</span></td><td>{{ time(entry.at) }}</td><td :class="{ 'is-negative': entry.amount < 0 }">{{ entry.amount < 0 ? '−' : '' }}{{ money(Math.abs(entry.amount)) }}</td></tr></tbody></table></div>
            </section>
        </div>
    </div>
</template>
