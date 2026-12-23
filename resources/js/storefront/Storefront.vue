<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue';
import CollectionsContent from './CollectionsContent.vue';
import HomeJewellery from './HomeJewellery.vue';
import ProductDetailContent from './ProductDetailContent.vue';
import NawaratContent from './NawaratContent.vue';
import { arrangement, coastScroll, unit } from './motion.js';

const props = defineProps({
    shopName: { type: String, default: 'Shwe Nadi Gold & Jewellery' },
    shopContact: { type: Object, default: () => ({}) },
    isCollections: Boolean,
    nawarat: { type:Object, default:null },
    customerSignedIn: Boolean,
    inboxHtml: { type: Object, default: () => ({}) },
    orderCodes: { type: Array, default: () => [] },
    csrfToken: { type: String, default: '' },
    productDetail: { type: Object, default: null },
    collectionBanner: { type: String, default: '' },
    collectionItems: { type: Array, default: () => [] },
    featuredJewellery: { type: Array, default: () => [] },
});
const track = ref(null), stage = ref(null), progress = ref(0), lang = ref('en');
const wide = ref(false), quiet = ref(false), ready = ref(false), spin = ref(0);
const state = computed(() => arrangement(progress.value));
const animated = computed(() => !props.isCollections && wide.value && !quiet.value && ready.value);
let small, preference, frame, start, touchOwner, lastFrame, scrollGeometry, navObserver;
let scrollVelocity = 0;
const headerOverContent = ref(false);
const copy = {
    en: { home:'Home', eyebrow:'Gold · Jadeite · Diamonds', line:'Jewellery', line2:'worth keeping.', note:'Discover the details in gold, jadeite, diamond and ruby.', explore:'Explore the showcase', scroll:'Scroll to explore', turn:'Adjust ring angle', back:'Back to top', locale:'မြန်မာ', pieces:['Floral jadeite','Diamond cluster','Ruby and gold'], material:['Set in gold','Diamond ring','Set in gold'] },
    my: { home:'ပင်မစာမျက်နှာ', eyebrow:'ရွှေ · ကျောက်စိမ်း · စိန်', line:'တန်ဖိုးထားရတဲ့', line2:'လက်ဝတ်ရတနာများ', note:'ရွှေ၊ ကျောက်စိမ်း၊ စိန်နဲ့ ပတ္တမြားအထည်တွေရဲ့ အသေးစိတ်ကို ကြည့်ရှုပါ။', explore:'ပြခန်း ကြည့်ရန်', scroll:'အောက်သို့ ဆွဲကြည့်ရန်', turn:'လက်စွပ်ထောင့် ချိန်ရန်', back:'အပေါ်သို့ ပြန်သွားရန်', locale:'English', pieces:['ကျောက်စိမ်း ပန်းပွင့်လက်စွပ်','စိန်စီ လက်စွပ်','ပတ္တမြား ရွှေလက်စွပ်'], material:['ရွှေကွပ်','စိန်လက်စွပ်','ရွှေကွပ်'] },
};
const t = computed(() => copy[lang.value]);
const bottomCopy = {
    en: { collection:'The collection', available:'Available jewellery', empty:'No pieces are listed here yet.', exploreMenu:'Explore', showcase:'Jewellery showcase', collections:'Collections', contact:'Contact', visit:'Visit the shop', directions:'Get directions', footerNote:'Gold and gemstone jewellery, selected by our shop.', visitNote:'Find us in store', contactEmpty:'Contact details are not listed yet.', gold:'Gold' },
    my: { collection:'အထည်စုစည်းမှု', available:'ဆိုင်မှာ ရနိုင်တဲ့အထည်များ', empty:'လောလောဆယ် ဒီနေရာမှာ အထည်မတင်ရသေးပါ။', exploreMenu:'ကြည့်ရှုရန်', showcase:'အထူးပြခန်း', collections:'အထည်များ', contact:'ဆက်သွယ်ရန်', visit:'ဆိုင်သို့ လာရောက်ရန်', directions:'လမ်းညွှန်ကြည့်ရန်', footerNote:'ဆိုင်မှ ရွေးချယ်ထားသော ရွှေနှင့် ကျောက်မျက်ရတနာအထည်များ။', visitNote:'ဆိုင်မှာ လာရောက်ကြည့်ရှုနိုင်ပါတယ်။', contactEmpty:'ဆက်သွယ်ရန် အချက်အလက် မတင်ရသေးပါ။', gold:'ရွှေ' },
};
const stoneNames = {
    jade:['Jadeite','ကျောက်စိမ်း'], diamond:['Diamond','စိန်'], ruby:['Ruby','ပတ္တမြား'],
    sapphire:['Sapphire','နီလာ'], emerald:['Emerald','မြ'], cats_eye:["Cat’s eye",'ကြောင်မျက်ရွဲ'],
    garnet:['Garnet','ဂေါ်မိတ်'], zircon:['Zircon','ဇာကွန်'], topaz:['Topaz','ဥဿဖရား'],
    coral:['Coral','သန္တာ'], pearl:['Pearl','ပုလဲ'],
    spinel:['Spinel','စပင်နယ်'], tourmaline:['Tourmaline','တာမလင်း'], peridot:['Peridot','ပယ်ရီဒေါ့'], other:['Other gemstone','အခြားကျောက်မျက်'],
};
const bottom = computed(() => bottomCopy[lang.value]);
const dial = computed(() => {
    const value = (props.shopContact.phone || '').replace(/[\s().-]/g, '');
    return /^\+?[0-9]{5,}$/.test(value) ? 'tel:' + value : undefined;
});
const directions = computed(() => props.shopContact.address
    ? 'https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(props.shopContact.address)
    : null);
