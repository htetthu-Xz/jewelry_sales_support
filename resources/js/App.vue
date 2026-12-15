<script setup>
import { provide } from 'vue';
import { useLocale } from './i18n/useLocale';
import SignInPage from './pages/SignInPage.vue';
import DashboardPage from './pages/DashboardPage.vue';
import AdminLayout from './layouts/AdminLayout.vue';
import LanguageSwitcher from './components/LanguageSwitcher.vue';

const { screen, token, email: previousEmail, error } = document.querySelector('#app').dataset;
const { language, tr } = useLocale();

provide('locale', { tr });
</script>

<template>
    <div :class="{ my: language === 'my', 'dashboard-page': screen !== 'signin' }">
        <LanguageSwitcher v-model="language" />
        <main class="stage" :class="{ 'stage-dashboard': screen !== 'signin' }">
            <SignInPage v-if="screen === 'signin'" :token="token" :previous-email="previousEmail" :error="error" />
            <AdminLayout v-else :token="token">
                <DashboardPage />
            </AdminLayout>
        </main>
    </div>
</template>
