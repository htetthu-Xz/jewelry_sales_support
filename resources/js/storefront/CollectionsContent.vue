<script setup>
import { computed, onBeforeUnmount, onMounted, ref, watch } from 'vue';
import { jewelleryTypeName } from './jewellery-labels.js';
import CatalogFilter from './CatalogFilter.vue';

const props = defineProps({
    banner: { type: String, default: '' },
    items: { type: Array, required: true },
    lang: { type: String, required: true },
    materials: { type: Function, required: true },
});
const labels = {
    en: { title:'Collections', pick:'Shop Pick', type:'Jewellery type', gem:'Gemstone', all:'All', pieces:'pieces', piece:'piece', photo:'View piece', noStock:'No jewellery is listed yet.', noMatch:'No pieces match these filters.', reset:'Clear filters', previous:'Previous', next:'Next', page:'Page', noStone:'Plain gold' },
    my: { title:'အထည်များ', pick:'ဆိုင်မှ ရွေးချယ်ထားသောအထည်', type:'အထည်အမျိုးအစား', gem:'ကျောက်အမျိုးအစား', all:'အားလုံး', pieces:'ထည်', piece:'ထည်', photo:'အထည်အသေးစိတ်ကြည့်ရန်', noStock:'လောလောဆယ် အထည်မတင်ရသေးပါ။', noMatch:'ရွေးထားတဲ့ အမျိုးအစားနဲ့ ကိုက်ညီတဲ့အထည် မရှိသေးပါ။', reset:'ရွေးချယ်ထားတာ ရှင်းရန်', previous:'ရှေ့သို့', next:'နောက်သို့', page:'စာမျက်နှာ', noStone:'ရွှေသီးသန့်' },
};
const t = computed(() => labels[props.lang]);
const category = ref(''), gemstone = ref(''), page = ref(1);
const openFilter = ref(null);
const results = ref(null);
const dustInView = ref(false);
let dustObserver;
const grains = [
    [38,40],[42,57],[45,19],[49,72],[52,41],[56,60],[60,33],[64,73],
    [69,15],[73,54],[76,38],[81,65],[85,22],[90,55],[1.8,65],[16,83],
    [10,88],[28,77],[35.9,183],[36.5,258],[36.3,371],[37.4,461],
    [64.3,181],[64.7,274],[65.1,327],[64.6,488],[6,498],[23,523],
    [43,520],[57,512],[76,500],[90,521],[97,182],[98,299],
    [1.6,'55%'],[98,'69%'],[35.9,'76%'],[64.6,'81%'],[2.4,'89%'],[96.8,'95%'],
];
const dust = grains.map(([x, y], i) => ({
    '--dust-x': x + '%',
    '--dust-y': typeof y === 'number' ? y + 'px' : y,
    '--dust-size': (1.55 + (i % 4) * .51) + 'px',
    '--dust-opacity': .29 + (i % 5) * .1,
    '--dust-duration': (7 + i % 7) + 's',
    '--dust-delay': (i * -.61) + 's',
}));
onMounted(() => {
    if (!results.value || typeof IntersectionObserver !== 'function') return;
    dustObserver = new IntersectionObserver(([entry]) => { dustInView.value = entry.isIntersecting; });
    dustObserver.observe(results.value);
});
onBeforeUnmount(() => dustObserver?.disconnect());

const pageSize = 9;
const shopPick = computed(() => props.items[0]);
const typeOptions = computed(() => [...new Set(props.items.map(item => item.category))]);
const gemOptions = computed(() => [...new Set(props.items.flatMap(item => item.stones.length ? item.stones : ['plain_gold']))]);
const matching = computed(() => props.items.filter(item => (!category.value || item.category === category.value)
    && (!gemstone.value || (gemstone.value === 'plain_gold' ? !item.stones.length : item.stones.includes(gemstone.value)))));
