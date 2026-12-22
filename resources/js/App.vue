<script setup>
import { onMounted, onUnmounted, provide, ref } from 'vue';
import { useLocale } from './i18n/useLocale';
import SignInPage from './pages/SignInPage.vue';
import DashboardPage from './pages/DashboardPage.vue';
import InventoryListPage from './pages/InventoryListPage.vue';
import InventoryRegisterPage from './pages/InventoryRegisterPage.vue';
import InventoryDetailPage from './pages/InventoryDetailPage.vue';
import SaleDraftPage from './pages/SaleDraftPage.vue';
import SalesHistoryPage from './pages/SalesHistoryPage.vue';
import AdminOrdersPage from './pages/AdminOrdersPage.vue';
import SaleReceiptPage from './pages/SaleReceiptPage.vue';
import SaleHistoryReceiptPage from './pages/SaleHistoryReceiptPage.vue';
import ShopRatesPage from './pages/ShopRatesPage.vue';
import ManagePuritiesPage from './pages/ManagePuritiesPage.vue';
import ShopReceiptProfilePage from './pages/ShopReceiptProfilePage.vue';
import AdminTeamPage from './pages/AdminTeamPage.vue';
import InternalPasswordPage from './pages/InternalPasswordPage.vue';
import AdminLayout from './layouts/AdminLayout.vue';
import LanguageSwitcher from './components/LanguageSwitcher.vue';

const { screen, token, shopName, internalRole, internalName, email: previousEmail, error, inventoryNotice, payload: rawPayload, fieldErrors: rawFieldErrors } = document.querySelector('#app').dataset;
const payload = JSON.parse(rawPayload || '{}');
const fieldErrors = JSON.parse(rawFieldErrors || '{}');
const { language, tr } = useLocale();
const initialNotice = screen === 'admin-team' && payload.saved ? 'team.saved'
    : screen === 'dashboard' && payload.passwordSaved ? 'team.passwordSaved'
    : screen === 'admin-order-detail' && payload.exceptionNotice ? 'orderException.saved'
    : screen === 'shop-settings' && payload.walletSaved ? 'pickup.walletSaved'
    : screen === 'admin-order-detail' && payload.pickupNotice ? 'pickup.reviewSaved'
    : screen === 'shop-settings' && payload.saved
    ? 'shopProfile.saved'
    : screen === 'admin-order-detail' && payload.codNotice ? 'adminOrders.' + payload.codNotice
    : screen === 'admin-order-detail' && payload.saved ? 'adminOrders.sent'
    : screen.startsWith('inventory') ? inventoryNotice : null;
const noticeKey = ref(initialNotice);
let noticeTimer = null;

function dismissNotice() {
    noticeKey.value = null;
    if (noticeTimer) {
        clearTimeout(noticeTimer);
        noticeTimer = null;
    }
}

function showSuccessToast(key) {
    dismissNotice();
    noticeKey.value = key;
    noticeTimer = setTimeout(dismissNotice, 5000);
}

onMounted(() => {
    if (initialNotice) showSuccessToast(initialNotice);
});

onUnmounted(() => {
    if (noticeTimer) {
        clearTimeout(noticeTimer);
    }
});

provide('locale', { tr, language });
provide('internalRole',internalRole||'admin');
provide('internalName',internalName||'');
</script>

<template>
    <div :class="{ my: language === 'my' }">
        <template v-if="screen === 'signin'">
            <LanguageSwitcher v-model="language" />
            <main class="stage">
                <SignInPage :token="token" :previous-email="previousEmail" :error="error" />
            </main>
        </template>
        <template v-else-if="screen==='internal-password' && payload.required"><LanguageSwitcher v-model="language"/><main class="stage"><InternalPasswordPage :payload="payload" :token="token" :errors="fieldErrors" /></main></template>
        <AdminLayout v-else v-model:language="language" :token="token" :screen="screen" :shop-name="shopName">
            <Transition name="inventory-toast">
                <div v-if="noticeKey" class="inventory-notice" role="status" aria-live="polite">
                    <svg class="inventory-notice-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <circle cx="10" cy="10" r="8.5" stroke="currentColor" stroke-width="1.6" />
                        <path d="M6.5 10.2l2.3 2.3 4.7-4.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span class="inventory-notice-text">{{ tr(noticeKey) }}</span>
                    <button type="button" class="inventory-notice-close" :aria-label="tr('inventory.notice.dismiss')" @click="dismissNotice">
                        <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M4.5 4.5l7 7m0-7l-7 7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
            </Transition>
            <AdminTeamPage v-if="screen==='admin-team'" :payload="payload" :token="token" :errors="fieldErrors" />
            <InternalPasswordPage v-else-if="screen==='internal-password'" :payload="payload" :token="token" :errors="fieldErrors" />
            <DashboardPage v-else-if="screen === 'dashboard'" :payload="payload" :token="token" />
            <InventoryListPage v-else-if="screen === 'inventory-list'" :payload="payload" />
            <InventoryRegisterPage v-else-if="screen === 'inventory-register'" :payload="payload" :errors="fieldErrors" :token="token" />
            <InventoryRegisterPage v-else-if="screen === 'inventory-edit'" :payload="payload" :errors="fieldErrors" :token="token" edit />
            <InventoryDetailPage v-else-if="screen === 'inventory-detail'" :payload="payload" />
            <SaleDraftPage v-else-if="screen === 'sale-draft'" :payload="payload" :token="token" />
            <SalesHistoryPage v-else-if="screen === 'sales-history'" :payload="payload" :token="token" />
            <AdminOrdersPage v-else-if="screen.startsWith('admin-order')" :payload="payload" :token="token" :errors="fieldErrors" />
            <SaleReceiptPage v-else-if="screen === 'sale-receipt'" :receipt="payload" />
            <SaleHistoryReceiptPage v-else-if="screen === 'sale-history-receipt'" :receipt="payload" />
            <ShopReceiptProfilePage v-else-if="screen === 'shop-settings'" :payload="payload" :token="token" :errors="fieldErrors" />
            <ShopRatesPage v-else-if="screen === 'shop-rates'" :payload="payload" :token="token" />
            <ManagePuritiesPage v-else-if="screen === 'shop-rates-purities'" :payload="payload" :token="token" @saved="showSuccessToast('shopRates.puritySaved')" />
        </AdminLayout>
    </div>
</template>
