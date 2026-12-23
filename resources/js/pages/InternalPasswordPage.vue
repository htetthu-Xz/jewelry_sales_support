<script setup>
import {inject,reactive} from 'vue';
import '../../css/admin-team.css';
const {payload,token,errors}=defineProps({payload:Object,token:String,errors:Object});
import {internalError} from '../i18n/internalError';
const {tr,language}=inject('locale');
const visible=reactive({old:false,new:false,confirm:false});
const fields=[
 {key:'old',id:'old-password',label:'team.currentPassword',name:'current_password',autocomplete:'current-password'},
 {key:'new',id:'new-password',label:'team.newPassword',name:'password',autocomplete:'new-password',minlength:8,maxlength:72},
 {key:'confirm',id:'confirm-password',label:'team.confirmPassword',name:'password_confirmation',autocomplete:'new-password',minlength:8,maxlength:72},
];
</script>
<template>
<section class="dashboard-panel team-password-page" :class="{'team-password-required':payload.required}">
 <a v-if="!payload.required" class="shop-rate-secondary team-password-back" href="/dashboard">← {{tr('team.backToDashboard')}}</a>
 <h1>{{tr('team.changePassword')}}</h1><p>{{tr(payload.required?'team.forcePassword':'team.passwordHelp')}}</p>
 <p v-if="Object.keys(errors??{}).length" class="aq-error" role="alert">{{internalError(errors,language)}}</p>
 <form method="post" action="/admin/change-password" class="team-fields">
  <input type="hidden" name="_token" :value="token"><input type="hidden" name="_method" value="PATCH">
  <template v-for="field in fields" :key="field.key">
   <label :for="field.id">{{tr(field.label)}}</label>
   <div class="team-password-input">
    <input :id="field.id" :type="visible[field.key]?'text':'password'" :name="field.name" :autocomplete="field.autocomplete" required :minlength="field.minlength" :maxlength="field.maxlength">
    <button type="button" class="team-password-toggle" :aria-controls="field.id" :aria-pressed="visible[field.key]" :aria-label="tr(visible[field.key]?'auth.hide':'auth.show')+' '+tr(field.label)" @click="visible[field.key]=!visible[field.key]">{{tr(visible[field.key]?'auth.hide':'auth.show')}}</button>
   </div>
  </template>
  <button class="shop-rate-primary" type="submit">{{tr('team.savePassword')}}</button>
 </form>
 <form v-if="payload.required" method="post" action="/logout" class="team-password-logout"><input type="hidden" name="_token" :value="token"><button type="submit" class="shop-rate-secondary">{{tr('account.signOut')}}</button></form>
</section>
</template>
