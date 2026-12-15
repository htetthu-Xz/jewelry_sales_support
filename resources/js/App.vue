<script setup>
import { provide, ref, watch } from 'vue';

const { screen, token, email: previousEmail, error } = document.querySelector('#app').dataset;
const language = ref(localStorage.getItem('jewelry-language') === 'my' ? 'my' : 'en');
const tr = (english, myanmar) => language.value === 'my' ? myanmar : english;
watch(language, value => {
    document.documentElement.lang = value;
    localStorage.setItem('jewelry-language', value);
}, { immediate: true });

import SignInPage from './pages/SignInPage.vue';
import DashboardPage from './pages/DashboardPage.vue';
import AdminLayout from './layouts/AdminLayout.vue';
import LanguageSwitcher from './components/LanguageSwitcher.vue';
provide('locale', { tr });
</script>

<template>
<div :class="{ my: language === 'my' }">
<LanguageSwitcher v-model="language" />
<main class="stage">
<SignInPage v-if="screen === 'signin'" :token="token" :previous-email="previousEmail" :error="error" />
<AdminLayout v-else :token="token">
<DashboardPage />
</AdminLayout>
</main>
</div>
</template>
