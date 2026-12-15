<script setup>
import { inject } from 'vue';
import { ref } from 'vue';
import AccountMenu from '../components/AccountMenu.vue';

const { tr } = inject('locale');
defineProps({ token: String });
const drawer = ref(false);
</script>

<template>
    <section class="dashboard" id="dashboard" aria-labelledby="dashboard-title" @keydown.esc="drawer = false">
        <header class="dash-header">
            <div class="dash-left">
                <button class="menu-btn" id="menu-btn" type="button" :aria-expanded="drawer" @click="drawer = !drawer" aria-controls="sidebar">{{ tr('navigation.menu') }}</button>
                <div class="mini-brand">{{ tr('app.name') }}</div>
            </div>
            <AccountMenu :token="token" />
        </header>
        <div class="dash-main">
            <nav class="sidebar" :class="{open: drawer}" id="sidebar" :aria-label="tr('navigation.main')">
                <div class="nav-label">{{ tr('navigation.workspace') }}</div>
                <div class="nav-item active" aria-current="page">
                    <span class="nav-glyph" aria-hidden="true">⌂</span>
                    <span>{{ tr('dashboard.title') }}</span>
                </div>
            </nav>
            <div class="mobile-backdrop" :class="{open: drawer}" @click="drawer = false">
            </div>
            <slot />
        </div>
    </section>
</template>
