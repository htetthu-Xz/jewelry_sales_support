<script setup>
import { provide } from 'vue';
import { useLocale } from './i18n/useLocale';
import SignInPage from './pages/SignInPage.vue';
import DashboardPage from './pages/DashboardPage.vue';
import InventoryListPage from './pages/InventoryListPage.vue';
import InventoryRegisterPage from './pages/InventoryRegisterPage.vue';
import InventoryDetailPage from './pages/InventoryDetailPage.vue';
import AdminLayout from './layouts/AdminLayout.vue';
import LanguageSwitcher from './components/LanguageSwitcher.vue';

const { screen, token, email: previousEmail, error, inventoryNotice, payload: rawPayload, fieldErrors: rawFieldErrors } = document.querySelector('#app').dataset;
const payload = JSON.parse(rawPayload || '{}');
const fieldErrors = JSON.parse(rawFieldErrors || '{}');
const { language, tr } = useLocale();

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
            <div v-if="screen.startsWith('inventory') && inventoryNotice" class="inventory-notice" role="status" aria-live="polite">{{ tr(inventoryNotice) }}</div>
            <DashboardPage v-if="screen === 'dashboard'" />
            <InventoryListPage v-else-if="screen === 'inventory-list'" :payload="payload" />
            <InventoryRegisterPage v-else-if="screen === 'inventory-register'" :payload="payload" :errors="fieldErrors" :token="token" />
            <InventoryRegisterPage v-else-if="screen === 'inventory-edit'" :payload="payload" :errors="fieldErrors" :token="token" edit />
            <InventoryDetailPage v-else-if="screen === 'inventory-detail'" :payload="payload" />
        </AdminLayout>
    </div>
</template>
