<script setup>
import { inject } from 'vue';
import { ref } from 'vue';

const { tr } = inject('locale');
const showPassword = ref(false);
</script>

<template>
    <div class="field">
        <label for="password">{{ tr('auth.password') }}</label>
        <div class="input-wrap">
            <input id="password" class="password-entry" name="password" :type="showPassword ? 'text' : 'password'" required maxlength="1024" autocomplete="current-password" placeholder="••••••••">
            <button class="show-pass" id="show-pass" type="button" aria-controls="password" :aria-pressed="showPassword" @click="showPassword = !showPassword">{{ showPassword ? tr('auth.hide') : tr('auth.show') }}</button>
        </div>
    </div>
</template>
