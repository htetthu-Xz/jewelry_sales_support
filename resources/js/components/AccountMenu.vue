<script setup>
import { inject } from 'vue';
const { tr } = inject('locale');
defineProps({ token: String });
</script>

<template>
<details class="account">
<summary :aria-label="tr('Shop administrator account', 'ဆိုင်စီမံသူ အကောင့်')">
<span class="account-label" >{{ tr('Shop administrator', 'ဆိုင်စီမံသူ') }}</span>
<span class="avatar" aria-hidden="true">A</span>
</summary>
<form method="post" action="/logout">
<input type="hidden" name="_token" :value="token">
<button class="control" type="submit">{{ tr('Sign out', 'အကောင့်ထွက်ရန်') }}</button>
</form>
</details>
</template>