const pageCount = computed(() => Math.max(1, Math.ceil(matching.value.length / pageSize)));
const visible = computed(() => matching.value.slice((page.value - 1) * pageSize, page.value * pageSize));
const typeChoices = computed(() => [
    { value:'', label:props.lang === 'my' ? 'အထည်အားလုံး' : 'All jewellery' },
    ...typeOptions.value.map(value => ({value, label:typeName(value)})),
]);
const gemChoices = computed(() => [
    { value:'', label:props.lang === 'my' ? 'ကျောက်အမျိုးအစားအားလုံး' : 'All gemstones' },
    ...gemOptions.value.map(value => ({value, label:gemName(value)})),
]);
function metaOpen(key, open) {
    if (open) openFilter.value = key;
    else if (openFilter.value === key) openFilter.value = null;
}
const initial = new URLSearchParams(window.location.search);
if (typeOptions.value.includes(initial.get('type'))) category.value = initial.get('type');
if (gemOptions.value.includes(initial.get('gem'))) gemstone.value = initial.get('gem');
const requestedPage = Number(initial.get('page'));
if (Number.isInteger(requestedPage) && requestedPage >= 1 && requestedPage <= pageCount.value) page.value = requestedPage;
watch([category, gemstone], () => { page.value = 1; });
function detailHref(item) {
    const query = new URLSearchParams();
    if (category.value) query.set('type', category.value);
    if (gemstone.value) query.set('gem', gemstone.value);
    if (page.value > 1) query.set('page', String(page.value));
    return item.detailUrl + (query.size ? '?' + query.toString() : '');
}
function typeName(type) { return jewelleryTypeName(type, props.lang); }
function gemName(gem) { return gem === 'plain_gold' ? t.value.noStone : props.materials([gem]); }
function changePage(to) { page.value = to; document.getElementById('collection-results')?.scrollIntoView({ block:'start' }); }
function clear() { category.value = ''; gemstone.value = ''; }
</script>

<template>
    <section class="catalog-heading" :class="{ 'has-pick': shopPick }" aria-labelledby="collections-title">
        <div v-if="shopPick" class="catalog-pick-photo" :class="{ 'is-editorial': banner }" aria-hidden="true"><img :src="banner || shopPick.photo" alt="" fetchpriority="high"></div>
        <div class="storefront-bottom-wrap catalog-heading-inner">
            <p v-if="shopPick" class="storefront-eyebrow">{{ t.pick }}</p>
            <h1 id="collections-title">{{ t.title }}</h1>
            <div v-if="shopPick" class="catalog-pick-info">
                <p>{{ shopPick.name }}</p>
                <a class="catalog-pick-link" :href="detailHref(shopPick)">{{ t.photo }} <span aria-hidden="true">→</span></a>
            </div>
        </div>
    </section>
    <section id="collection-results" ref="results" class="catalog-results" :class="{ 'catalog-dust-in-view': dustInView }" :aria-label="t.title">
        <div class="catalog-dust" aria-hidden="true">
            <i v-for="(grain, index) in dust" :key="index" :style="grain"></i>
        </div>
        <div class="storefront-bottom-wrap">
            <div class="catalog-filters">
                <CatalogFilter id="catalog-type-filter" v-model="category" :label="t.type" :options="typeChoices"
                    :open="openFilter === 'type'" @update:open="metaOpen('type', $event)" />
                <CatalogFilter id="catalog-gem-filter" v-model="gemstone" :label="t.gem" :options="gemChoices"
                    :open="openFilter === 'gem'" @update:open="metaOpen('gem', $event)" />
                <p class="catalog-count" aria-live="polite">{{ matching.length }} {{ matching.length === 1 ? t.piece : t.pieces }}</p>
            </div>
            <ul v-if="visible.length" class="catalog-grid">
                <li v-for="item in visible" :key="item.photo">
                    <a class="catalog-card" :href="detailHref(item)" :aria-label="t.photo + ': ' + item.name">
                        <div class="catalog-card-images">
                            <img class="catalog-card-cover" :src="item.photo" alt="" width="560" height="540" loading="lazy">
                            <img v-if="item.detailPhoto" class="catalog-card-detail" :src="item.detailPhoto" alt="" width="144" height="144" loading="lazy">
                        </div>
                        <div class="catalog-card-caption">
                            <div>
                                <p>{{ typeName(item.category) }} · {{ materials(item.stones) }}</p>
                                <h2>{{ item.name }}</h2>
                            </div>
                            <span aria-hidden="true">↗</span>
                        </div>
                    </a>
                </li>
            </ul>
            <div v-else class="catalog-empty">
                <p>{{ items.length ? t.noMatch : t.noStock }}</p>
                <button v-if="items.length" type="button" @click="clear">{{ t.reset }}</button>
            </div>
            <nav v-if="pageCount > 1" class="catalog-pagination" :aria-label="t.page">
                <button type="button" :disabled="page === 1" @click="changePage(page - 1)">{{ t.previous }}</button>
                <span>{{ t.page }} {{ page }} / {{ pageCount }}</span>
                <button type="button" :disabled="page === pageCount" @click="changePage(page + 1)">{{ t.next }}</button>
            </nav>
        </div>
    </section>
</template>

<style src="./collections.css"></style>
