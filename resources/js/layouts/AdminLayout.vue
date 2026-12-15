<script setup>
import { inject } from 'vue';
const { tr } = inject('locale');
import { ref } from 'vue';
import AccountMenu from '../components/AccountMenu.vue';
defineProps({ token: String });
const drawer = ref(false);
</script>

<template>
<section class="dashboard" id="dashboard" aria-labelledby="dashboard-title" @keydown.esc="drawer = false">
<header class="dash-header">
<div class="dash-left">
<button class="menu-btn" id="menu-btn" type="button" :aria-expanded="drawer" @click="drawer = !drawer" aria-controls="sidebar" >{{ tr('Menu', 'မီနူး') }}</button>
<div class="mini-brand" >{{ tr('Jewelry Sales Supporting System', 'လက်ဝတ်ရတနာ အရောင်းစီမံစနစ်') }}</div>
</div>
<AccountMenu :token="token" />
</header>
<div class="dash-main">
<nav class="sidebar" :class="{open: drawer}" id="sidebar" aria-label="Main navigation">
<div class="nav-label" >{{ tr('Workspace', 'လုပ်ငန်းခွင်') }}</div>
<div class="nav-item active" aria-current="page">
<span class="nav-glyph" aria-hidden="true">⌂</span>
<span >{{ tr('Dashboard', 'ဒက်ရှ်ဘုတ်') }}</span>
</div>
</nav>
<div class="mobile-backdrop" :class="{open: drawer}" @click="drawer = false">
</div>
<slot />
</div>
</section>
</template>
