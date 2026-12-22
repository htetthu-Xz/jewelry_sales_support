<script setup>
import { computed, ref } from 'vue';
import { jewelleryTypeName } from './jewellery-labels.js';

const props = defineProps({
    piece: { type: Object, required: true },
    lang: { type: String, required: true },
    materials: { type: Function, required: true },
    signedIn: Boolean,
    csrfToken: { type: String, default: '' },
    selectedForOrder: Boolean,
});
const labels = {
    en: { back:'Back to Collections', status:'Available', type:'Jewellery type', gem:'Gemstone', request:'Order this piece', offline:'Online requests are not open yet.', alternate:'Photo', none:'No gemstone' },
    my: { back:'အထည်စာရင်းသို့ ပြန်ရန်', status:'ရရှိနိုင်သည်', type:'အထည်အမျိုးအစား', gem:'ကျောက်အမျိုးအစား', request:'ဒီအထည်မှာယူရန်', offline:'အွန်လိုင်းမှ တောင်းဆိုမှု မဖွင့်ရသေးပါ။', alternate:'ပုံ', none:'ကျောက်မပါ' },
};
const t = computed(() => labels[props.lang]);
const typeName = computed(() => jewelleryTypeName(props.piece.category, props.lang));
const stoneNames = computed(() => props.piece.stones.length ? props.materials(props.piece.stones) : t.value.none);
const selected = ref(0);
const orderCopy = computed(() => props.lang === 'my'
    ? { add: 'မှာယူမည့်စာရင်းထဲ ထည့်ရန်', added: 'စာရင်းထဲ ထည့်ပြီးပါပြီ', login: 'ထည့်ရန် အကောင့်ဝင်ပါ', note: 'စာရင်းထဲ ထည့်ရုံဖြင့် အထည်မချန်သေးပါ၊ ငွေလည်း မချေရသေးပါ။' }
    : { add: 'Add to order', added: 'Added to order', login: 'Sign in to add to order', note: 'Adding a piece doesn’t reserve it or charge you.' });
function goBack() { window.location.assign(backUrl.value); }
function signIn() { window.location.assign('/login?lang=' + props.lang); }
const filters = computed(() => {
    const current = new URLSearchParams(window.location.search);
    return Object.fromEntries(['type', 'gem', 'page'].map(key => [key, current.get(key)])
        .filter(([, value]) => value && /^[a-z0-9_-]{1,40}$/.test(value)));
});
const backUrl = computed(() => {
    const allowed = new URLSearchParams(filters.value);
    return '/collections' + (allowed.size ? '?' + allowed.toString() : '');
});
</script>

<template>
    <section class="piece-detail" aria-labelledby="piece-detail-title">
        <div class="storefront-bottom-wrap">
            <button class="piece-detail-back" type="button" @click="goBack"><span aria-hidden="true">←</span>{{ t.back }}</button>
            <div class="piece-detail-layout">
                <div class="piece-gallery">
                    <img class="piece-gallery-main" :src="piece.photos[selected]" :alt="piece.name + ' · ' + t.alternate + ' ' + (selected + 1)" width="720" height="620" fetchpriority="high">
                    <div v-if="piece.photos.length > 1" class="piece-gallery-thumbs">
                        <button v-for="(url,index) in piece.photos" :key="url" type="button" :class="{ 'is-selected': index === selected }"
                            :aria-label="t.alternate + ' ' + (index + 1)" :aria-pressed="index === selected" @click="selected = index">
                            <img :src="url" alt="" width="180" height="130">
                        </button>
                    </div>
                </div>
                <div class="piece-information">
                    <p class="piece-detail-kicker">{{ typeName }}<template v-if="piece.stones.length"> · {{ stoneNames }}</template></p>
                    <h1 id="piece-detail-title">{{ piece.name }}</h1>
                    <p class="piece-availability">{{ t.status }}</p>
                    <dl class="piece-facts">
                        <div><dt>{{ t.type }}</dt><dd>{{ typeName }}</dd></div>
                        <div><dt>{{ t.gem }}</dt><dd>{{ stoneNames }}</dd></div>
                    </dl>
                    <form v-if="signedIn && !selectedForOrder" method="post" :action="'/order/pieces/' + piece.code">
                        <input type="hidden" name="_token" :value="csrfToken">
                        <input type="hidden" name="lang" :value="lang">
                        <input v-for="(value, key) in filters" :key="key" type="hidden" :name="key" :value="value">
                        <button class="piece-request" type="submit" aria-describedby="piece-request-note">{{ orderCopy.add }} <span aria-hidden="true">+</span></button>
                    </form>
                    <button v-else-if="selectedForOrder" class="piece-request" type="button" disabled>{{ orderCopy.added }}</button>
                    <button v-else class="piece-request" type="button" @click="signIn">{{ orderCopy.login }}</button>
                    <p id="piece-request-note" class="piece-request-note">{{ orderCopy.note }}</p>
                </div>
            </div>
        </div>
    </section>
</template>
<style src="./product-detail.css"></style>
