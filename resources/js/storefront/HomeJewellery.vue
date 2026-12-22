<script setup>
import { onBeforeUnmount, onMounted, ref } from 'vue';
import { jewelleryTypeName } from './jewellery-labels.js';

const props = defineProps({
    pieces: { type: Array, required: true },
    copy: { type: Object, required: true },
    lang: { type: String, required: true },
    materials: { type: Function, required: true },
});
const section = ref(null);
let observer;
let particleObserver;
const particles = Array.from({ length: 22 }, (_, i) => ({
    '--x': (3 + i * 37 % 94) + '%',
    '--y': (6 + i * 23 % 88) + '%',
    '--grain': (1.7 + i % 4 * .55) + 'px',
    '--drift-time': (7 + i % 7) + 's',
    '--drift-delay': (-i * .61) + 's',
    '--drift-x': (8 + i % 5 * 5) + 'px',
}));
onMounted(() => {
    if (typeof IntersectionObserver !== 'function' || matchMedia('(prefers-reduced-motion: reduce)').matches) return;
    observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.add('is-revealed');
            observer.unobserve(entry.target);
        }
    }, { rootMargin: '0px 0px -4% 0px', threshold: .12 });
    particleObserver = new IntersectionObserver(([entry]) => {
        section.value?.classList.toggle('dust-in-view', entry.isIntersecting);
    }, { threshold: .05 });
    particleObserver.observe(section.value);
    section.value.classList.add('has-reveal');
    for (const element of section.value.querySelectorAll('[data-reveal]')) observer.observe(element);
});
onBeforeUnmount(() => { observer?.disconnect(); particleObserver?.disconnect(); });
const delays = [130, 0, 265];
const lifts = [54, 36, 72];
</script>

<template>
    <section id="collection" ref="section" class="storefront-collection home-jewellery" aria-labelledby="storefront-collection-title">
        <div class="home-jewellery-dust" aria-hidden="true">
            <i v-for="(style, index) in particles" :key="index" :style="style"></i>
        </div>
        <div class="storefront-bottom-wrap">
            <div class="home-jewellery-heading" data-reveal>
                <p class="storefront-collection-kicker">{{ copy.collection }}</p>
                <div class="storefront-collection-head">
                    <h2 id="storefront-collection-title">{{ copy.available }}</h2>
                    <a class="storefront-browse-all" href="/collections">{{ lang === 'my' ? 'အထည်အားလုံးကြည့်ရန်' : 'Browse all jewellery' }} <span aria-hidden="true">→</span></a>
                </div>
            </div>
            <ul v-if="pieces.length" class="storefront-collection-grid home-jewellery-grid">
                <li v-for="(piece, index) in pieces" :key="piece.photo" class="home-jewellery-item" data-reveal
                    :style="{ '--reveal-delay': (delays[index] ?? 0) + 'ms', '--reveal-lift': (lifts[index] ?? 36) + 'px' }">
                    <component :is="piece.detailUrl ? 'a' : 'div'" class="home-jewellery-card" :href="piece.detailUrl || undefined">
                        <div class="home-jewellery-picture">
                            <img class="home-jewellery-cover" :src="piece.photo" alt="" loading="lazy" width="540" height="405">
                        </div>
                        <div class="home-jewellery-caption">
                            <div>
                                <p>{{ jewelleryTypeName(piece.category, lang) }} · {{ materials(piece.stones) }}</p>
                                <h3>{{ piece.name }}</h3>
                            </div>
                            <span v-if="piece.detailUrl" aria-hidden="true">↗</span>
                        </div>
                    </component>
                </li>
            </ul>
            <p v-else class="storefront-collection-empty">{{ copy.empty }}</p>
            <span class="home-jewellery-line" data-reveal aria-hidden="true"></span>
        </div>
    </section>
</template>
<style src="./home-jewellery.css"></style>
