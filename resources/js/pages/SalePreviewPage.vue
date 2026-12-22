<script setup>
import { computed, inject, ref } from 'vue';
import { salePreviewFixture } from '../demo/salePreviewFixture';

const { tr, language } = inject('locale');
const query = ref('');
const category = ref('');
const purity = ref('');
const selectedCode = ref(salePreviewFixture[0].code);
const rows = computed(() => salePreviewFixture.filter(item =>
    (!query.value || `${item.code} ${item.nameEn} ${item.nameMy}`.toLowerCase().includes(query.value.toLowerCase()))
    && (!category.value || item.category === category.value)
    && (!purity.value || item.purity === purity.value)));
const selected = computed(() => salePreviewFixture.find(item => item.code === selectedCode.value));
const name = item => language.value === 'my' ? item.nameMy : item.nameEn;
const money = amount => new Intl.NumberFormat('en-US').format(amount);
const subtotal = computed(() => selected.value.goldValue + selected.value.wastage + selected.value.workmanship);
const due = computed(() => subtotal.value - selected.value.discount);
</script>

<template>
    <div class="workarea sale-preview-page">
        <div class="sale-preview-heading"><h1>{{ tr('sale.title') }}</h1><span>{{ tr('sale.previewLabel') }}</span></div>
        <p class="sale-preview-warning" role="note">{{ tr('sale.previewExplanation') }}</p>
        <div class="sale-preview-grid">
            <section class="sale-preview-panel" :aria-label="tr('sale.addPieces')">
                <h2>{{ tr('sale.addPieces') }}</h2>
                <button type="button" class="sale-scan" disabled><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="M8 3H5a2 2 0 0 0-2 2v3m13-5h3a2 2 0 0 1 2 2v3M3 16v3a2 2 0 0 0 2 2h3m13-5v3a2 2 0 0 1-2 2h-3M7 12h10" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>{{ tr('sale.scanQr') }}</button>
                <p class="sale-preview-hint">{{ tr('sale.scanUnavailable') }}</p>
                <label class="sale-search">{{ tr('sale.search') }}<span class="sale-search-field"><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><circle cx="10.5" cy="10.5" r="6.5" stroke="currentColor" stroke-width="1.7"/><path d="m15.5 15.5 5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg><input v-model="query" type="search" :placeholder="tr('sale.search')"></span></label>
                <div class="sale-filters"><label>{{ tr('inventory.category') }}<select v-model="category"><option value="">{{ tr('inventory.all') }}</option><option value="pendant">{{ tr('category.pendant') }}</option><option value="ring">{{ tr('category.ring') }}</option></select></label><label>{{ tr('inventory.purity') }}<select v-model="purity"><option value="">{{ tr('inventory.all') }}</option><option value="16P">{{ tr('sale.demoPurity16') }}</option><option value="15P">{{ tr('sale.demoPurity15') }}</option></select></label></div>
                <div class="sale-piece-list"><div class="sale-piece-head"><span>{{ tr('sale.itemName') }}</span><span>{{ tr('inventory.code') }}</span><span>{{ tr('inventory.category') }}</span><span>{{ tr('inventory.status') }}</span></div><div v-for="item in rows" :key="item.code" class="sale-piece-row"><strong>{{ name(item) }}</strong><code>{{ item.code }}</code><span>{{ tr(`category.${item.category}`) }}</span><button type="button" :disabled="selectedCode === item.code" @click="selectedCode = item.code">{{ selectedCode === item.code ? tr('sale.inPreview') : tr('sale.addPreview') }}</button></div><p v-if="!rows.length" class="sale-preview-hint">{{ tr('sale.noMatches') }}</p></div>
            </section>
            <section class="sale-preview-panel" :aria-label="tr('sale.currentSale')">
                <h2>{{ tr('sale.currentSale') }}</h2>
                <div class="sale-summary-card"><div class="sale-summary-head"><div><strong>{{ name(selected) }}</strong><code>{{ selected.code }}</code></div><button type="button" disabled><svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="m4 16 11-11 4 4L8 20l-5 1 1-5Zm9-9 4 4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ tr('sale.editCharges') }}</button></div><dl><div><dt>{{ tr('sale.shopRate') }}</dt><dd>{{ money(selected.shopRate) }} {{ tr('sale.perKyattha') }}</dd></div><div><dt>{{ tr('sale.goldValue') }} · {{ selected.weight }}</dt><dd>{{ money(selected.goldValue) }}</dd></div><div><dt>{{ tr('sale.wastage') }}</dt><dd>{{ money(selected.wastage) }}</dd></div><div><dt>{{ tr('sale.workmanship') }}</dt><dd>{{ money(selected.workmanship) }}</dd></div></dl></div>
                <dl class="sale-totals"><div><dt>{{ tr('sale.subtotal') }}</dt><dd>{{ money(subtotal) }}</dd></div><div><dt>{{ tr('sale.discount') }}</dt><dd>{{ money(selected.discount) }}</dd></div><div class="sale-due"><dt>{{ tr('sale.amountDue') }}</dt><dd>{{ money(due) }} MMK</dd></div></dl>
                <button type="button" class="sale-review" disabled>{{ tr('sale.reviewPreview') }}</button>
                <p class="sale-preview-hint">{{ tr('sale.noCheckout') }}</p>
            </section>
        </div>
    </div>
</template>
