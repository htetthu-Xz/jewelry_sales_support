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
    <div :class="{ my: language === 'my' }">
        <template v-if="screen === 'signin'">
            <LanguageSwitcher v-model="language" />
            <main class="stage">
                <SignInPage :token="token" :previous-email="previousEmail" :error="error" />
            </main>
        </template>
        <AdminLayout v-else v-model:language="language" :token="token">
                <DashboardPage />
        </AdminLayout>
    </div>
</template>
