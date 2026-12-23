<script setup>
import { computed, inject, nextTick, ref } from 'vue';
const {ex,fulfilment,address,mode}=defineProps({ex:Object,fulfilment:String,address:String,mode:String});
const {language}=inject('locale');
const t=(en,my)=>language.value==='my'?my:en;
const decision=ref('reject'), closeReason=ref(''), closeFunds=ref(false), closeStock=ref(false);
const cancelReason=ref(''), cancelFunds=ref(false), cancelStock=ref(false);
const deliveryKind=ref(ex.canEditAddress?'address':'eta'), deliveryReason=ref(''), deliveryAddress=ref(address??''), eligible=ref(false), eta=ref('');
const newMethod=ref(fulfilment), newAddress=ref(address??''), changeReason=ref(''), changeFunds=ref(false), changeStock=ref(false), newEligible=ref(false);
const closeKind=computed(()=>ex.canCloseExpired?'payment_expired':ex.canFailDelivery?'delivery_failed':'unavailable');
const paymentReason=ref(''), paymentNoFunds=ref(false);
const cancelPending=computed(()=>ex.cancellation?.status==='pending');
const critical=computed(()=>mode==='critical');
const hasCritical=computed(()=>cancelPending.value||!!(ex.canFlagPayment&&ex.manualIssue));
const hasRoutine=computed(()=>!!((ex.cancellation&&!cancelPending.value)||(ex.canFlagPayment&&!ex.manualIssue)||ex.canUpdateEta||(ex.canReopen&&!cancelPending.value)||ex.canCloseUnavailable||ex.canCloseExpired||ex.canFailDelivery||ex.events.length));
const statusLabel=s=>t(s,({pending:'စစ်ဆေးရန်',approved:'အတည်ပြုပြီး',rejected:'ငြင်းပယ်ပြီး'})[s]??s);
const eventLabel=s=>t(s.replaceAll('_',' '),({payment_reconciled:'ငွေပေးချေမှု စစ်ဆေးပြီး',payment_issue:'ငွေပေးချေမှု ပြဿနာ',cancellation_approve:'ပယ်ဖျက်မှု အတည်ပြု',cancellation_reject:'ပယ်ဖျက်မှု ငြင်းပယ်',delivery_address:'ပို့ဆောင်ရမည့်လိပ်စာ ပြင်ဆင်',delivery_eta:'ပို့ဆောင်ချိန် ပြင်ဆင်',quote_reopen:'ဈေးနှုန်းအသစ် ပြင်ဆင်',payment_expired:'ငွေချေချိန် ကျော်လွန်',payment_closed:'ငွေချေချိန်ကျော်လွန်၍ ပိတ်သိမ်း',closed:'အော်ဒါ ပိတ်သိမ်း',delivery_failed:'ပို့ဆောင်မှု မအောင်မြင်',unavailable:'ပစ္စည်း မရနိုင်တော့ပါ',cancelled:'ပယ်ဖျက်ပြီး'})[s]??s.replaceAll('_',' '));

const selected=ref(''), actionMenu=ref(null), actionDialog=ref(null);
const options=computed(()=>[
    {key:'payment',show:ex.canFlagPayment&&!ex.manualIssue,label:t('Manual payment reconciliation','ငွေပေးချေမှု စစ်ဆေးဖြေရှင်းရန်')},
    {key:'delivery',show:ex.canUpdateEta,label:t('Update delivery','ပို့ဆောင်မှု ပြင်ဆင်ရန်')},
    {key:'reopen',show:ex.canReopen&&!cancelPending.value,label:t('Revise accepted order','လက်ခံထားသော အော်ဒါ ပြင်ဆင်ရန်')},
    {key:'close',show:ex.canCloseUnavailable||ex.canCloseExpired||ex.canFailDelivery,label:closeKind.value==='payment_expired'?t('Close expired unpaid order','ငွေချေချိန်ကျော် အော်ဒါပိတ်ရန်'):closeKind.value==='delivery_failed'?t('Record failed delivery and return','ပို့ဆောင်မရ၍ ပြန်လည်လက်ခံရန်'):t('Close unavailable request','ပစ္စည်းမရှိတော့သော အော်ဒါပိတ်ရန်'), danger:true},
    {key:'history',show:ex.events.length,label:t('Order change history','အော်ဒါ ပြောင်းလဲမှုမှတ်တမ်း')},
    {key:'cancellation',show:ex.cancellation&&!cancelPending.value,label:t('Cancellation request history','ဖျက်သိမ်းမှု တောင်းဆိုချက်မှတ်တမ်း')},
].filter(o=>o.show));
const chosenLabel=computed(()=>options.value.find(o=>o.key===selected.value)?.label??'');
async function choose(key){selected.value=key;if(actionMenu.value)actionMenu.value.open=false;await nextTick();actionDialog.value?.showModal();}
function dismiss(){actionDialog.value?.close()}
</script>
<template>

