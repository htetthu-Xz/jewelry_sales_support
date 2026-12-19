<script setup>
import { computed, inject, onUnmounted, ref } from 'vue';
const props = defineProps({ payload: Object, token: String });
const { tr, language } = inject('locale');
const tx = key => tr('salesHistory.' + key);
const results = ref(props.payload);
const query = ref('');
const period = ref('today');
const date = ref('');
const busy = ref(false);
const error = ref(false);
let timer;
let pending;

const locale = computed(() => language.value === 'my' ? 'my-MM' : 'en-GB');
const num = value => new Intl.NumberFormat(locale.value).format(typeof value === 'string' ? BigInt(value) : value);
const clock = value => new Intl.DateTimeFormat(locale.value, { timeZone: 'Asia/Yangon', hour: 'numeric', minute: '2-digit' }).format(new Date(value));
const day = (value, withTime = false) => new Intl.DateTimeFormat(locale.value, {
    timeZone: 'Asia/Yangon', dateStyle: 'medium', ...(withTime ? { timeStyle: 'short' } : {}),
}).format(new Date(value.length === 10 ? value + 'T00:00:00Z' : value));

function schedule() {
    clearTimeout(timer);
    pending?.abort();
    if (period.value === 'date' && !date.value) {
        busy.value = false;
        return;
    }
    busy.value = true;
    timer = setTimeout(() => load(1), 260);
}

async function load(page = 1) {
    clearTimeout(timer);
    pending?.abort();
    if (period.value === 'date' && !date.value) {
        busy.value = false;
        return;
    }
    const controller = new AbortController();
    pending = controller;
    busy.value = true;
    error.value = false;
    try {
        const response = await fetch('/sales/history/search', {
            method: 'POST', signal: controller.signal,
            headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': props.token },
            body: JSON.stringify({ query: query.value.trim(), period: period.value, date: date.value, page }),
        });
        if (!response.ok) throw new Error();
        const data = await response.json();
        if (controller === pending && !controller.signal.aborted) results.value = data;
    } catch (err) {
        if (controller === pending && err.name !== 'AbortError') error.value = true;
    } finally {
        if (controller === pending && !controller.signal.aborted) busy.value = false;
    }
}

function reset() {
    query.value = '';
    period.value = 'today';
    date.value = '';
    void load(1);
}

onUnmounted(() => { clearTimeout(timer); pending?.abort(); });
</script>

<template>
    <div class="workarea dashboard-overview-page sales-history-page">
        <div class="crumb">{{ tr('navigation.workspace') }}</div>
        <div class="dashboard-page-heading">
            <div><h1>{{ tx('title') }}</h1><p>{{ tx('intro') }}</p></div>
        </div>
        <form class="shop-rate-card history-filters" role="search" @submit.prevent="load(1)">
            <div class="history-search">
                <label for="history-search">{{ tx('search') }}</label>
                <div>
                    <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6" stroke="currentColor" stroke-width="1.7"/><path d="m15 15 5 5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    <input id="history-search" v-model="query" type="search" maxlength="120" autocomplete="off" :placeholder="tx('placeholder')" @input="schedule">
                </div>
            </div>
            <div>
                <label for="history-period">{{ tx('saleDate') }}</label>
                <select id="history-period" v-model="period" @change="load(1)">
                    <option v-for="value in ['today', 'yesterday', 'date', 'all']" :key="value" :value="value">{{ tx(value) }}</option>
                </select>
            </div>
            <div v-if="period === 'date'">
                <label for="history-date">{{ tx('chooseDate') }}</label>
                <input id="history-date" v-model="date" type="date" min="2000-01-01" max="2099-12-31" @change="load(1)">
            </div>
            <button class="shop-rate-secondary" type="button" @click="reset">{{ tx('reset') }}</button>
        </form>
        <p v-if="error" class="shop-rate-error" role="alert">{{ tx('failed') }}</p>
        <section class="shop-rate-card" aria-labelledby="history-results" :aria-busy="busy">
            <header class="shop-rate-card-head">
                <h2 id="history-results">{{ tx('completed') }}</h2>
                <span class="dashboard-small-badge">{{ results.date ? day(results.date) : tx('all') }}</span>
            </header>
            <div class="shop-rate-table-wrap" role="region" :aria-label="tx('completed')" tabindex="0">
                <table class="shop-rate-table history-table">
                    <thead><tr>
                        <th v-for="key in ['receiptNo', 'time', 'items', 'customer', 'total', 'action']" :key="key" scope="col">{{ tx(key) }}</th>
                    </tr></thead>
                    <tbody>
                        <tr v-for="sale in results.rows" :key="sale.code">
                            <th scope="row"><code :title="sale.code">{{ sale.code }}</code></th>
                            <td><time :datetime="sale.soldAt">{{ results.date ? clock(sale.soldAt) : day(sale.soldAt, true) }}</time></td>
                            <td><strong>{{ sale.item ?? '—' }}</strong><small>{{ num(sale.pieceCount) }} {{ tx(sale.pieceCount === 1 ? 'piece' : 'pieces') }}</small></td>
                            <td><span>{{ sale.customer || (sale.phone ? '—' : tx('notProvided')) }}</span><small v-if="sale.phone">{{ sale.phone }}</small></td>
                            <td><strong>{{ num(sale.total) }}</strong></td>
                            <td><a class="shop-rate-secondary" :href="sale.receipt">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6m-6 4h6"/></svg>
                                {{ tx('viewReceipt') }}</a></td>
                        </tr>
                        <tr v-if="!results.rows.length"><td colspan="6">{{ tx('noResults') }}</td></tr>
                    </tbody>
                </table>
            </div>
            <footer class="history-pages">
                <span role="status">{{ results.total ? num(results.first) + '–' + num(results.last) + ' / ' + num(results.total) : tx('noSales') }}</span>
                <nav v-if="results.lastPage > 1" :aria-label="tx('pages')">
                    <button class="shop-rate-secondary" type="button" :disabled="busy || results.page <= 1" @click="load(results.page - 1)">{{ tx('previous') }}</button>
                    <span>{{ num(results.page) }} / {{ num(results.lastPage) }}</span>
                    <button class="shop-rate-secondary" type="button" :disabled="busy || results.page >= results.lastPage" @click="load(results.page + 1)">{{ tx('next') }}</button>
                </nav>
            </footer>
        </section>
    </div>
</template>
