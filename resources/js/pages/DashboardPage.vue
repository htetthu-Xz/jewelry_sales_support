<script setup>
import { inject } from 'vue';
const { tr } = inject('locale');
</script>

<template>
<div class="workarea">
<div class="crumb" >{{ tr('Workspace', 'လုပ်ငန်းခွင်') }}</div>
<h1 id="dashboard-title" >{{ tr('Dashboard', 'ဒက်ရှ်ဘုတ်') }}</h1>
<p >{{ tr('Your shop workspace overview.', 'ဆိုင်လုပ်ငန်းခွင် အကျဉ်းချုပ်။') }}</p>
<div class="empty">
<div class="empty-inner">
<div class="empty-icon" aria-hidden="true">◇</div>
<h2 >{{ tr('Your workspace is ready', 'လုပ်ငန်းခွင် အသင့်ဖြစ်ပါပြီ') }}</h2>
<p >{{ tr('Shop information will appear here when it is available.', 'ဆိုင်အချက်အလက်များ ရရှိလာပါက ဤနေရာတွင် ပြသပါမည်။') }}</p>
</div>
</div>
</div>
</template>
