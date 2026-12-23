<script setup>
import { computed, inject, nextTick, ref } from 'vue';
import '../../css/admin-team.css';
const {payload:p,token,errors}=defineProps({payload:Object,token:String,errors:Object});
import {internalError} from '../i18n/internalError';
const {tr,language}=inject('locale');
const dialog=ref(null), statusDialog=ref(null), editing=ref(null), target=ref(null), saving=ref(false);
const name=ref(''), email=ref(''), role=ref(''), password=ref('');
const tabs=['all','active','inactive'],roles=['admin','manager','staff'];
const statusUrl=s=>'/admin/team?'+new URLSearchParams({...p.filters,page:1,status:s==='all'?'':s});
const action=computed(()=>editing.value?'/admin/team/'+editing.value.id:'/admin/team');
async function open(account=null){editing.value=account;name.value=account?.name??'';email.value=account?.email??'';role.value=account?.role??'';password.value='';saving.value=false;await nextTick();dialog.value.showModal()}
async function changeStatus(account){target.value=account;await nextTick();statusDialog.value.showModal()}
const initials=text=>text.trim().split(/\s+/).map(n=>n[0]).slice(0,2).join('').toUpperCase();
</script>
<template>
<div class="workarea dashboard-overview-page aq team-page">
 <p class="crumb">{{tr('navigation.workspace')}}</p>
 <header class="dashboard-page-heading"><div><h1>{{tr('team.title')}}</h1><p>{{tr('team.subtitle')}}</p></div><button class="shop-rate-primary" type="button" @click="open()">{{tr('team.add')}}</button></header>
 <p v-if="Object.keys(errors??{}).length" role="alert" class="aq-error">{{internalError(errors,language)}}</p>
 <section class="dashboard-panel">
  <div class="dashboard-panel-heading"><div><h2>{{tr('team.accounts')}}</h2><p>{{tr('team.internalOnly')}}</p></div><span class="dashboard-small-badge">{{p.accounts.total}} {{tr('team.accountsLabel')}}</span></div>
  <div class="aq-bar team-bar">
   <nav :aria-label="tr('team.status')"><a v-for="s in tabs" :key="s" :href="statusUrl(s)" class="aq-button" :class="{selected:(p.filters.status||'all')===s}">{{tr('team.'+s)}} <b>{{p.counts[s]}}</b></a></nav>
   <form method="get" action="/admin/team"><input v-if="p.filters.status" type="hidden" name="status" :value="p.filters.status"><select name="role" :value="p.filters.role??''" :aria-label="tr('team.roleFilter')"><option value="">{{tr('team.allRoles')}}</option><option v-for="r in roles" :key="r" :value="r">{{tr('team.role.'+r)}}</option></select><input name="q" :value="p.filters.q" type="search" maxlength="100" :placeholder="tr('team.search')" :aria-label="tr('team.search')"><button class="aq-button">{{tr('team.searchButton')}}</button></form>
  </div>
  <div class="dashboard-table-wrap"><table class="team-table"><thead><tr><th>{{tr('team.account')}}</th><th>{{tr('team.roleLabel')}}</th><th>{{tr('team.status')}}</th><th>{{tr('team.actions')}}</th></tr></thead>
   <tbody><tr v-for="a in p.accounts.data" :key="a.id">
    <td class="team-identity"><div class="team-person"><span class="team-avatar" aria-hidden="true">{{initials(a.name)}}</span><span class="team-identity-copy"><b>{{a.name}}</b><small v-if="a.self"> {{tr('team.you')}}</small><span class="team-email">{{a.email}}</span></span></div></td>
    <td class="team-role-cell"><span class="aq-pill team-role" :class="'team-role-'+a.role">{{tr('team.role.'+a.role)}}</span></td>
    <td class="team-status-cell"><span class="aq-pill" :class="{green:a.active,'team-inactive':!a.active}">{{tr(a.active?'team.active':'team.inactive')}}</span><small v-if="a.temporary" class="team-temp">{{tr('team.pendingPassword')}}</small></td>
    <td class="team-action-cell"><div class="team-actions"><button class="aq-button" @click="open(a)">{{tr('team.edit')}}</button><button v-if="!a.self" class="aq-button" :class="{'team-activate':!a.active}" @click="changeStatus(a)">{{tr(a.active?'team.deactivate':'team.activate')}}</button></div></td>
   </tr><tr v-if="!p.accounts.data.length" class="team-empty"><td colspan="4">{{tr('team.empty')}}</td></tr></tbody>
  </table></div>
  <footer v-if="p.accounts.total" class="aq-pages"><span>{{p.accounts.from}}–{{p.accounts.to}} / {{p.accounts.total}}</span><a v-if="p.accounts.prev_page_url" class="aq-button" :href="p.accounts.prev_page_url">← {{tr('team.previous')}}</a><a v-if="p.accounts.next_page_url" class="aq-button" :href="p.accounts.next_page_url">{{tr('team.next')}} →</a></footer>
 </section>
 <dialog ref="dialog" class="shop-rate-dialog team-dialog" aria-labelledby="team-dialog-title">
  <form :action="action" method="post" @submit="saving=true">
   <input type="hidden" name="_token" :value="token"><input v-if="editing" type="hidden" name="_method" value="PATCH">
   <header class="shop-rate-dialog-head"><h2 id="team-dialog-title">{{tr(editing?'team.editTitle':'team.addTitle')}}</h2><p>{{tr('team.formHelp')}}</p></header>
   <div class="team-fields">
    <label for="team-name">{{tr('team.name')}}</label><input id="team-name" name="name" v-model="name" required maxlength="120" autocomplete="off" autofocus>
    <label for="team-email">{{tr('team.email')}}</label><input id="team-email" name="email" type="email" v-model="email" required maxlength="255" autocomplete="off">
    <label for="team-role">{{tr('team.roleLabel')}}</label><select id="team-role" v-model="role" :disabled="editing?.self" :name="editing?.self?undefined:'role'" required><option value="" disabled>{{tr('team.chooseRole')}}</option><option v-for="r in roles" :key="r" :value="r">{{tr('team.role.'+r)}}</option></select><input v-if="editing?.self" type="hidden" name="role" :value="role">
    <label for="team-password">{{tr(editing?'team.resetPassword':'team.temporaryPassword')}}</label><input id="team-password" name="password" type="password" v-model="password" minlength="8" maxlength="72" :required="!editing" autocomplete="new-password"><small>{{tr(editing?'team.resetHelp':'team.tempHelp')}}</small>
   </div>
   <div class="shop-rate-dialog-actions"><button type="button" class="shop-rate-secondary" @click="dialog.close()" :disabled="saving">{{tr('team.cancel')}}</button><button class="shop-rate-primary" type="submit" :disabled="saving">{{tr(editing?'team.save':'team.create')}}</button></div>
  </form>
 </dialog>
 <dialog ref="statusDialog" class="shop-rate-dialog" aria-labelledby="team-status-title"><form v-if="target" method="post" :action="'/admin/team/'+target.id+'/status'"><input type="hidden" name="_token" :value="token"><input type="hidden" name="_method" value="PATCH"><input type="hidden" name="active" :value="target.active?'0':'1'"><header class="shop-rate-dialog-head"><h2 id="team-status-title">{{tr(target.active?'team.deactivate':'team.activate')}}: {{target.name}}</h2></header><div class="shop-rate-copy-block"><p>{{tr(target.active?'team.deactivateHelp':'team.activateHelp')}}</p></div><div class="shop-rate-dialog-actions"><button type="button" class="shop-rate-secondary" autofocus @click="statusDialog.close()">{{tr('team.cancel')}}</button><button class="shop-rate-primary" type="submit">{{tr('team.confirm')}}</button></div></form></dialog>
</div>
</template>
