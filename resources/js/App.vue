<script setup>
import { onMounted, onUnmounted, provide, ref } from 'vue';
import { useLocale } from './i18n/useLocale';
import SignInPage from './pages/SignInPage.vue';
import DashboardPage from './pages/DashboardPage.vue';
import InventoryListPage from './pages/InventoryListPage.vue';
import InventoryRegisterPage from './pages/InventoryRegisterPage.vue';
import InventoryDetailPage from './pages/InventoryDetailPage.vue';
import SaleDraftPage from './pages/SaleDraftPage.vue';
import AdminLayout from './layouts/AdminLayout.vue';
import LanguageSwitcher from './components/LanguageSwitcher.vue';

const { screen, token, email: previousEmail, error, inventoryNotice, payload: rawPayload, fieldErrors: rawFieldErrors } = document.querySelector('#app').dataset;
const payload = JSON.parse(rawPayload || '{}');
const fieldErrors = JSON.parse(rawFieldErrors || '{}');
const { language, tr } = useLocale();
const noticeVisible = ref(Boolean(screen.startsWith('inventory') && inventoryNotice));
let noticeTimer = null;

function dismissNotice() {
    noticeVisible.value = false;
    if (noticeTimer) {
        clearTimeout(noticeTimer);
        noticeTimer = null;
    }
}

onMounted(() => {
    if (noticeVisible.value) {
        noticeTimer = setTimeout(dismissNotice, 5000);
    }
});

onUnmounted(() => {
    if (noticeTimer) {
        clearTimeout(noticeTimer);
    }
});

provide('locale', { tr, language });
</script>

<template>
    <div :class="{ my: language === 'my' }">
        <template v-if="screen === 'signin'">
            <LanguageSwitcher v-model="language" />
            <main class="stage">
                <SignInPage :token="token" :previous-email="previousEmail" :error="error" />
            </main>
        </template>
        <AdminLayout v-else v-model:language="language" :token="token" :screen="screen">
            <Transition name="inventory-toast">
                <div v-if="noticeVisible" class="inventory-notice" role="status" aria-live="polite">
                    <svg class="inventory-notice-icon" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <circle cx="10" cy="10" r="8.5" stroke="currentColor" stroke-width="1.6" />
                        <path d="M6.5 10.2l2.3 2.3 4.7-4.8" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" />
                    </svg>
                    <span class="inventory-notice-text">{{ tr(inventoryNotice) }}</span>
                    <button type="button" class="inventory-notice-close" :aria-label="tr('inventory.notice.dismiss')" @click="dismissNotice">
                        <svg viewBox="0 0 16 16" fill="none" aria-hidden="true">
                            <path d="M4.5 4.5l7 7m0-7l-7 7" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" />
                        </svg>
                    </button>
                </div>
            </Transition>
            <DashboardPage v-if="screen === 'dashboard'" :payload="payload" :token="token" />
            <InventoryListPage v-else-if="screen === 'inventory-list'" :payload="payload" />
            <InventoryRegisterPage v-else-if="screen === 'inventory-register'" :payload="payload" :errors="fieldErrors" :token="token" />
            <InventoryRegisterPage v-else-if="screen === 'inventory-edit'" :payload="payload" :errors="fieldErrors" :token="token" edit />
            <InventoryDetailPage v-else-if="screen === 'inventory-detail'" :payload="payload" />
            <SaleDraftPage v-else-if="screen === 'sale-draft'" :payload="payload" />
        </AdminLayout>
    </div>
</template>
