<script setup>
import { computed, ref, watch } from 'vue';

const { screen, token, email: previousEmail, error } = document.querySelector('#app').dataset;
const language = ref(localStorage.getItem('jewelry-language') === 'my' ? 'my' : 'en');
const email = ref(previousEmail);
const showPassword = ref(false);
const busy = ref(false);
const drawer = ref(false);
const tr = (english, myanmar) => language.value === 'my' ? myanmar : english;
const message = computed(() => error === 'throttled'
    ? tr('Too many attempts. Wait a minute and try again.', 'အကြိမ်များလွန်းပါသည်။ တစ်မိနစ်စောင့်ပြီး ထပ်ကြိုးစားပါ။')
    : tr('Unable to sign in with those details.', 'ဤအချက်အလက်များဖြင့် အကောင့်ဝင်၍ မရပါ။'));

watch(language, value => {
    document.documentElement.lang = value;
    localStorage.setItem('jewelry-language', value);
}, { immediate: true });
</script>

<template>
<div :class="{my: language === 'my'}" @keydown.esc="drawer = false">
    <div class="toolbar">
        <button class="control" type="button" lang="en" :aria-pressed="language === 'en'" @click="language = 'en'">English</button>
        <button class="control" type="button" lang="my" :aria-pressed="language === 'my'" @click="language = 'my'">မြန်မာ</button>
    </div>
<main class="stage" id="stage">
    <section class="signin-wrap" id="signin" aria-labelledby="signin-title" v-if="screen === 'signin'">
      <div class="intro">
        <div class="brand"><div class="brand-mark" aria-hidden="true">J</div><div><div class="brand-name" >{{ tr('Jewelry Sales Supporting System', 'လက်ဝတ်ရတနာ အရောင်းစီမံစနစ်') }}</div><div class="brand-caption" >{{ tr('Shop workspace', 'ဆိုင်လုပ်ငန်းခွင်') }}</div></div></div>
        <div class="intro-copy"><div class="eyebrow" >{{ tr('SHOP ADMINISTRATION', 'ဆိုင်စီမံခန့်ခွဲမှု') }}</div><h1 >{{ tr('A clear place to manage your shop.', 'ဆိုင်လုပ်ငန်းများကို စနစ်တကျ စီမံရန်။') }}</h1><p >{{ tr('Sign in to continue to your shop workspace.', 'ဆိုင်လုပ်ငန်းခွင်သို့ ဆက်လက်ဝင်ရောက်ရန် အကောင့်ဝင်ပါ။') }}</p></div>
        <div class="intro-foot" >{{ tr('For authorized shop staff', 'ဆိုင်ဝန်ထမ်းများအတွက်သာ') }}</div>
      </div>
      <div class="form-pane"><form class="form-card" method="post" action="/login" @submit="busy = true"><input type="hidden" name="_token" :value="token">
        <h2 id="signin-title" >{{ tr('Sign in', 'အကောင့်ဝင်ရန်') }}</h2><p class="form-sub" >{{ tr('Enter your account details to continue.', 'ဆက်လက်ရန် သင့်အကောင့်အချက်အလက်များကို ဖြည့်ပါ။') }}</p>
        <div class="error-box" v-if="error" role="alert"><span class="error-icon" aria-hidden="true">!</span><span >{{ message }}</span></div>
        <div class="field"><label for="email" >{{ tr('Email address', 'အီးမေးလ်လိပ်စာ') }}</label><div class="input-wrap"><input id="email" name="email" type="email" autocomplete="username" placeholder="name@shop.com" v-model="email" required maxlength="255"></div></div>
        <div class="field"><label for="password" >{{ tr('Password', 'စကားဝှက်') }}</label><div class="input-wrap"><input id="password" class="password-entry" name="password" :type="showPassword ? 'text' : 'password'" required maxlength="1024" autocomplete="current-password" placeholder="••••••••"><button class="show-pass" id="show-pass" type="button" :aria-pressed="showPassword" @click="showPassword = !showPassword">{{ showPassword ? tr('Hide', 'ဖျောက်ရန်') : tr('Show', 'ပြရန်') }}</button></div></div>
        <button class="primary" type="submit" :disabled="busy">{{ busy ? tr('Signing in…', 'အကောင့်ဝင်နေသည်…') : tr('Sign in', 'အကောင့်ဝင်ရန်') }}</button><p class="form-note" >{{ tr('Access is provided by your shop administrator.', 'ဝင်ရောက်ခွင့်ကို ဆိုင်စီမံသူထံမှ ရယူပါ။') }}</p>
      </form></div>
    </section>
    <section class="dashboard" id="dashboard" v-else aria-labelledby="dashboard-title">
      <header class="dash-header"><div class="dash-left"><button class="menu-btn" id="menu-btn" type="button" :aria-expanded="drawer" @click="drawer = !drawer" aria-controls="sidebar" >{{ tr('Menu', 'မီနူး') }}</button><div class="mini-brand" >{{ tr('Jewelry Sales Supporting System', 'လက်ဝတ်ရတနာ အရောင်းစီမံစနစ်') }}</div></div><details class="account"><summary :aria-label="tr('Shop administrator account', 'ဆိုင်စီမံသူ အကောင့်')"><span class="account-label" >{{ tr('Shop administrator', 'ဆိုင်စီမံသူ') }}</span><span class="avatar" aria-hidden="true">A</span></summary><form method="post" action="/logout"><input type="hidden" name="_token" :value="token"><button class="control" type="submit">{{ tr('Sign out', 'အကောင့်ထွက်ရန်') }}</button></form></details></header>
      <div class="dash-main"><nav class="sidebar" :class="{open: drawer}" id="sidebar" aria-label="Main navigation"><div class="nav-label" >{{ tr('Workspace', 'လုပ်ငန်းခွင်') }}</div><div class="nav-item active" aria-current="page"><span class="nav-glyph" aria-hidden="true">⌂</span><span >{{ tr('Dashboard', 'ဒက်ရှ်ဘုတ်') }}</span></div></nav><div class="mobile-backdrop" :class="{open: drawer}" @click="drawer = false"></div><div class="workarea"><div class="crumb" >{{ tr('Workspace', 'လုပ်ငန်းခွင်') }}</div><h1 id="dashboard-title" >{{ tr('Dashboard', 'ဒက်ရှ်ဘုတ်') }}</h1><p >{{ tr('Your shop workspace overview.', 'ဆိုင်လုပ်ငန်းခွင် အကျဉ်းချုပ်။') }}</p><div class="empty"><div class="empty-inner"><div class="empty-icon" aria-hidden="true">◇</div><h2 >{{ tr('Your workspace is ready', 'လုပ်ငန်းခွင် အသင့်ဖြစ်ပါပြီ') }}</h2><p >{{ tr('Shop information will appear here when it is available.', 'ဆိုင်အချက်အလက်များ ရရှိလာပါက ဤနေရာတွင် ပြသပါမည်။') }}</p></div></div></div></div>
    </section>
  </main>
</div>
</template>