function materials(stones) {
    return stones.length ? stones.map((stone) => stoneNames[stone]?.[lang.value === 'my' ? 1 : 0]
        ?? stone.replaceAll('_', ' ')).join(' · ') : bottom.value.gold;
}

const heroVideo = '/storefront/hero-canvas.mp4';
const heroPoster = '/storefront/hero-plate.webp';
const jadeHeroAngle = '/storefront/jade-hero-angle.webp';
const sources = [jadeHeroAngle,'/storefront/cluster-signature.webp','/storefront/ruby-signature.webp'];
const shades = [[174, 211, 137], [230, 236, 235], [232, 107, 113]];
const tint = computed(() => {
    const { silver, gold } = state.value;
    return shades[0].map((c, i) => {
        const middle = c + (shades[1][i] - c) * silver;
        return Math.round(middle + (shades[2][i] - middle) * gold);
    }).join(',');
});
const dust = Array.from({ length: 55 }, (_, i) => ({
    left: `${24 + ((i * 137.5) % 53)}%`, top: `${18 + ((i * 37.7) % 59)}%`,
    '--size': `${1 + (i % 5) * .36}px`, '--delay': `-${i * .31}s`, '--speed': `${6 + i % 9}s`,
}));
function measure() {
    // Leave a short native-scroll hold at the end so the third ring settles before release.
    if (!track.value || !stage.value) return null;
    return {
        top: track.value.getBoundingClientRect().top + window.scrollY,
        distance: Math.max(0, track.value.offsetHeight - stage.value.offsetHeight) * .91,
    };
}
function paint(now) {
    frame = 0;
    // The lower page can enter the viewport before the showcase leaves it.
    headerOverContent.value = Boolean(track.value && track.value.getBoundingClientRect().bottom < window.innerHeight - 1);
    if (!animated.value) { lastFrame = undefined; scrollVelocity = 0; return; }
    scrollGeometry ??= measure();
    if (!scrollGeometry?.distance) { lastFrame = undefined; return; }
    const target = unit((window.scrollY - scrollGeometry.top) / scrollGeometry.distance);
    const elapsed = lastFrame === undefined ? 1000 / 60 : now - lastFrame;
    lastFrame = now;
    const next = coastScroll(progress.value, scrollVelocity, target, elapsed);
    progress.value = next.position;
    scrollVelocity = next.velocity;
    if (progress.value !== target || scrollVelocity !== 0) {
        frame = requestAnimationFrame(paint);
    } else {
        lastFrame = undefined;
    }
}
function update() {
    if (!frame) frame = requestAnimationFrame(paint);
}
function resize() {
    scrollGeometry = undefined;
    update();
}
function media() { wide.value = small.matches; quiet.value = preference.matches; resize(); }
function language() {
    lang.value = lang.value === 'en' ? 'my' : 'en';
    document.documentElement.lang = lang.value;
    try { sessionStorage.setItem('storefront.language', lang.value); const url=new URL(location.href); url.searchParams.set('lang',lang.value); history.replaceState(history.state,'',url); } catch {}
}
function jump(p) {
    if (!animated.value) { document.getElementById('jewellery')?.scrollIntoView(); return; }
    const geometry = measure();
    if (!geometry) return;
    window.scrollTo({ top: geometry.top + geometry.distance * p, behavior: 'auto' });
    update();
}
function dragStart(e) {
    if (e.button !== 0) return;
    start = [e.clientX, spin.value];
    touchOwner = e.pointerId;
    e.currentTarget.setPointerCapture(e.pointerId);
}
function dragMove(e) { if (start && touchOwner === e.pointerId) spin.value = Math.max(-25, Math.min(25, start[1] + (e.clientX - start[0]) / 5)); }
function dragEnd() { start = null; touchOwner = null; }
function ringStyle(idx) {
    let [x,y,w,r,lit] = state.value.rings[idx];
    if (idx === 0) {
        const hero = 1 - state.value.enter;
        x += .8 * hero;
        y += 4.9 * hero;
        w += 4 * hero;
        r *= .52;
    }
    return { left:`${x}%`, top:`${y}%`, width:`${w}%`, '--roll':`${r + (idx === state.value.focus ? spin.value / 3 : 0)}deg`, '--angle':`${idx === state.value.focus ? spin.value : 0}deg`, '--lit':lit,
        visibility: idx === 1 && !state.value.silver || idx === 2 && !state.value.gold ? 'hidden' : 'visible' };
}
onMounted(() => {
    try { const queryLang = new URLSearchParams(location.search).get('lang'); if (queryLang === 'my' || queryLang === 'en') { lang.value = queryLang; sessionStorage.setItem('storefront.language',queryLang); } else { lang.value = sessionStorage.getItem('storefront.language') || document.documentElement.lang || 'en'; } } catch {}
    document.documentElement.lang = lang.value;
    const header = document.querySelector('.storefront-header');
    const storefront = header?.closest('.storefront');
    if (header && storefront && typeof ResizeObserver !== 'undefined') {
        navObserver = new ResizeObserver(() => {
            const height = Math.ceil(header.getBoundingClientRect().height);
            storefront.style.setProperty('--storefront-catalog-nav', height + 'px');
            storefront.style.setProperty('--nav-background-height', height + 'px');
        });
        navObserver.observe(header);
    }
    if (props.isCollections) return;
    small = matchMedia('(min-width: 760px)'); preference = matchMedia('(prefers-reduced-motion: reduce)');
    small.addEventListener('change', media); preference.addEventListener('change', media);
    ready.value = true; media();
    if (window.location.hash === '#jewellery') requestAnimationFrame(() => jump(.32));
    window.addEventListener('scroll', update, { passive:true });
    window.addEventListener('resize', resize, { passive:true });
});
onBeforeUnmount(() => {
    navObserver?.disconnect();
    small?.removeEventListener('change', media); preference?.removeEventListener('change', media);
    window.removeEventListener('scroll', update); window.removeEventListener('resize', resize);
    if (frame) cancelAnimationFrame(frame);
});
</script>

