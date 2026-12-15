<script setup>
import { inject } from 'vue';
const { tr } = inject('locale');
import { ref } from 'vue';
const showPassword = ref(false);
</script>

<template>
<div class="field">
<label for="password" >{{ tr('Password', 'စကားဝှက်') }}</label>
<div class="input-wrap">
<input id="password" class="password-entry" name="password" :type="showPassword ? 'text' : 'password'" required maxlength="1024" autocomplete="current-password" placeholder="••••••••">
<button class="show-pass" id="show-pass" type="button" :aria-pressed="showPassword" @click="showPassword = !showPassword">{{ showPassword ? tr('Hide', 'ဖျောက်ရန်') : tr('Show', 'ပြရန်') }}</button>
</div>
</div>
</template>
