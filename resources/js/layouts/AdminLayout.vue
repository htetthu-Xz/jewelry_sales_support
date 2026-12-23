<script setup>
import { inject } from 'vue';
import { ref } from 'vue';
import AccountMenu from '../components/AccountMenu.vue';
import LanguageSwitcher from '../components/LanguageSwitcher.vue';

const { tr } = inject('locale');
const role=inject('internalRole','admin');
defineProps({ token: String, screen: String, shopName: String });
const language = defineModel('language', { type: String, required: true });
const drawer = ref(false);
</script>

<template>
    <section class="dashboard" :class="{ 'inventory-shell': screen.startsWith('inventory') }" id="dashboard" :aria-labelledby="screen === 'dashboard' ? 'dashboard-title' : undefined" :aria-label="screen.startsWith('inventory') ? tr('inventory.title') : undefined" @keydown.esc="drawer = false">
        <aside class="sidebar" :class="{open: drawer}" id="sidebar" :aria-label="tr('navigation.main')">
            <div class="sidebar-brand">
                <svg class="sidebar-mark" viewBox="0 0 32 32" fill="none" aria-hidden="true" focusable="false">
                    <path d="M16 3 29 16 16 29 3 16 16 3Z" stroke="currentColor" stroke-width="1.8" />
                    <path d="M16 9 23 16 16 23 9 16 16 9Z" stroke="currentColor" stroke-width="1.5" />
                </svg>
                <span :class="{ 'sidebar-shop-name': shopName }" :title="shopName || undefined">{{ shopName || tr('app.name') }}</span>
            </div>
            <nav>
                <div class="nav-label">{{ tr('navigation.workspace') }}</div>
                <a class="nav-item" :class="{ active: screen === 'dashboard' }" :aria-current="screen === 'dashboard' ? 'page' : undefined" href="/dashboard">
                    <svg class="inventory-nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V10Zm6 11v-8h6v8" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <span>{{ tr('dashboard.title') }}</span>
                </a>
                <a class="nav-item" :class="{ active: screen.startsWith('inventory') }" :aria-current="screen.startsWith('inventory') ? 'page' : undefined" href="/inventory"><svg class="inventory-nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="m3 7 9-4 9 4v10l-9 4-9-4V7Zm0 0 9 4 9-4m-9 4v10" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round"/></svg>{{ tr('inventory.title') }}</a>
                <a class="nav-item" :class="{ active: screen === 'sale-draft' || screen === 'sale-receipt' }" :aria-current="screen === 'sale-draft' || screen === 'sale-receipt' ? 'page' : undefined" href="/sales/new"><svg class="inventory-nav-icon" viewBox="0 0 24 24" fill="none" aria-hidden="true" focusable="false"><path d="M3 4h2l2 12h12l2-9H6m3 13a1 1 0 1 0 0 .01M18 20a1 1 0 1 0 0 .01" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"/></svg>{{ tr('sale.nav') }}</a>
                <a class="nav-item" :class="{ active: (screen === 'sales-history' || screen === 'sale-history-receipt') }" :aria-current="(screen === 'sales-history' || screen === 'sale-history-receipt') ? 'page' : undefined" href="/sales/history">
                    <svg class="inventory-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round" aria-hidden="true"><path d="M6 3h12v18l-3-2-3 2-3-2-3 2zM9 8h6m-6 4h6"/></svg>
                    {{ tr('salesHistory.title') }}
                </a>
                <a v-if="role!=='staff'" class="nav-item" :class="{ active: screen.startsWith('admin-order') }" :aria-current="screen.startsWith('admin-order') ? 'page' : undefined" href="/admin/orders">
                    <svg class="inventory-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><rect x="5" y="5" width="14" height="16" rx="2"/><path d="M9 5V3h6v2M8 10h8m-8 4h8m-8 4h5"/></svg>{{ tr('adminOrders.nav') }}
                </a>
                <a class="nav-item" :class="{ active: screen.startsWith('shop-rates') }" :aria-current="screen === 'shop-rates' ? 'page' : undefined" href="/shop-rates">
                    <svg class="inventory-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/><circle cx="9" cy="7" r="2" fill="var(--sidebar, #34221b)"/><circle cx="15" cy="12" r="2" fill="var(--sidebar, #34221b)"/><circle cx="10" cy="17" r="2" fill="var(--sidebar, #34221b)"/></svg>
                    {{ tr('shopRates.nav') }}
                </a>
                <a v-if="role==='admin'" class="nav-item" :class="{ active: screen === 'shop-settings' }" :aria-current="screen === 'shop-settings' ? 'page' : undefined" href="/shop-settings">
                    <svg class="inventory-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linejoin="round" aria-hidden="true"><path d="M4 10h16v10H4Zm-1 0 2-5h14l2 5M9 20v-5h6v5"/></svg>
                    {{ tr('shopProfile.title') }}
                </a>
                <a v-if="role==='admin'" class="nav-item team-nav-item" :class="{active:screen==='admin-team'}" :aria-current="screen==='admin-team'?'page':undefined" href="/admin/team"><svg class="inventory-nav-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="9" cy="7" r="3"/><path d="M3 21v-4a6 6 0 0 1 12 0v4M16 4a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v3"/></svg>{{tr('team.nav')}}</a>
            </nav>
            <svg class="sidebar-ornament" viewBox="0 0 220 24" fill="none" aria-hidden="true" focusable="false">
                <path d="M0 12h84m52 0h84M90 6l6 6-6 6-6-6 6-6Zm20-4 10 10-10 10-10-10 10-10Zm20 4 6 6-6 6-6-6 6-6Z" stroke="currentColor" stroke-width="1.2" stroke-linejoin="round" />
            </svg>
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
