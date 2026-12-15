<script setup>
import { inject } from 'vue';
import { ref } from 'vue';
import AccountMenu from '../components/AccountMenu.vue';
import LanguageSwitcher from '../components/LanguageSwitcher.vue';

const { tr } = inject('locale');
defineProps({ token: String });
const language = defineModel('language', { type: String, required: true });
const drawer = ref(false);
</script>

<template>
    <section class="dashboard" id="dashboard" aria-labelledby="dashboard-title" @keydown.esc="drawer = false">
        <aside class="sidebar" :class="{open: drawer}" id="sidebar" :aria-label="tr('navigation.main')">
            <div class="sidebar-brand">
                <svg class="sidebar-mark" viewBox="0 0 32 32" fill="none" aria-hidden="true" focusable="false">
                    <path d="M16 3 29 16 16 29 3 16 16 3Z" stroke="currentColor" stroke-width="1.8" />
                    <path d="M16 9 23 16 16 23 9 16 16 9Z" stroke="currentColor" stroke-width="1.5" />
                </svg>
                <span>{{ tr('app.name') }}</span>
            </div>
            <nav>
                <div class="nav-label">{{ tr('navigation.workspace') }}</div>
                <div class="nav-item active" aria-current="page">
                    <span class="nav-glyph" aria-hidden="true">⌂</span>
                    <span>{{ tr('dashboard.title') }}</span>
                </div>
            </nav>
        </aside>
        <div class="dashboard-column">
            <header class="dash-header">
                <div class="dash-left">
                    <button class="menu-btn" id="menu-btn" type="button" :aria-label="tr('navigation.menu')" :aria-expanded="drawer" @click="drawer = !drawer" aria-controls="sidebar">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false">
                            <path d="M4 6h16M4 12h16M4 18h16" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
                <div class="dash-actions">
                    <LanguageSwitcher v-model="language" />
                    <AccountMenu :token="token" />
                </div>
            </header>
            <div class="mobile-backdrop" :class="{open: drawer}" @click="drawer = false">
            </div>
            <main class="dash-main"><slot /></main>
        </div>
    </section>
</template>
