<script setup>
import {computed, inject, nextTick, ref} from 'vue';
import OrderFilterSelect from '../components/OrderFilterSelect.vue';
import '../../css/admin-orders.css';
import AdminOrderExceptions from '../components/AdminOrderExceptions.vue';
import {adminOrderErrors} from '../i18n/adminOrderErrors';
const {payload:p, token, errors}=defineProps({payload:Object, token:String, errors:Object});
const {language}=inject('locale');
const t=(en,my)=>language.value==='my'?my:en;
const orderErrors=computed(()=>adminOrderErrors(errors,language.value));
const codLabels={scheduled:['Delivery scheduled','ပို့ဆောင်ရန် စီစဉ်ပြီး'],dispatched:['Out for delivery','ပို့ဆောင်နေပါသည်'],overdue:['Delivery overdue','ပို့ဆောင်ချိန် ကျော်လွန်နေပါသည်'],delivered:['Delivered','ပို့ဆောင်ပြီးပါပြီ']};
const pickupLabels={stock_closed:['Pieces sold','အထည်ရောင်းပြီး'], cancelled:['Cancelled','ပယ်ဖျက်ပြီး'],closed:['Closed','ပိတ်ပြီး'],payment_closed:['Payment expired','ငွေချေချိန်ကျော်၍ ပိတ်ပြီး'],delivery_failed:['Delivery failed','ပို့ဆောင်မှု မအောင်မြင်'],cancellation_pending:['Cancellation requested','ပယ်ဖျက်ရန် တောင်းဆိုထားသည်'],accepted:['Awaiting payment','ငွေပေးချေရန်'],payment_review:['Checking payment','ငွေပေးချေမှု စစ်ဆေးရန်'],payment_expired:['Payment overdue','ငွေပေးချေချိန် ကျော်လွန်'],ready_pickup:['Ready for pickup','ဆိုင်တွင် လာယူနိုင်ပြီ'],collected:['Collected','ပစ္စည်းလက်ခံပြီး']};
const status=s=>pickupLabels[s]?t(...pickupLabels[s]):codLabels[s]?t(...codLabels[s]):s==='expired'?t('Quote expired','ဈေးနှုန်း သက်တမ်းကုန်'):s==='accepted'?t('Quote accepted','ဈေးနှုန်း လက်ခံပြီး'):s==='requested'?t('Awaiting quote','ဈေးနှုန်း စောင့်နေသည်'):s==='quoted'?t('Quote sent','ဈေးနှုန်း ပို့ပြီး'):s||t('All','အားလုံး');
const handover=s=>s==='cod'?t('Local delivery · COD','မြို့တွင်း ပို့ဆောင်မှု · COD'):t('Shop pickup','ဆိုင်တွင် လာယူမည်');
const count=computed(()=>Object.values(p.counts??{}).reduce((s,n)=>s+Number(n),0));
const group=p.group??'all';
const groupNames={all:['All','အားလုံး'],attention:['Needs attention','ဆောင်ရွက်ရန်'],progress:['In progress','လုပ်ဆောင်ဆဲ'],complete:['Completed','ပြီးစီး'],closed:['Closed','ပိတ်ပြီး']};
const groupOrder=['all','attention','progress','complete','closed'];
const groupLabel=g=>t(...groupNames[g]);
const groupCount=g=>g==='all'?count.value:(p.groups?.[g]??[]).reduce((n,s)=>n+Number(p.counts?.[s]??0),0);
const orderFilterForm=ref(null), filterStatus=ref(p.status??''), filterPeriod=ref(p.period??'');
const availableStatuses=computed(()=>group==='all'?Object.values(p.groups??{}).flat():(p.groups?.[group]??[]));
const statusOptions=computed(()=>[{value:'',label:t('All statuses','အခြေအနေအားလုံး')},...availableStatuses.value.map(s=>({value:s,label:status(s)}))]);
const periodOptions=computed(()=>[{value:'',label:t('Any date','ရက်အားလုံး')},{value:'today',label:t('Today','ယနေ့')},{value:'week',label:t('Last 7 days','နောက်ဆုံး ၇ ရက်')},{value:'month',label:t('Last 30 days','နောက်ဆုံး ၃၀ ရက်')}]);
const groupUrl=g=>{
 const params=new URLSearchParams({...(g!=='all'?{group:g}:{}),...(p.query?{q:p.query}:{}),...(p.period?{period:p.period}:{})});
 const query=params.toString();
 return '/admin/orders'+(query?'?'+query:'');
};
const hasListFilters=computed(()=>group!=='all'||!!p.status||!!p.query||!!p.period);
async function applyFilter(key,value){if(key==='status')filterStatus.value=value;else filterPeriod.value=value;await nextTick();orderFilterForm.value?.requestSubmit()}
const statusColor=s=>['collected','delivered'].includes(s)?'green':['payment_expired','overdue','delivery_failed'].includes(s)?'red':['expired','cancelled','closed','payment_closed','stock_closed'].includes(s)?'gray':'amber';
const workflow=s=>['collected','delivered'].includes(s)?'complete':['expired','cancelled','closed','payment_closed','stock_closed'].includes(s)?'closed':['requested','payment_review','payment_expired','overdue','cancellation_pending','delivery_failed'].includes(s)?'attention':'progress';
const statusDetail=s=>['collected','delivered','ready_pickup'].includes(s)?status(s)+' · '+t('Paid','ငွေချေပြီး'):['scheduled','dispatched','overdue','accepted','payment_expired'].includes(s)?status(s)+' · '+t('Unpaid','ငွေမချေရသေး'):status(s);
const detailState=computed(()=>p.exception?.cancellation?.status==='pending'?'cancellation_pending':p.status);


