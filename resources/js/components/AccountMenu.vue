<script setup>
import { inject } from 'vue';

const { tr } = inject('locale');
defineProps({ token: String });
</script>

<template>
    <details class="account">
        <summary :aria-label="tr('account.label')">
            <span class="account-label">{{ tr('account.administrator') }}</span>
            <span class="avatar" aria-hidden="true">A</span>
        </summary>
        <form method="post" action="/logout">
            <input type="hidden" name="_token" :value="token">
            <button class="control" type="submit">{{ tr('account.signOut') }}</button>
        </form>
    </details>
</template>
