<script setup>
import { computed, inject, nextTick, ref } from 'vue';
const props = defineProps({payload: Object, token: String});
const role=inject('internalRole','admin');
const {tr, language} = inject('locale');
const d = ref(props.payload), dialog = ref(null), row = ref(null), mode = ref('');
const value = ref('');
const pending = ref(false), error = ref(''), notice = ref(''), conflict = ref(false);
const locale = computed(() => language.value === 'my' ? 'my-MM' : 'en-GB');
const date = computed(() => new Intl.DateTimeFormat(locale.value,{dateStyle:'medium',timeZone:'UTC'}).format(new Date(d.value.date+'T00:00:00Z')));
const name = g => language.value === 'my' ? g.label_my : g.label_en;
const money = x => new Intl.NumberFormat(locale.value).format(x);
const rate = r => d.value.rates[r.grade.id];
function clear() { error.value = ''; notice.value = ''; conflict.value = false; }
async function open(r, m) {
    clear(); row.value = r; mode.value = m; value.value = r.shop == null ? '' : String(r.shop);
    await nextTick(); dialog.value.showModal();
}
function close(el) { if (!pending.value) el.close(); }
function cancel(e) { if (pending.value) e.preventDefault(); }
async function send(path, method, body, success) {
    if (pending.value) return false;
    pending.value = true; clear();
    try {
        const response = await fetch(path,{method,headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':props.token},body:JSON.stringify(body)});
        if (response.status === 409) { conflict.value = true; error.value = path.endsWith('/local') ? 'localChanged' : 'dayChanged'; return false; }
        if (response.status === 422) { error.value = 'checkInputs'; return false; }
        if (!response.ok) throw Error();
        d.value = await response.json(); notice.value = success; return true;
    } catch { error.value = 'saveFailed'; return false; }
    finally { pending.value = false; }
}
async function save() {
    const raw = value.value.trim().replace(/[၀-၉]/g, n => String('၀၁၂၃၄၅၆၇၈၉'.indexOf(n))).replace(/,/g,'');
    if (mode.value === 'manual' && raw && (!/^\d{1,12}$/.test(raw) || Number(raw)<1)) { error.value='invalid'; return; }
    const local = mode.value === 'local';
    const body = local ? {date:d.value.date,grade:row.value.grade.id,amount:row.value.local} : {date:d.value.date,rows:[{grade:row.value.grade.id,value:raw ? Number(raw) : null}]};
    if (await send(local ? '/shop-rates/local' : '/shop-rates','PATCH',body,local?'localSaved':'dailySaved')) close(dialog.value);
}
const trr = key => tr('shopRates.'+key);
</script>
<template>
    <div class="workarea dashboard-overview-page shop-rate-page">
        <div class="crumb">{{ tr('navigation.workspace') }}</div>
        <div class="dashboard-page-heading">
            <div><h1>{{ trr('title') }}</h1><p>{{ trr('introNew') }}</p></div>
            <span class="dashboard-small-badge">{{ date }} · {{ trr('timezone') }}</span>
        </div>
        <p v-if="notice" class="shop-rate-success" role="status">{{ trr(notice) }}</p>
        <section class="shop-rate-card" aria-labelledby="daily-rate-title">
            <header class="shop-rate-card-head"><h2 id="daily-rate-title">{{ trr('today') }}</h2><p>{{ trr('unit') }}</p></header>
            <div class="shop-rate-table-wrap" role="region" :aria-label="trr('today')" tabindex="0">
                <table class="shop-rate-table shop-rate-today">
                    <thead><tr><th scope="col">{{ trr('purity') }}</th><th scope="col">{{ trr('shop') }}</th><th scope="col">{{ trr('local') }}</th><th scope="col">{{ trr('manual') }}</th></tr></thead>
                    <tbody>
                        <tr v-for="r in d.rows" :key="r.grade.id">
                            <th scope="row"><strong class="shop-rate-grade">{{ name(r.grade) }}</strong><small>{{ trr(r.builtIn?'builtIn':'custom') }}</small></th>
                            <td :data-label="trr('shop')"><strong class="shop-rate-amount">{{ rate(r)?.amount == null ? trr('noneToday') : money(rate(r).amount) }}</strong><span class="shop-rate-status" :class="'is-'+(rate(r)?.source || 'missing')">{{ trr('status.'+(rate(r)?.source || 'missing')) }}</span></td>
                            <td :data-label="trr('local')"><div class="shop-rate-local">
                                <strong v-if="r.local != null">{{ money(r.local) }}</strong><span v-else>{{ trr(r.builtIn?'localUnavailable':'localUnsupported') }}</span>
                                <span v-if="r.followsLocal" class="shop-rate-status is-setlive">{{ trr('usingLocal') }}</span>
                                <button v-else-if="role!=='staff' && r.local != null" class="shop-rate-primary" type="button" @click="open(r,'local')">{{ trr('useLocal') }}</button>
                            </div></td>
                            <td class="shop-rate-manual-cell"><button v-if="role!=='staff'" class="shop-rate-secondary" type="button" @click="open(r,'manual')">{{ trr(r.shop == null?'setManual':'editManual') }}</button><span v-else>{{tr('team.readOnly')}}</span></td>
                        </tr>
                        <tr v-if="!d.rows.length"><td colspan="4">{{ trr('noActive') }}</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="shop-rate-card-note">{{ trr('resets') }}</p>
        </section>
        <section class="shop-rate-card shop-rate-manage">
            <div><h2>{{ trr('manage') }}</h2><p>{{ trr('defaultsHelp') }}</p><p>{{ trr('customHelp') }}</p></div>
            <a v-if="role==='admin'" class="shop-rate-secondary" href="/shop-rates/purities">{{ trr('manage') }} <span aria-hidden="true">→</span></a>
        </section>
        <dialog ref="dialog" class="shop-rate-dialog" aria-labelledby="rate-dialog-title" @cancel="cancel">
            <form v-if="row" @submit.prevent="save">
                <header class="shop-rate-dialog-head">
                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="none"><path d="M3 19l6-7 4 3 7-10m-5 0h5v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    <h2 id="rate-dialog-title">{{ trr(mode === 'local'?'confirmTitle':'manualTitle').replace('{purity}',name(row.grade)) }}</h2>
                </header>
                <template v-if="mode==='local'">
                    <div class="shop-rate-highlight"><small>{{ trr('currentLocal') }}</small><strong>{{ money(row.local) }} {{ trr('unit') }}</strong></div>
                    <div class="shop-rate-copy-block"><p>{{ trr('followToday') }}</p><p>{{ trr('resets') }}</p><p>{{ trr('override') }}</p></div>
                    <p v-if="row.shop != null" class="shop-rate-quiet">{{ trr('replaces').replace('{rate}',money(row.shop)+' '+trr('unit')) }}</p>
                </template>
                <template v-else>
                    <label for="shop-manual-rate">{{ trr('shop') }} ({{ trr('unit') }})</label>
                    <input id="shop-manual-rate" v-model="value" inputmode="numeric" maxlength="24">
                    <p class="shop-rate-quiet">{{ trr('manualHelp') }}</p>
                </template>
                <p v-if="error" role="alert" class="shop-rate-error">{{ trr(error) }}</p>
                <div class="shop-rate-dialog-actions">
                    <a v-if="conflict" class="shop-rate-secondary" href="/shop-rates">{{ trr('reload') }}</a>
                    <button type="button" class="shop-rate-secondary" :disabled="pending" @click="close(dialog)">{{ tr('shopProfile.cancel') }}</button>
                    <button class="shop-rate-primary" :disabled="pending || conflict" type="submit">{{ trr(pending?'saving':mode==='local'?'useLocal':'save') }}</button>
                </div>
            </form>
        </dialog>
    </div>
</template>