const format=n=>n==null?'—':BigInt(n).toLocaleString('en-US');
const charges=ref(Object.fromEntries((p.lines??[]).map(l=>{
 const old=p.oldLines?.find(o=>o.code===l.code), w=old?.wastage??l.defaultWastage;
 return [l.code,{pae:w==null?'':String(Math.floor(Number(w)/800)),yway:w==null?'':String(Number(w)%800/100),workmanship:String(old?.workmanship??l.defaultWorkmanship??'')}];
})));
const selectedCodes=ref((p.lines??[]).filter(l=>l.error==null).map(l=>l.code));
const revisionReason=ref('');
const hasRemoved=computed(()=>selectedCodes.value.length!==(p.lines??[]).length);
const discount=ref(String(p.oldDiscount??'0')), cod=ref(Boolean(p.oldCod)), sending=ref(false);
const prices=computed(()=>Object.fromEntries((p.lines??[]).map(l=>{
 if(!p.mayIssue)return [l.code,l];
 const c=charges.value[l.code];
 if(l.error || !/^(?:[0-9]|1[0-5])$/.test(c.pae) || !/^[0-7](?:\.[0-9]{1,2})?$/.test(c.yway) || !/^(?:0|[1-9][0-9]{0,8})$/.test(c.workmanship))return [l.code,{}];
 const [whole,decimal='']=c.yway.split('.');
 const weight=Number(c.pae)*800+Number(whole)*100+Number(decimal.padEnd(2,'0'));
 const wastage=(BigInt(weight)*BigInt(l.rate)+6400n)/12800n;
 return [l.code,{wastage,weight,workmanship:c.workmanship,total:BigInt(l.gold)+BigInt(l.gemstone)+wastage+BigInt(c.workmanship)}];
})));
// Seed the disclosure once; native toggling must not follow live validation.
const initiallyOpen = new Set((p.lines ?? []).filter(l => !l.error && prices.value[l.code].total == null).map(l => l.code));
const totals=computed(()=>{
 if(!p.mayIssue)return p.totals??{};
 const ls=Object.entries(prices.value).filter(([code])=>selectedCodes.value.includes(code)).map(([,value])=>value);
 if(!ls.length||ls.some(l=>l.total==null))return {};
 const subtotal=ls.reduce((s,l)=>s+l.total,0n);
 return /^(?:0|[1-9][0-9]{0,11})$/.test(discount.value)?{subtotal,total:subtotal-BigInt(discount.value),discount:discount.value}:{subtotal};
});
const cashDialog=ref(null);
const pickupDialog=ref(null), pickupAmount=ref(''), pickupDecision=ref('verify'), pickupReason=ref(''), noFunds=ref(false);
const isReview=computed(()=>p.pickup?.status==='payment_review'&&!p.pickup.manualIssue);
const amountValid=computed(()=>/^(0|[1-9][0-9]{0,29})$/.test(pickupAmount.value) && (isReview.value ? BigInt(pickupAmount.value)===BigInt(totals.value.total) : BigInt(pickupAmount.value)>=BigInt(totals.value.total)));
const merchant=computed(()=>{try{return JSON.parse(p.pickup?.attempt?.merchant_snapshot??'{}')}catch{return {}}});

