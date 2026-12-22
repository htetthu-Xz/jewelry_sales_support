<script setup>
import { inject } from 'vue';

const { tr } = inject('locale');
const role=inject('internalRole','admin');
const name=inject('internalName','');
defineProps({ token: String });
</script>

<template>
    <details class="account">
        <summary :aria-label="tr('account.label')">
            <span class="account-label">{{ role==='admin'?tr('account.administrator'):tr('team.role.'+role) }}</span>
            <span class="avatar" aria-hidden="true">{{(name||role).slice(0,1).toUpperCase()}}</span>
        </summary>
        <form method="post" action="/logout">
            <a href="/admin/change-password" class="control">{{tr('team.changePassword')}}</a>
            <input type="hidden" name="_token" :value="token">
            <button class="control" type="submit">{{ tr('account.signOut') }}</button>
        </form>
    </details>
</template>
