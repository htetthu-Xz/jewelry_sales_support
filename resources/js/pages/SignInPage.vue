<script setup>
import { inject } from 'vue';
const { tr } = inject('locale');
import { computed, ref } from 'vue';
import PasswordField from '../components/PasswordField.vue';
const props = defineProps({ token: String, previousEmail: String, error: String });
const email = ref(props.previousEmail);
const busy = ref(false);
const message = computed(() => props.error === 'throttled'
    ? tr('Too many attempts. Wait a minute and try again.', 'အကြိမ်များလွန်းပါသည်။ တစ်မိနစ်စောင့်ပြီး ထပ်ကြိုးစားပါ။')
    : tr('Unable to sign in with those details.', 'ဤအချက်အလက်များဖြင့် အကောင့်ဝင်၍ မရပါ။'));
</script>

<template>
<section class="signin-wrap" id="signin" aria-labelledby="signin-title">
<div class="intro">
<div class="brand">
<div class="brand-mark" aria-hidden="true">J</div>
<div>
<div class="brand-name" >{{ tr('Jewelry Sales Supporting System', 'လက်ဝတ်ရတနာ အရောင်းစီမံစနစ်') }}</div>
<div class="brand-caption" >{{ tr('Shop workspace', 'ဆိုင်လုပ်ငန်းခွင်') }}</div>
</div>
</div>
<div class="intro-copy">
<div class="eyebrow" >{{ tr('SHOP ADMINISTRATION', 'ဆိုင်စီမံခန့်ခွဲမှု') }}</div>
<h1 >{{ tr('A clear place to manage your shop.', 'ဆိုင်လုပ်ငန်းများကို စနစ်တကျ စီမံရန်။') }}</h1>
<p >{{ tr('Sign in to continue to your shop workspace.', 'ဆိုင်လုပ်ငန်းခွင်သို့ ဆက်လက်ဝင်ရောက်ရန် အကောင့်ဝင်ပါ။') }}</p>
</div>
<div class="intro-foot" >{{ tr('For authorized shop staff', 'ဆိုင်ဝန်ထမ်းများအတွက်သာ') }}</div>
</div>
<div class="form-pane">
<form class="form-card" method="post" action="/login" @submit="busy = true">
<input type="hidden" name="_token" :value="token">
<h2 id="signin-title" >{{ tr('Sign in', 'အကောင့်ဝင်ရန်') }}</h2>
<p class="form-sub" >{{ tr('Enter your account details to continue.', 'ဆက်လက်ရန် သင့်အကောင့်အချက်အလက်များကို ဖြည့်ပါ။') }}</p>
<div class="error-box" v-if="error" role="alert">
<span class="error-icon" aria-hidden="true">!</span>
<span >{{ message }}</span>
</div>
<div class="field">
<label for="email" >{{ tr('Email address', 'အီးမေးလ်လိပ်စာ') }}</label>
<div class="input-wrap">
<input id="email" name="email" type="email" autocomplete="username" placeholder="name@shop.com" v-model="email" required maxlength="255">
</div>
</div>
<PasswordField />
<button class="primary" type="submit" :disabled="busy">{{ busy ? tr('Signing in…', 'အကောင့်ဝင်နေသည်…') : tr('Sign in', 'အကောင့်ဝင်ရန်') }}</button>
<p class="form-note" >{{ tr('Access is provided by your shop administrator.', 'ဝင်ရောက်ခွင့်ကို ဆိုင်စီမံသူထံမှ ရယူပါ။') }}</p>
</form>
</div>
</section>
</template>
