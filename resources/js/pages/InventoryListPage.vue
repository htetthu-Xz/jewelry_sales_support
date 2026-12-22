<script setup>
import { computed, inject } from 'vue';
import InventoryCategoryIcon from '../components/InventoryCategoryIcon.vue';
import InventoryActionIcon from '../components/InventoryActionIcon.vue';

const role=inject('internalRole','admin');
const { tr, language } = inject('locale');
const props = defineProps({ payload: Object });
const hasFilters = computed(() => ['q', 'category', 'grade', 'status'].some(key => !!props.payload.filters[key]));
const items = computed(() => props.payload.items.data);
const resultCount = computed(() => props.payload.items.total === 1
    ? tr('inventory.countOne')
    : tr('inventory.countMany').replace('{count}', props.payload.items.total));
const detailUrl = code => `/inventory/${encodeURIComponent(code)}`;
const weight = value => `${value.kyattha} / ${value.pae} / ${value.yway}`;
const gradeLabel = grade => language.value === 'my' ? grade.label_my : grade.label_en;
const statuses = ['', 'available', 'unavailable', 'sold'];
const activeStatus = computed(() => props.payload.filters.status ?? '');
const statusUrl = status => {
    const params = new URLSearchParams(Object.entries(props.payload.filters).filter(([key, value]) => key !== 'status' && value != null && value !== '').map(([key, value]) => [key, String(value)]));
    if (status) params.set('status', status);
    const query = params.toString();
    return query ? `/inventory?${query}` : '/inventory';
};
</script>

<template>
    <div class="workarea inventory-page inventory-list">
        <div class="inventory-heading-row">
            <div class="inventory-heading">
                <div class="crumb">{{ tr('navigation.workspace') }}</div>
                <h1>{{ tr('inventory.title') }}</h1>
                <p>{{ tr('inventory.listIntro') }}</p>
            </div>
        </div>

        <div class="inventory-list-controls">
            <strong class="inventory-count">{{ resultCount }}</strong>
            <div class="inventory-status-filters" :aria-label="tr('inventory.status')">
                <a v-for="status in statuses" :key="status" :href="statusUrl(status)" class="inventory-status-chip"
                    :aria-current="activeStatus === status ? 'true' : undefined">
                    <span aria-hidden="true">{{ activeStatus === status ? '●' : '○' }}</span>{{ tr(status ? 'inventory.' + status : 'inventory.all') }}
                </a>
            </div>
            <a v-if="role!=='staff'" class="inventory-action inventory-icon-action" href="/inventory/register"><InventoryActionIcon name="add" />{{ tr('inventory.register') }}</a>
        </div>

        <form class="inventory-filters" action="/inventory" method="get" role="search" :aria-label="tr('inventory.filterTitle')">
            <div class="inventory-filter-heading">{{ tr('inventory.filterTitle') }}</div>
            <label>{{ tr('inventory.search') }}<span class="inventory-search-field"><InventoryActionIcon name="search" /><input name="q" :value="payload.filters.q || ''" maxlength="160"></span></label>
            <label>{{ tr('inventory.category') }}<select name="category"><option value="">{{ tr('inventory.all') }}</option><option v-for="category in payload.categories" :key="category" :value="category" :selected="payload.filters.category === category">{{ tr(`category.${category}`) }}</option></select></label>
            <label>{{ tr('inventory.purity') }}<select name="grade"><option value="">{{ tr('inventory.all') }}</option><option v-for="grade in payload.grades" :key="grade.id" :value="grade.id" :selected="String(payload.filters.grade || '') === String(grade.id)">{{ gradeLabel(grade) }}</option></select></label>
            <input v-if="payload.filters.status" type="hidden" name="status" :value="payload.filters.status">
            <div class="inventory-filter-actions"><button class="inventory-filter-button" type="submit">{{ tr('inventory.filter') }}</button><a v-if="hasFilters" href="/inventory">{{ tr('inventory.clearFilters') }}</a></div>
        </form>

        <section v-if="!items.length" class="inventory-empty" aria-live="polite">
            <div class="inventory-empty-mark" aria-hidden="true">◇</div>
            <h2>{{ tr(hasFilters ? 'inventory.noResultsTitle' : 'inventory.emptyTitle') }}</h2>
            <p>{{ tr(hasFilters ? 'inventory.noResultsText' : 'inventory.emptyText') }}</p>
            <a v-if="hasFilters" class="inventory-secondary-action" href="/inventory">{{ tr('inventory.clearFilters') }}</a>
            <a v-else-if="role!=='staff'" class="inventory-action" href="/inventory/register">{{ tr('inventory.registerFirst') }}</a>
        </section>
        <section v-else class="inventory-results" :aria-label="tr('inventory.records')">
            <div class="inventory-desktop-table"><table><thead><tr><th scope="col">{{ tr('inventory.piece') }}</th><th scope="col">{{ tr('inventory.purity') }}</th><th scope="col">{{ tr('inventory.weight') }}</th><th scope="col">{{ tr('inventory.status') }}</th></tr></thead><tbody><tr v-for="item in items" :key="item.code"><td><div class="inventory-piece-cell"><InventoryCategoryIcon :category="item.category" /><a class="inventory-record-link" :href="detailUrl(item.code)"><strong>{{ item.name }}</strong><span>{{ item.code }}</span></a></div></td><td>{{ gradeLabel(item.grade) }}</td><td><span class="inventory-weight-value">{{ weight(item.weight) }}</span><small>{{ tr('inventory.weightUnits') }}</small></td><td><span class="inventory-status" :class="{ 'is-unavailable': item.status !== 'available' }">{{ tr(`inventory.${item.status}`) }}</span></td></tr></tbody></table></div>
            <ul class="inventory-mobile-list"><li v-for="item in items" :key="item.code" class="inventory-card"><div class="inventory-card-top"><a class="inventory-record-link" :href="detailUrl(item.code)"><strong>{{ item.name }}</strong><span>{{ item.code }}</span></a><span class="inventory-status" :class="{ 'is-unavailable': item.status !== 'available' }">{{ tr(`inventory.${item.status}`) }}</span></div><dl><div><dt>{{ tr('inventory.purity') }}</dt><dd>{{ gradeLabel(item.grade) }}</dd></div><div><dt>{{ tr('inventory.weight') }}</dt><dd>{{ weight(item.weight) }}<small>{{ tr('inventory.weightUnits') }}</small></dd></div><div><dt>{{ tr('inventory.category') }}</dt><dd>{{ tr(`category.${item.category}`) }}</dd></div></dl></li></ul>
        </section>
        <nav v-if="payload.items.last_page > 1" class="inventory-pagination" :aria-label="tr('inventory.pages')"><a v-if="payload.items.prev_page_url" :href="payload.items.prev_page_url">{{ tr('inventory.previous') }}</a><span>{{ payload.items.current_page }} / {{ payload.items.last_page }}</span><a v-if="payload.items.next_page_url" :href="payload.items.next_page_url">{{ tr('inventory.next') }}</a></nav>
    </div>
</template>