const canSend=computed(()=>selectedCodes.value.length>0&&(!hasRemoved.value&&!p.revising||revisionReason.value.trim().length>0)&&p.verified&&p.eligible&&(p.fulfilment!=='cod'||cod.value)&&(totals.value.total??0n)>0n&&!sending.value);
const reason=s=>({stock:t('No longer available','အထည် မရရှိနိုင်တော့ပါ'),rate:t('Set today’s shop rate for this purity.', 'ဤရွှေရည်အတွက် ယနေ့ဆိုင်ဈေး သတ်မှတ်ပါ။'),composition:t('Inventory gold weight or gemstone value is missing.','အထည်စာရင်းတွင် ရွှေအလေးချိန် သို့မဟုတ် ကျောက်တန်ဖိုး မပြည့်စုံပါ။')}[s]);
</script>
<template>
<div class="workarea dashboard-overview-page aq">
 <div class="crumb">{{ t('Workspace','လုပ်ငန်းခွင်') }}</div>
 <div class="dashboard-page-heading"><div><h1>{{ p.reference?t('Review order','အော်ဒါ စစ်ဆေးရန်'):t('Orders','အော်ဒါများ') }}</h1>
 <p>{{ p.reference?t('Check the requested pieces and prepare an itemized quote.','အထည်များကို စစ်ပြီး တစ်ထည်ချင်း ဈေးနှုန်း ပြင်ဆင်ပါ။'):t('Review customer requests from the storefront and prepare quotes.','ဝယ်ယူသူများ၏ တောင်းဆိုချက်များကို စစ်ဆေးပြီး ဈေးနှုန်း ပြင်ဆင်ပါ။') }}</p></div></div>
 <section v-if="!p.reference" class="dashboard-panel aq-list">
  <div class="dashboard-panel-heading"><div><h2>{{ t('Order requests','အော်ဒါ တောင်းဆိုချက်များ') }}</h2><p>{{t('Newest first · Yangon time','အသစ်ဆုံးမှစ၍ · ရန်ကုန်စံတော်ချိန်')}}</p></div><span class="dashboard-small-badge">{{count}} {{t('orders','အော်ဒါ')}}</span></div>
  <nav class="aq-order-groups" :aria-label="t('Order groups','အော်ဒါအုပ်စုများ')">
    <a v-for="g in groupOrder" :key="g" :class="{selected:group===g}" :aria-current="group===g?'true':undefined" :href="groupUrl(g)" class="aq-group">
      <span v-if="g==='attention'" class="aq-group-dot" aria-hidden="true"></span><span>{{groupLabel(g)}}</span><b>{{groupCount(g)}}</b>
    </a>
  </nav>
  <form ref="orderFilterForm" method="get" action="/admin/orders" role="search" class="aq-order-filters">
    <input v-if="group!=='all'" type="hidden" name="group" :value="group">
    <input v-if="filterStatus" type="hidden" name="status" :value="filterStatus">
    <input v-if="filterPeriod" type="hidden" name="period" :value="filterPeriod">
    <label class="aq-filter-field"><span class="aq-filter-label">{{t('Search orders','အော်ဒါရှာရန်')}}</span><span class="aq-search-input"><svg aria-hidden="true" width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4 4"/></svg><input name="q" type="search" :value="p.query" maxlength="100" :placeholder="t('Order reference or customer','အော်ဒါနံပါတ် သို့မဟုတ် ဝယ်သူ')"></span></label>
    <OrderFilterSelect :label="t('Order status','အော်ဒါအခြေအနေ')" :model-value="filterStatus" :options="statusOptions" @update:model-value="applyFilter('status',$event)"/>
    <OrderFilterSelect :label="t('Order date','အော်ဒါရက်စွဲ')" :model-value="filterPeriod" :options="periodOptions" @update:model-value="applyFilter('period',$event)"/>
    <button type="submit" class="aq-filter-search">{{t('Search','ရှာဖွေ')}}</button>
  </form>
  <div class="aq-filter-result"><span>{{t('Showing '+p.orders.total+' '+(p.orders.total===1?'order':'orders'),'အော်ဒါ '+p.orders.total+' ခု ပြသထားသည်')}}</span><a v-if="hasListFilters" href="/admin/orders">{{t('Clear filters','စစ်ထုတ်မှု ရှင်းရန်')}}</a></div>
  <div class="dashboard-table-wrap"><table><thead><tr><th>{{t('Order','အော်ဒါ')}}</th><th>{{t('Customer','ဝယ်ယူသူ')}}</th><th>{{t('Requested pieces','တောင်းထားသော အထည်များ')}}</th><th>{{t('Receiving method','လက်ခံမည့်နည်းလမ်း')}}</th><th>{{t('Status','အခြေအနေ')}}</th><th></th></tr></thead>
    <tbody><tr v-for="o in p.orders.data" :key="o.reference"><td><b>{{o.reference}}</b><small>{{o.date}}</small></td><td>{{o.customer}}</td>
    <td>{{o.pieces[0]}}<template v-if="o.pieces.length>1"> + {{o.pieces.length-1}}</template><small>{{o.pieces.length}} {{t(o.pieces.length===1?'piece':'pieces','ထည်')}}</small></td>
    <td>{{handover(o.fulfilment)}}</td><td><div class="aq-workflow-status"><span class="aq-pill" :class="statusColor(o.status)">{{groupLabel(workflow(o.status))}}</span><small>{{statusDetail(o.status)}}</small></div></td>
    <td><a class="aq-button" :href="o.url">{{o.status==='requested'?t('Review order','အော်ဒါ စစ်ဆေးရန်'):t('View order','အော်ဒါ ကြည့်ရန်')}} →</a></td></tr>
    <tr v-if="!p.orders.data.length"><td colspan="6">{{t('No orders match.','ကိုက်ညီသော အော်ဒါ မရှိပါ။')}}</td></tr></tbody></table></div>
  <div class="aq-mobile-orders"><article v-for="o in p.orders.data" :key="o.reference" class="aq-order-card">
    <div class="aq-card-head"><div><div class="aq-card-reference">{{o.reference}}</div><small class="aq-card-date">{{o.date}}</small></div><div class="aq-workflow-status"><span class="aq-pill" :class="statusColor(o.status)">{{groupLabel(workflow(o.status))}}</span><small>{{statusDetail(o.status)}}</small></div></div>
    <span class="aq-card-customer">{{o.customer}}</span><div class="aq-card-piece">{{o.pieces[0]}}<template v-if="o.pieces.length>1"> + {{o.pieces.length-1}}</template><small>{{o.pieces.length}} {{t(o.pieces.length===1?'piece':'pieces','ထည်')}}</small></div>
    <div class="aq-card-foot"><span>{{handover(o.fulfilment)}}</span><a :href="o.url" class="aq-button">{{o.status==='requested'?t('Review order','အော်ဒါ စစ်ဆေးရန်'):t('View order','အော်ဒါ ကြည့်ရန်')}} →</a></div>
  </article><p v-if="!p.orders.data.length">{{t('No orders match.','ကိုက်ညီသော အော်ဒါ မရှိပါ။')}}</p></div>
  <footer v-if="p.orders.total" class="aq-pages"><span>{{p.orders.from}}–{{p.orders.to}} / {{p.orders.total}}</span>
    <a v-if="p.orders.prev_page_url" class="aq-button" :href="p.orders.prev_page_url">← {{t('Previous','ယခင်')}}</a>
    <a v-if="p.orders.next_page_url" class="aq-button" :href="p.orders.next_page_url">{{t('Next','နောက်တစ်ခု')}} →</a></footer>
 </section>
 <template v-else>
  <div class="aq-bar"><div><a class="aq-button" href="/admin/orders">← {{t('Back to Orders','အော်ဒါစာရင်းသို့ ပြန်ရန်')}}</a><strong>{{p.reference}}</strong></div>
   <div class="aq-detail-tools"><div class="aq-workflow-status"><span class="aq-pill" :class="statusColor(detailState)">{{groupLabel(workflow(detailState))}}</span><small>{{statusDetail(detailState)}}</small></div><AdminOrderExceptions v-if="p.exception" mode="routine" :ex="p.exception" :fulfilment="p.fulfilment" :address="p.address" /></div></div>
  <p v-for="message in orderErrors" :key="message" role="alert" class="aq-error">{{message}}</p>
  <form class="aq-grid aq-detail-grid" :class="{'aq-handover-layout':p.cod||p.pickup,'aq-critical-layout':p.exception?.cancellation?.status==='pending'||p.exception?.manualIssue}" method="post" :action="p.submitUrl" @submit="sending=true">
   <input type="hidden" name="_token" :value="token"><input type="hidden" name="pricing_key" :value="p.key">
   <input v-if="p.exception?.activeAcceptance" type="hidden" name="acceptance_id" :value="p.exception.activeAcceptance"><input type="hidden" name="version" :value="p.version"><input type="hidden" name="cod_confirmed" :value="cod?'1':'0'">
   <div class="aq-detail-left">
   <section class="dashboard-panel aq-detail-pieces">
    <div class="dashboard-panel-heading"><div><h2>{{t('Requested pieces','တောင်းထားသော အထည်များ')}}</h2><p>{{t('Gold value uses the shop rate for each piece’s purity.','ရွှေရည်အလိုက် ဆိုင်ဈေးဖြင့် ရွှေတန်ဖိုး တွက်ပါသည်။')}}</p></div><span class="dashboard-small-badge">{{p.lines.length}} {{t(p.lines.length===1?'piece':'pieces','ထည်')}}</span></div>
    <article class="aq-piece" v-for="(l,i) in p.lines" :key="l.code">
     <label v-if="p.mayIssue && (p.lines.length>1||p.revising)" class="aq-cod"><input type="checkbox" v-model="selectedCodes" :value="l.code" :disabled="!!l.error" /> {{t('Include in quote','ဈေးနှုန်းတွင် ထည့်မည်')}}</label>
     <div class="aq-item"><img v-if="l.photo" :src="l.photo" alt="" width="50" height="50"><span class="aq-photo" v-else>◇</span>
      <div><h3>{{l.name}}</h3><small>{{l.code}}</small></div><span v-if="p.mayIssue" class="aq-pill" :class="{green:l.available}">{{l.available?t('Available','ရရှိနိုင်'):t('Unavailable','မရရှိနိုင်')}}</span><span v-else-if="p.exception?.activeAcceptance && !p.exception.paid && (!p.pickup||p.pickup.stock==='reserved')" class="aq-pill green">{{t('Reserved','သီးသန့် သိမ်းထားသည်')}}</span></div>
     <dl class="aq-values"><div><dt>{{t('Gold value','ရွှေတန်ဖိုး')}}</dt><dd>{{format(l.gold)}}</dd></div><div><dt>{{t('Gemstone value','ကျောက်တန်ဖိုး')}}</dt><dd>{{format(l.gemstone)}}</dd></div>
     <div><dt>{{t('Workmanship','လက်ခ')}}</dt><dd>{{format(prices[l.code].workmanship)}}</dd></div><div><dt>{{t('Wastage','အလျော့တွက်')}}</dt><dd>{{format(prices[l.code].wastage)}}</dd></div></dl>
     <p v-if="p.mayIssue&&l.error" class="aq-error">{{reason(l.error)}} <a v-if="l.error==='rate'" href="/shop-rates">{{t('Shop Rates','ဆိုင်ဈေး')}}</a></p>
     <div class="aq-line"><details v-if="p.mayIssue" :open="initiallyOpen.has(l.code)"><summary>{{t('Edit charges','အခများ ပြင်ရန်')}}</summary>
      <div><label>{{t('Wastage (pae)','အလျော့တွက် (ပဲ)')}}<input v-model="charges[l.code].pae" maxlength="2" inputmode="numeric"></label>
      <label>{{t('Wastage (yway)','အလျော့တွက် (ရွေး)')}}<input v-model="charges[l.code].yway" maxlength="4" inputmode="decimal"></label>
      <label>{{t('Workmanship (MMK)','လက်ခ (ကျပ်)')}}<input v-model="charges[l.code].workmanship" maxlength="9" inputmode="numeric"></label></div></details>
      <span v-else>{{t('Piece total','အထည် စုစုပေါင်း')}}</span><b>{{format(prices[l.code].total)}} MMK</b></div>
     <template v-if="p.mayIssue&&selectedCodes.includes(l.code)"><input type="hidden" :name="'lines['+p.lines.filter(x=>selectedCodes.includes(x.code)).findIndex(x=>x.code===l.code)+'][code]'" :value="l.code"><input type="hidden" :name="'lines['+p.lines.filter(x=>selectedCodes.includes(x.code)).findIndex(x=>x.code===l.code)+'][wastage]'" :value="prices[l.code].weight"><input type="hidden" :name="'lines['+p.lines.filter(x=>selectedCodes.includes(x.code)).findIndex(x=>x.code===l.code)+'][workmanship]'" :value="charges[l.code].workmanship"></template>
    </article>
   </section>
    <div class="aq-detail-context">
    <section class="dashboard-panel aq-summary"><h2>{{t('Customer & handover','ဝယ်ယူသူနှင့် ပစ္စည်းလွှဲပြောင်းခြင်း')}}</h2>
     <dl><div><dt>{{t('Customer','ဝယ်ယူသူ')}}</dt><dd>{{p.customer}}</dd></div><div><dt>{{t('Phone','ဖုန်း')}}</dt><dd>{{p.phone}}</dd></div>
      <div><dt>{{t('Receiving method','လက်ခံမည့်နည်းလမ်း')}}</dt><dd>{{handover(p.fulfilment)}}</dd></div><div v-if="p.address"><dt>{{t('Delivery address','ပို့ရမည့်လိပ်စာ')}}</dt><dd>{{p.address}}, {{p.city}}</dd></div></dl>
     <label v-if="p.mayIssue&&p.fulfilment==='cod'&&p.eligible" class="aq-cod"><input v-model="cod" type="checkbox"> {{t('I checked this address is eligible for local COD.','ဤလိပ်စာကို မြို့တွင်း COD ပို့ဆောင်နိုင်ကြောင်း စစ်ပြီးပါပြီ။')}}</label>
     <p v-if="!p.eligible" class="aq-error">{{t('Address is not eligible for local COD.','ဤလိပ်စာကို မြို့တွင်း COD ပို့မရပါ။')}}</p>
     <p v-if="!p.verified" class="aq-error">{{t('The customer email is not verified.','ဝယ်ယူသူ၏ အီးမေးလ် အတည်မပြုရသေးပါ။')}}</p>
    </section>
    <section class="dashboard-panel aq-summary"><h2>{{t('Quote summary','ဈေးနှုန်း အနှစ်ချုပ်')}}</h2>
     <dl><div><dt>{{t('Pieces subtotal','အထည်တန်ဖိုး စုစုပေါင်း')}}</dt><dd>{{format(totals.subtotal)}} MMK</dd></div>
      <div><dt><label for="aq-discount">{{t('Discount','လျှော့ဈေး')}}</label></dt><dd><template v-if="p.mayIssue"><input id="aq-discount" v-model="discount" name="discount" inputmode="numeric" maxlength="12"> MMK</template><template v-else>{{format(totals.discount)}} MMK</template></dd></div></dl>
     <div class="aq-grand"><span>{{t('Quote total','နောက်ဆုံး ဈေးနှုန်း')}}</span><strong>{{format(totals.total)}} <small>MMK</small></strong></div>
     <p v-if="['requested','quoted'].includes(p.status) && !p.cod && !p.pickup" class="aq-note"><b>{{p.acceptedDue?(p.fulfilment==='cod'?t('Delivery due','ပို့ဆောင်ရမည့် နောက်ဆုံးအချိန်'):t('Payment due','ငွေချေရမည့် နောက်ဆုံးအချိန်'))+' '+p.acceptedDue:p.active?t('Valid until','သက်တမ်းကုန်မည့်အချိန်')+' '+p.expires:t('Valid for 3 hours after sending','ပို့ပြီး ၃ နာရီ သက်တမ်းရှိသည်')}}</b><br>{{p.acceptedDue?t('Reserved at the accepted quote price.','လက်ခံထားသော ဈေးနှုန်းအတိုင်း အထည်ချန်ထားပါသည်။'):p.fulfilment==='pickup'?t('Pickup stock is reserved only after a payment reference is submitted or cash is received.','ဆိုင်လာယူမည့် အထည်များကို ငွေလွှဲအမှတ်စဉ်တင်ခြင်း သို့မဟုတ် ငွေချေပြီးမှ ချန်ထားမည်။'):t('Stock is reserved only after the customer accepts.','ဝယ်ယူသူ လက်ခံမှ အထည်ချန်ပါမည်။')}}</p>
     <p v-if="(p.cod||p.pickup) && p.exception?.activeAcceptance && !p.exception.paid && (!p.pickup||p.pickup.stock==='reserved')" class="aq-note">{{t('Reserved at the accepted quote price.','လက်ခံထားသော ဈေးနှုန်းအတိုင်း ပစ္စည်းကို သိမ်းထားသည်။')}}</p>
     <p v-if="p.pickup && !p.exception.paid && p.pickup.stock!=='reserved'" class="aq-note">{{t('Price accepted; stock is not reserved until a reference is submitted or cash is received.','ဈေးနှုန်းအတည်ပြုပြီးဖြစ်သော်လည်း ငွေလွှဲအမှတ်စဉ်တင်ခြင်း သို့မဟုတ် ငွေချေခြင်းမပြုမီ အထည်ချန်မထားပါ။')}}</p>
     <a v-if="p.exception?.canRevise&&!p.revising" class="aq-button" :href="'?revise=1'">{{t('Revise quote','ဈေးနှုန်း ပြင်ဆင်ရန်')}}</a>
     <template v-if="p.mayIssue"><label v-if="hasRemoved||p.revising" class="aq-cod revision-reason">{{t('Reason for revision','ပြင်ဆင်ရသည့်အကြောင်းရင်း')}}<textarea name="revision_reason" v-model="revisionReason" maxlength="350" rows="3"></textarea></label><button class="aq-send" type="submit" :disabled="!canSend">{{sending?t('Sending…','ပို့နေသည်…'):t('Send quote','ဈေးနှုန်း ပို့ရန်')}} <span>→</span></button>
      <p>{{t('Appears in My Orders and notifies the customer via the bell and email.','My Orders တွင် ပြသပြီး အသိပေးချက်နှင့် အီးမေးလ်ဖြင့် အကြောင်းကြားပါမည်။')}}</p></template>
    </section>
    </div>
   </div>
   <div class="aq-detail-right" v-if="p.cod||p.pickup||p.exception">
    <AdminOrderExceptions v-if="p.exception" mode="critical" :ex="p.exception" :fulfilment="p.fulfilment" :address="p.address" />
    <section v-if="p.pickup" class="dashboard-panel aq-summary aq-delivery aq-pickup">
      <header><h2>{{t('Pickup payment','ဆိုင်တွင် လာယူရန် ငွေပေးချေမှု')}}</h2><span class="aq-pill" :class="{green:!!p.pickup.receipt}">{{status(p.status)}}</span></header>
      <template v-if="p.pickup.receipt">
        <p>{{p.status==='collected'?t('Paid and collected.','ငွေချေပြီး ပစ္စည်းလက်ခံပြီးပါပြီ။'):t('Paid. Awaiting collection at the shop.','ငွေချေပြီး ဆိုင်တွင် လာယူရန် အသင့်ဖြစ်ပါသည်။')}}</p>
        <div class="aq-cod-actions"><a class="aq-button" :href="p.pickup.receipt">{{t('View paid receipt','ငွေချေပြီး ပြေစာကြည့်ရန်')}}</a>
          <button v-if="p.status==='ready_pickup'" type="button" class="aq-send aq-cod-submit" @click="pickupDialog.showModal()">{{t('Mark as collected','ပစ္စည်းလက်ခံပြီး အတည်ပြုရန်')}}</button>
        </div>
      </template>
      <template v-else>
        <div class="aq-cod-facts"><div>{{t('Payment due','ငွေချေရမည့်အချိန်')}}<strong>{{p.acceptedDue}}</strong></div><div>{{t('Amount due','ငွေပမာဏ')}}<strong>{{format(totals.total)}} MMK</strong></div></div>
        <p v-if="p.pickup.manualIssue" class="aq-note">{{t('Payment requires manual reconciliation.','ငွေပေးချေမှု ထပ်မံစစ်ဆေးရန် လိုပါသည်။')}}</p>
        <template v-else-if="isReview">
          <dl><div><dt>{{t('Payment method','ငွေပေးချေနည်း')}}</dt><dd>{{p.pickup.attempt.method==='wavepay'?'WavePay':'KBZPay'}}</dd></div><div><dt>{{t('Reference','ငွေလွှဲအမှတ်စဉ်')}}</dt><dd>{{p.pickup.attempt.reference}}</dd></div><div><dt>{{t('Merchant account','ငွေလက်ခံအကောင့်')}}</dt><dd>{{merchant.name}} · {{merchant.number}}</dd></div></dl>
          <p v-if="p.pickup.attempt.reason" class="aq-note">{{p.pickup.attempt.reason}}</p>
          <input type="hidden" name="attempt_id" :value="p.pickup.attempt.id">
          <label>{{t('Review decision','စစ်ဆေးမှု ဆုံးဖြတ်ချက်')}}<select v-model="pickupDecision" name="decision"><option value="verify">{{t('Verify full payment','ငွေချေမှု အတည်ပြုရန်')}}</option><option value="reject">{{t('Reject — no funds received','ငွေမရရှိသဖြင့် ငြင်းပယ်ရန်')}}</option><option value="unresolved">{{t('Flag for reconciliation','ထပ်မံစစ်ဆေးရန် မှတ်သားရန်')}}</option></select></label>
          <label v-if="pickupDecision==='verify'">{{t('Verified merchant amount (MMK)','စစ်ဆေးပြီး ငွေပမာဏ (ကျပ်)')}}<input v-model="pickupAmount" name="amount" inputmode="numeric" maxlength="30"></label>
          <template v-else>
            <label>{{t('Reason','အကြောင်းရင်း')}}<textarea v-model="pickupReason" name="reason" maxlength="350" rows="3"></textarea></label>
            <label v-if="pickupDecision==='reject'" class="aq-cod"><input v-model="noFunds" type="checkbox" name="no_funds" value="1"> {{t('I checked that no funds were received.','ငွေမရရှိကြောင်း စစ်ဆေးပြီးပါပြီ။')}}</label>
          </template>
          <button type="button" class="aq-send aq-cod-submit" :disabled="sending || (pickupDecision==='verify'?!amountValid:!pickupReason.trim()||(pickupDecision==='reject'&&!noFunds))" @click="pickupDialog.showModal()">{{t('Review payment','ငွေပေးချေမှု စစ်ဆေးရန်')}}</button>
          <p>{{t('Verify against the merchant record. A reference is not proof of payment.','အမှန်တကယ် လက်ခံရရှိသောငွေကို စစ်ဆေးပါ။ အမှတ်စဉ်သည် ငွေလက်ခံရရှိကြောင်း အထောက်အထား မဟုတ်ပါ။')}}</p>
        </template>
        <p v-else-if="p.status==='accepted' && !['available','reserved'].includes(p.pickup.stock)" class="aq-note">{{t('Pieces are unavailable for payment. Do not collect cash.','အထည်များအတွက် ငွေချေ၍မရပါ။ ငွေမယူပါနှင့်။')}}</p>
        <template v-else-if="p.status==='accepted'">
          <p>{{t('Cash at the shop: record only after full cash and handover.','ဆိုင်တွင် ငွေသားအပြည့် လက်ခံ၍ ပစ္စည်းပေးပြီးမှ မှတ်တမ်းတင်ပါ။')}}</p>
          <label>{{t('Cash received (MMK)','လက်ခံငွေ (ကျပ်)')}}<input v-model="pickupAmount" name="amount" inputmode="numeric" maxlength="30"></label>
          <button type="button" class="aq-send aq-cod-submit" :disabled="!amountValid||sending" @click="pickupDialog.showModal()">{{t('Confirm cash & collection','ငွေသားနှင့် ပစ္စည်းလက်ခံမှု အတည်ပြုရန်')}}</button>
        </template>
        <p v-else class="aq-note">{{t('Payment deadline passed. The pieces remain reserved until reviewed.','ငွေချေချိန် ကျော်လွန်နေပါသည်။ စစ်ဆေးပြီးမှ ပစ္စည်းပြန်လွှတ်နိုင်ပါမည်။')}}</p>
      </template>
      <dialog ref="pickupDialog" class="shop-rate-dialog" aria-labelledby="pickup-confirm-title">
        <header class="shop-rate-dialog-head"><h2 id="pickup-confirm-title">{{t('Confirm action','အတည်ပြုရန်')}}</h2></header>
        <div v-if="!p.pickup.receipt && (!isReview || pickupDecision==='verify')" class="shop-rate-highlight">
          <small>{{t('Amount due','ပေးချေရမည့် ငွေပမာဏ')}}</small><strong>{{format(totals.total)}} MMK</strong>
          <small>{{t('Amount received','လက်ခံငွေ')}}</small><strong>{{amountValid ? format(pickupAmount) : '-'}} MMK</strong>
        </div>
        <div class="shop-rate-copy-block"><p>{{p.pickup.receipt?t('Confirm that the customer collected every piece.','ဖောက်သည် ပစ္စည်းအားလုံး လက်ခံပြီးကြောင်း အတည်ပြုပါ။'):isReview?(pickupDecision==='verify'?t('Confirm that the full amount was received in the merchant account.','အကောင့်တွင် ငွေအပြည့် လက်ခံရရှိကြောင်း အတည်ပြုပါ။'):t('Save this payment review decision?','ငွေပေးချေမှု စစ်ဆေးချက် သိမ်းမည်လား။')):t('Confirm full cash received and all pieces handed over.','ငွေသားအပြည့်ရရှိ၍ ပစ္စည်းအားလုံး ပေးပြီးကြောင်း အတည်ပြုပါ။')}}</p></div>
        <div class="shop-rate-dialog-actions"><button type="button" autofocus class="shop-rate-secondary" @click="pickupDialog.close()">{{t('Cancel','မလုပ်တော့ပါ')}}</button><button type="submit" class="shop-rate-primary" :disabled="sending" :formaction="p.pickup.receipt?p.pickup.collect:isReview?p.pickup.review:p.pickup.cash">{{t('Confirm','အတည်ပြုရန်')}}</button></div>
      </dialog>
    </section>
    <section v-if="p.cod" class="dashboard-panel aq-summary aq-delivery">
     <header><h2>{{t('COD delivery','အိမ်အရောက် ငွေချေစနစ်')}}</h2><span class="aq-pill" :class="{green:p.cod.receipt}">{{status(p.status)}}</span></header>
     <div class="aq-cod-facts">
      <div>{{t('Deliver by','ပို့ရမည့်အချိန်')}}<strong>{{p.acceptedDue}}</strong></div>
      <div>{{p.cod.receipt?t('Cash received','လက်ခံရရှိငွေ'):t('Cash to collect','ကောက်ခံရမည့်ငွေ')}}<strong>{{format(totals.total)}} MMK</strong></div>
     </div>
     <p v-if="p.cod.overdue" class="aq-error">{{t('Delivery is overdue. The pieces stay reserved.','ပို့ဆောင်ချိန် ကျော်လွန်နေပါသည်။ အထည်များကို ဆက်လက်ချန်ထားပါမည်။')}}</p>
     <template v-if="!p.cod.receipt">
      <p>{{p.cod.dispatched?t('Confirm only after handing over the jewellery and receiving full cash.','အထည်လွှဲပေးပြီး ငွေအပြည့်ရရှိမှသာ အတည်ပြုပါ။'):t('Print the slip to send with the jewellery. The customer pays cash at handover.','အထည်နှင့်အတူ ပေးရန် စာရွက်ထုတ်ပါ။ လွှဲပြောင်းချိန်တွင် ငွေသားကောက်ခံပါမည်။')}}</p>
      <div class="aq-cod-actions">
       <a :href="p.cod.slip + (language === 'my' ? '?lang=my' : '')" target="_blank" rel="noopener" class="aq-print-link">
        <svg aria-hidden="true" width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M6 9V3h12v6M6 18H3V9h18v9h-3M6 14h12v7H6z"/></svg>
        {{t('Print delivery slip','ပို့ဆောင်စာရွက် ထုတ်ရန်')}}
       </a>
       <input v-if="p.cod.dispatched" type="hidden" name="amount" :value="totals.total">
       <button v-if="p.cod.dispatched" class="aq-send aq-cod-submit" type="button" :disabled="sending" @click="cashDialog.showModal()">
        {{t('Confirm delivery & cash received','အထည်လွှဲပြီး ငွေရရှိကြောင်း အတည်ပြုရန်')}}
       </button>
       <button v-else class="aq-send aq-cod-submit" type="submit" :disabled="sending" :formaction="p.cod.dispatch">
        {{t('Mark as dispatched','ပို့ဆောင်နေပြီဟု သတ်မှတ်ရန်')}}
       </button>
       <dialog v-if="p.cod.dispatched" ref="cashDialog" class="shop-rate-dialog" aria-labelledby="cod-confirm-title" aria-describedby="cod-confirm-copy" @cancel="sending && $event.preventDefault()">
        <header class="shop-rate-dialog-head"><h2 id="cod-confirm-title">{{t('Confirm COD payment','COD ငွေပေးချေမှု အတည်ပြုရန်')}}</h2></header>
        <div class="shop-rate-highlight">
         <small>{{t('Full cash received','လက်ခံရရှိသည့် ငွေသားအပြည့်')}}</small>
         <strong>{{format(totals.total)}} MMK</strong>
        </div>
        <div class="shop-rate-copy-block"><p id="cod-confirm-copy">{{t('Confirm only if all pieces were handed over and this full amount was received. This records the sale and issues the paid receipt.','အထည်အားလုံး လွှဲပေးပြီး ဤငွေပမာဏ အပြည့်အဝရရှိမှသာ အတည်ပြုပါ။ အရောင်းမှတ်တမ်းနှင့် ငွေချေပြေစာ ထုတ်ပေးပါမည်။')}}</p></div>
        <div class="shop-rate-dialog-actions">
         <button type="button" autofocus class="shop-rate-secondary" :disabled="sending" @click="cashDialog.close()">{{t('Cancel','မလုပ်တော့ပါ')}}</button>
         <button type="submit" class="shop-rate-primary" :disabled="sending" :formaction="p.cod.complete">{{t('Confirm payment','ငွေချေမှု အတည်ပြုရန်')}}</button>
        </div>
       </dialog>
       <p>{{p.cod.dispatched?t('Confirmation records the sale, marks the pieces Sold, and issues the PAID receipt.','အတည်ပြုပါက အရောင်းစာရင်းသွင်းပြီး ငွေချေပြေစာ ထုတ်ပေးပါမည်။'):t('Dispatch does not record a sale or a payment.','ပို့ဆောင်ရန် ထွက်ခွာခြင်းဖြင့် အရောင်းနှင့် ငွေပေးချေမှုကို မမှတ်တမ်းတင်ပါ။')}}</p>
      </div>
     </template>
     <template v-else>
      <p>{{t('Delivered and paid. The receipt is in Sales History and My Orders.','အထည်လွှဲပြီး ငွေချေပြီးပါပြီ။ ပြေစာကို အရောင်းမှတ်တမ်းနှင့် My Orders တွင် ကြည့်နိုင်ပါသည်။')}}</p>
      <div class="aq-cod-actions"><a class="aq-button" :href="p.cod.receipt">{{t('View paid receipt','ငွေချေပြေစာ ကြည့်ရန်')}}</a></div>
     </template>
    </section>


   </div>
  </form>
  <template v-if="p.exception">
   <form id="exception-cancel" method="post" :action="p.exception.cancelUrl"><input type="hidden" name="_token" :value="token"></form>
   <form id="exception-close" method="post" :action="p.exception.closeUrl"><input type="hidden" name="_token" :value="token"><input v-if="p.exception.activeAcceptance" type="hidden" name="acceptance_id" :value="p.exception.activeAcceptance"></form>
   <form id="exception-delivery" method="post" :action="p.exception.deliveryUrl"><input type="hidden" name="_token" :value="token"><input v-if="p.exception.activeAcceptance" type="hidden" name="acceptance_id" :value="p.exception.activeAcceptance"></form>
   <form id="exception-reopen" method="post" :action="p.exception.reopenUrl"><input type="hidden" name="_token" :value="token"><input v-if="p.exception.activeAcceptance" type="hidden" name="acceptance_id" :value="p.exception.activeAcceptance"></form>
   <form id="exception-payment" method="post" :action="p.exception.paymentIssueUrl"><input type="hidden" name="_token" :value="token"><input v-if="p.exception.activeAcceptance" type="hidden" name="acceptance_id" :value="p.exception.activeAcceptance"></form>
  </template>
 </template>
</div>
</template>
