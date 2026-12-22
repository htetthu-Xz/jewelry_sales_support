<script setup>
import {inject} from 'vue';
import '../../css/admin-team.css';
const {payload,token,errors}=defineProps({payload:Object,token:String,errors:Object});
import {internalError} from '../i18n/internalError';
const {tr,language}=inject('locale');
</script>
<template>
<section class="dashboard-panel team-password-page" :class="{'team-password-required':payload.required}">
 <h1>{{tr('team.changePassword')}}</h1><p>{{tr(payload.required?'team.forcePassword':'team.passwordHelp')}}</p>
 <p v-if="Object.keys(errors??{}).length" class="aq-error" role="alert">{{internalError(errors,language)}}</p>
 <form method="post" action="/admin/change-password" class="team-fields">
  <input type="hidden" name="_token" :value="token"><input type="hidden" name="_method" value="PATCH">
  <label for="old-password">{{tr('team.currentPassword')}}</label><input id="old-password" type="password" name="current_password" autocomplete="current-password" required>
  <label for="new-password">{{tr('team.newPassword')}}</label><input id="new-password" type="password" name="password" autocomplete="new-password" required minlength="8" maxlength="72">
  <label for="confirm-password">{{tr('team.confirmPassword')}}</label><input id="confirm-password" type="password" name="password_confirmation" autocomplete="new-password" required minlength="8" maxlength="72">
  <button class="shop-rate-primary" type="submit">{{tr('team.savePassword')}}</button>
 </form>
 <form v-if="payload.required" method="post" action="/logout" class="team-password-logout"><input type="hidden" name="_token" :value="token"><button type="submit" class="shop-rate-secondary">{{tr('account.signOut')}}</button></form>
</section>
</template>