<div v-if="critical?hasCritical:hasRoutine" :class="critical?'aq-critical-exceptions':'aq-more-actions'">
    <details v-if="!critical" ref="actionMenu" class="aq-actions-menu" @keydown.esc="actionMenu.open=false">
        <summary class="aq-button">{{t('More actions','အခြားလုပ်ဆောင်ချက်များ')}} <span aria-hidden="true">▾</span></summary>
        <div class="aq-actions-dropdown">
            <button v-for="o in options" :key="o.key" type="button" :class="{danger:o.danger}" @click="choose(o.key)">{{o.label}}</button>
        </div>
    </details>
    <component :is="critical?'div':'dialog'" ref="actionDialog" :class="critical?'aq-critical-body':'shop-rate-dialog aq-action-dialog'" :aria-labelledby="critical?undefined:'aq-action-title'">
        <header v-if="!critical" class="shop-rate-dialog-head"><h2 id="aq-action-title">{{chosenLabel}}</h2></header>
    <section v-if="critical && cancelPending" class="dashboard-panel aq-summary aq-exception" aria-labelledby="cancel-review-title">
        <header><h2 id="cancel-review-title">{{t('Cancellation request','အော်ဒါပယ်ဖျက်ရန် တောင်းဆိုမှု')}}</h2><span class="aq-pill">{{statusLabel(ex.cancellation.status)}}</span></header>
        <p>{{ex.cancellation.reason}}</p>
        <p v-if="ex.cancellation.decision_reason" class="aq-note">{{ex.cancellation.decision_reason}}</p>
        <template v-if="cancelPending">
            <input type="hidden" form="exception-cancel" name="cancellation_id" :value="ex.cancellation.id">
            <label>{{t('Decision','ဆုံးဖြတ်ချက်')}}<select form="exception-cancel" name="decision" v-model="decision"><option value="reject">{{t('Reject request','ငြင်းပယ်ရန်')}}</option><option value="approve" :disabled="ex.paid||ex.paymentUnresolved">{{t('Approve cancellation','ပယ်ဖျက်မှု အတည်ပြုရန်')}}</option></select></label>
            <p v-if="ex.paymentUnresolved" class="aq-note">{{t('Resolve payment review before approving cancellation.','ငွေပေးချေမှုကို အရင် စစ်ဆေးဖြေရှင်းပါ။')}}</p>
            <p v-if="ex.paid" class="aq-note">{{t('Paid orders cannot be cancelled.','ငွေချေပြီးသော အော်ဒါများ ပယ်ဖျက်၍ မရပါ။')}}</p>
            <label>{{t('Decision reason','အကြောင်းရင်း')}}<textarea form="exception-cancel" name="reason" rows="3" v-model="cancelReason" maxlength="350"></textarea></label>
            <template v-if="decision==='approve' && ex.activeAcceptance">
                <label class="aq-cod"><input form="exception-cancel" type="checkbox" name="no_funds" value="1" v-model="cancelFunds">{{t('No funds received or unresolved transfer','ငွေလက်ခံရရှိမှုနှင့် စစ်ဆေးရန် ငွေလွှဲမှု မရှိပါ။')}}</label>
                <label class="aq-cod"><input form="exception-cancel" type="checkbox" name="stock_safe" value="1" v-model="cancelStock">{{t('All pieces are safely back at the shop','ပစ္စည်းအားလုံး ဆိုင်တွင် ရှိပါသည်။')}}</label>
            </template>
            <button type="submit" form="exception-cancel" class="aq-send aq-cod-submit" :disabled="!cancelReason.trim()||(decision==='approve'&&(ex.paid||ex.paymentUnresolved||(ex.activeAcceptance&&(!cancelFunds||!cancelStock))))">{{decision==='approve'?t('Approve cancellation','ပယ်ဖျက်မှု အတည်ပြုရန်'):t('Reject request','ငြင်းပယ်ရန်')}}</button>
        </template>
    </section>
    <section v-if="ex.canFlagPayment && (!!ex.manualIssue === critical) && (critical || selected==='payment')" class="dashboard-panel aq-summary aq-exception">
      <details :open="!critical || !!ex.manualIssue"><summary>{{t('Manual payment reconciliation','ငွေပေးချေမှု ထပ်မံစစ်ဆေးရန်')}}</summary>
      <p v-if="ex.manualIssue" class="aq-note">{{ex.manualIssue.reason}}</p>
      <p>{{t('Record a late or mismatched transfer for manual review. The pieces remain reserved; no sale or refund is recorded.','နောက်ကျသော သို့မဟုတ် မကိုက်ညီသော ငွေလွှဲမှုကို မှတ်တမ်းတင်ပါ။ ပစ္စည်းချန်ထားမည်။ အရောင်း သို့မဟုတ် ငွေပြန်အမ်းမှု မဖြစ်ပါ။')}}</p>
      <input type="hidden" form="exception-payment" name="decision" :value="ex.manualIssue?'resolve':'flag'">
      <label>{{t('Reason','အကြောင်းရင်း')}}<textarea form="exception-payment" name="reason" v-model="paymentReason" rows="2" maxlength="350"></textarea></label>
      <label v-if="ex.manualIssue" class="aq-cod"><input type="checkbox" form="exception-payment" name="no_funds" value="1" v-model="paymentNoFunds">{{t('No outstanding funds or unresolved transfer','လက်ကျန်ငွေ သို့မဟုတ် မဖြေရှင်းရသေးသော ငွေလွှဲမှု မရှိပါ။')}}</label>
      <button form="exception-payment" class="aq-send aq-cod-submit" :disabled="!paymentReason.trim()||(ex.manualIssue&&!paymentNoFunds)">{{ex.manualIssue?t('Resolve payment issue','ငွေပေးချေမှု ပြဿနာ ဖြေရှင်းပြီး'):t('Flag payment issue','ငွေပေးချေမှု ပြဿနာ မှတ်သားရန်')}}</button></details>
    </section>
    <section v-if="!critical && selected==='delivery' && ex.canUpdateEta" class="dashboard-panel aq-summary aq-exception">
        <details open><summary>{{t('Delivery exception','ပို့ဆောင်မှု ပြင်ဆင်ရန်')}}</summary>
        <p>{{t('The original deadline and accepted price do not change.','မူလသတ်မှတ်ချိန်နှင့် သဘောတူဈေးနှုန်း မပြောင်းလဲပါ။')}}</p>
        <label>{{t('Update','ပြင်ဆင်ရန်')}}<select v-model="deliveryKind" form="exception-delivery" name="kind"><option v-if="ex.canEditAddress" value="address">{{t('Correct local address','လိပ်စာ ပြင်ဆင်ရန်')}}</option><option value="eta">{{t('Revised delivery estimate','ပို့ဆောင်မည့်အချိန် အသစ်')}}</option></select></label>
        <template v-if="deliveryKind==='address'"><label>{{t('New address','လိပ်စာအသစ်')}}<textarea form="exception-delivery" name="address" v-model="deliveryAddress" maxlength="500" rows="2"></textarea></label>
        <label class="aq-cod"><input form="exception-delivery" type="checkbox" name="eligible" value="1" v-model="eligible">{{t('Verified same-city address','မြို့တွင်း လိပ်စာမှန်ကန်ပါသည်။')}}</label></template>
        <label v-else>{{t('Revised ETA (Yangon time)','ခန့်မှန်းပို့ဆောင်ချိန် (ရန်ကုန်)')}}<input form="exception-delivery" name="eta" v-model="eta" type="datetime-local"></label>
        <label>{{t('Reason','အကြောင်းရင်း')}}<textarea form="exception-delivery" name="reason" v-model="deliveryReason" rows="2" maxlength="350"></textarea></label>
        <button class="aq-send aq-cod-submit" form="exception-delivery" :disabled="!deliveryReason.trim()||(deliveryKind==='address'?(!eligible||!deliveryAddress.trim()):!eta)">{{t('Save delivery update','ပို့ဆောင်မှု ပြင်ဆင်ချက် သိမ်းရန်')}}</button>
    </details></section>
    <section v-if="!critical && selected==='reopen' && ex.canReopen && !cancelPending" class="dashboard-panel aq-summary aq-exception">
        <details open><summary>{{t('Revise accepted order','သဘောတူထားသော အော်ဒါ ပြင်ဆင်ရန်')}}</summary>
            <p>{{t('The old voucher becomes non-payable. The customer must accept a new quote.','ပြေစာဟောင်းဖြင့် ငွေချေ၍ မရတော့ပါ။ ဈေးနှုန်းအသစ်ကို အတည်ပြုရမည်။')}}</p>
            <label>{{t('Receiving method','လက်ခံမည့်နည်းလမ်း')}}<select form="exception-reopen" name="fulfilment" v-model="newMethod"><option value="pickup">{{t('Shop pickup','ဆိုင်တွင် လာယူမည်')}}</option><option value="cod">{{t('Local COD','မြို့တွင်း COD')}}</option></select></label>
            <template v-if="newMethod==='cod'"><label>{{t('Delivery address','ပို့ဆောင်ရမည့်လိပ်စာ')}}<textarea form="exception-reopen" name="address" v-model="newAddress" rows="2" maxlength="500"></textarea></label>
            <label class="aq-cod"><input type="checkbox" form="exception-reopen" name="eligible" value="1" v-model="newEligible">{{t('Verified same-city address','မြို့တွင်း လိပ်စာမှန်ကန်ပါသည်။')}}</label></template>
            <label>{{t('Reason for new quote','အကြောင်းရင်း')}}<textarea form="exception-reopen" name="reason" rows="2" v-model="changeReason" maxlength="350"></textarea></label>
            <label class="aq-cod"><input form="exception-reopen" type="checkbox" name="no_funds" value="1" v-model="changeFunds">{{t('No funds received or unresolved transfer','ငွေလက်ခံရရှိမှုနှင့် စစ်ဆေးရန် ငွေလွှဲမှု မရှိပါ။')}}</label>
            <label class="aq-cod"><input form="exception-reopen" type="checkbox" name="stock_safe" value="1" v-model="changeStock">{{t('All pieces are safe at the shop','ပစ္စည်းအားလုံး ဆိုင်တွင် ရှိပါသည်။')}}</label>
            <button form="exception-reopen" class="aq-send aq-cod-submit" :disabled="!changeReason.trim()||!changeFunds||!changeStock||(newMethod==='cod'&&(!newEligible||!newAddress.trim()))">{{t('Prepare new quote','ဈေးနှုန်းအသစ် ပြင်ဆင်ရန်')}}</button>
        </details>
    </section>
    <section v-if="!critical && selected==='close' && (ex.canCloseUnavailable||ex.canCloseExpired||ex.canFailDelivery)" class="dashboard-panel aq-summary aq-exception">
        <details open><summary>{{closeKind==='payment_expired'?t('Close expired unpaid order','ငွေချေချိန်ကျော် အော်ဒါပိတ်ရန်'):closeKind==='delivery_failed'?t('Record failed delivery and return','ပို့ဆောင်မအောင်မြင်မှု မှတ်တမ်းတင်ရန်'):t('Close unavailable request','ပစ္စည်းမရှိသော တောင်းဆိုမှု ပိတ်ရန်')}}</summary>
        <input type="hidden" form="exception-close" name="kind" :value="closeKind">
        <label>{{t('Reason for closure','ပိတ်ရမည့်အကြောင်းရင်း')}}<textarea form="exception-close" name="reason" v-model="closeReason" maxlength="350" rows="3"></textarea></label>
        <template v-if="ex.activeAcceptance">
            <label class="aq-cod"><input form="exception-close" type="checkbox" name="no_funds" value="1" v-model="closeFunds">{{t('No funds received or unresolved transfer','ငွေလက်ခံရရှိမှုနှင့် စစ်ဆေးရန် ငွေလွှဲမှု မရှိပါ။')}}</label>
            <label class="aq-cod"><input form="exception-close" type="checkbox" name="stock_safe" value="1" v-model="closeStock">{{t('All pieces are safely back at the shop','ပစ္စည်းအားလုံး ဆိုင်တွင် ရှိပါသည်။')}}</label>
        </template>
        <button type="submit" form="exception-close" class="aq-send aq-cod-submit" :disabled="!closeReason.trim()||(ex.activeAcceptance&&(!closeFunds||!closeStock))">{{t('Close order','အော်ဒါပိတ်ရန်')}}</button>
        </details>
    </section>
    <section v-if="!critical && selected==='history' && ex.events.length" class="dashboard-panel aq-summary aq-exception"><details open><summary>{{t('Order change history','အော်ဒါ ပြင်ဆင်မှုမှတ်တမ်း')}}</summary><div v-for="event in ex.events" :key="event.id" class="aq-note"><strong>{{eventLabel(event.kind)}}</strong><p>{{event.reason}}</p><p v-if="event.details.eta">{{new Date(event.details.eta).toLocaleString(language==='my'?'my-MM':'en-GB',{timeZone:'Asia/Yangon'})}} {{t('Yangon time','ရန်ကုန်ချိန်')}}</p><p v-if="event.details.address">{{event.details.address}}</p></div></details></section>
    <section v-if="!critical && selected==='cancellation' && ex.cancellation && !cancelPending" class="dashboard-panel aq-summary aq-exception">
        <details open><summary>{{t('Cancellation request','ပယ်ဖျက်ရန် တောင်းဆိုမှု')}} <span class="aq-pill">{{statusLabel(ex.cancellation.status)}}</span></summary>
        <p>{{ex.cancellation.reason}}</p><p v-if="ex.cancellation.decision_reason" class="aq-note">{{ex.cancellation.decision_reason}}</p></details>
    </section>
        <div v-if="!critical" class="shop-rate-dialog-actions"><button type="button" class="shop-rate-secondary" @click="dismiss">{{t('Close','ပိတ်ရန်')}}</button></div>
    </component>
</div>
</template>