<template>
<main class="storefront" :class="{ 'storefront--catalog': props.isCollections }" :lang="lang">
    <div class="storefront-nav-dock" :class="{ 'is-over-content': props.isCollections || headerOverContent }">
        <header class="storefront-header">
            <a href="/" class="storefront-brand"><span aria-hidden="true">◇</span>{{ props.shopName }}</a>
            <nav aria-label="Main">
                <a href="/" class="storefront-home" :aria-current="!props.isCollections && !props.productDetail ? 'page' : undefined">{{ t.home }}</a>
                <a href="/collections" :aria-current="props.isCollections && !props.nawarat ? 'page' : undefined">{{ bottom.collections }}</a>
                <a :href="'/nine-gems?lang='+lang" :aria-current="props.nawarat ? 'page' : undefined">{{ lang==='my'?'နဝရတ်ကိုးပါး':'Nine Gems' }}</a>
                <a :href="(props.customerSignedIn ? '/account' : '/login') + '?lang=' + lang">{{ props.customerSignedIn ? (lang === 'my' ? 'အကောင့်' : 'My account') : (lang === 'my' ? 'အကောင့်ဝင်ရန်' : 'Sign in') }}</a>
                <a v-if="props.customerSignedIn && props.orderCodes.length" class="co-count-link" :href="'/order/review?lang=' + lang">{{ lang === 'my' ? 'အော်ဒါစစ်ဆေးရန်' : 'Review order' }} <b>{{ props.orderCodes.length }}</b></a>
                <div v-if="props.customerSignedIn" class="storefront-inbox" v-html="props.inboxHtml[lang]"></div>
                <button class="storefront-nav-language" type="button" @click="language">{{ t.locale }}</button>
            </nav>
        </header>
    </div>
    <NawaratContent v-if="props.nawarat" :selected="props.nawarat.gem" :lang="lang" />
    <ProductDetailContent v-else-if="props.productDetail" :piece="props.productDetail" :lang="lang" :materials="materials" :signed-in="props.customerSignedIn" :csrf-token="props.csrfToken" :selected-for-order="props.orderCodes.includes(props.productDetail.code)" />
    <CollectionsContent v-else-if="props.isCollections" :items="props.collectionItems" :banner="props.collectionBanner" :lang="lang" :materials="materials" />
    <template v-else>
    <section ref="track" :class="{ 'storefront-track': animated }">
        <div ref="stage" class="storefront-stage" :class="{ 'is-animated': animated }">
            <div class="storefront-hero" :style="{opacity: animated ? 1-state.enter : 1, backgroundImage: 'url(' + heroPoster + ')'}" aria-hidden="true">
                <video v-if="animated" :src="heroVideo" :poster="heroPoster" autoplay muted loop playsinline preload="none"></video>
                <img v-if="!animated" class="storefront-static-hero-ring" :src="jadeHeroAngle" alt="" draggable="false">
            </div>
            <div v-if="animated" class="storefront-spot" aria-hidden="true" :style="{opacity:state.enter,'--tint':tint}">
                <i v-for="(p,i) in dust" :key="i" :style="p"></i>
            </div>
            <div class="storefront-intro" :inert="animated && state.enter > .7" :style="{opacity: animated ? 1-state.enter : 1, transform: animated ? `translateY(${-45*state.enter}px)` : 'none'}">
                <p class="storefront-eyebrow">{{ t.eyebrow }}</p>
                <h1>{{ t.line }}<br><em>{{ t.line2 }}</em></h1>
                <p class="storefront-note">{{ t.note }}</p>
                <button class="storefront-cta" type="button" @click="jump(.32)">{{ t.explore }} <span aria-hidden="true">→</span></button>
            </div>
            <div v-if="animated" class="storefront-rings">
                <img v-for="(asset,idx) in sources" :key="asset" :src="asset" :class="{ 'storefront-jade-continuous': idx === 0 }" :style="[ringStyle(idx), { opacity: idx === 0 ? 1 : state.enter }]" alt="" draggable="false">
            </div>
            <div v-if="animated && state.enter > .83" class="storefront-product">
                <p class="storefront-eyebrow">0{{ state.focus + 1 }} / 03</p>
                <h2>{{ t.pieces[state.focus] }}</h2><p>{{ t.material[state.focus] }}</p>
            </div>
            <div v-if="animated && state.enter > .9" class="storefront-turn">
                <button type="button" class="storefront-grab" :aria-label="t.turn" @pointerdown="dragStart" @pointermove="dragMove" @pointerup="dragEnd" @pointercancel="dragEnd" @lostpointercapture="dragEnd" @keydown.left.prevent="spin=Math.max(-25,spin-5)" @keydown.right.prevent="spin=Math.min(25,spin+5)"></button>
            </div>
            <footer v-if="animated" class="storefront-stage-footer">
                <span>{{ progress < .95 ? t.scroll : '' }}</span>
            </footer>
        </div>
    </section>
    <section v-if="!animated" id="jewellery" class="storefront-fallback" :aria-label="t.explore">
        <article v-for="(asset,idx) in sources" :key="asset">
            <img :src="asset" alt=""><h2>{{ t.pieces[idx] }}</h2><p>{{ t.material[idx] }}</p>
        </article>
    </section>
    <HomeJewellery :pieces="props.featuredJewellery" :copy="bottom" :lang="lang" :materials="materials" />
    </template>
    <footer class="storefront-end">
        <div class="storefront-bottom-wrap">
            <div class="storefront-footer-grid">
                <div>
                    <a href="/" class="storefront-footer-brand"><span aria-hidden="true">◇</span>{{ props.shopName }}</a>
                    <p class="storefront-footer-note">{{ bottom.footerNote }}</p>
                    <span class="storefront-footer-accent" aria-hidden="true"></span>
                </div>
                <nav :aria-label="bottom.exploreMenu">
                    <h2>{{ bottom.exploreMenu }}</h2>
                    <a href="/">{{ t.home }}</a>
                    <a v-if="props.isCollections" href="/#jewellery">{{ bottom.showcase }}</a>
                    <button v-else type="button" @click="jump(.32)">{{ bottom.showcase }}</button>
                    <a href="/collections">{{ bottom.collections }}</a>
                </nav>
                <div>
                    <h2>{{ bottom.contact }}</h2>
                    <address v-if="props.shopContact.phone || props.shopContact.email || props.shopContact.address">
                        <a v-if="dial" :href="dial">{{ props.shopContact.phone }}</a>
                        <span v-else-if="props.shopContact.phone">{{ props.shopContact.phone }}</span>
                        <a v-if="props.shopContact.email" :href="'mailto:' + props.shopContact.email">{{ props.shopContact.email }}</a>
                        <span v-if="props.shopContact.address">{{ props.shopContact.address }}</span>
                    </address>
                    <p v-else>{{ bottom.contactEmpty }}</p>
                </div>
                <div>
                    <h2>{{ bottom.visit }}</h2>
                    <p>{{ bottom.visitNote }}</p>
                    <a v-if="directions" class="storefront-footer-directions" :href="directions">{{ bottom.directions }}</a>
                </div>
            </div>
            <div class="storefront-copyright">© {{ new Date().getFullYear() }} {{ props.shopName }}</div>
        </div>
    </footer>
</main>
</template>
<style src="./storefront.css"></style>
