<script setup>
import {computed} from 'vue';
import group1 from './nawarat-gems-1.json';
import group2 from './nawarat-gems-2.json';
import group3 from './nawarat-gems-3.json';
import './nawarat.css';
const props=defineProps({selected:String,lang:{type:String,default:'en'}});
const gems=[...group1,...group2,...group3];
const t=(en,my)=>props.lang==='my'?my:en;
const gem=computed(()=>gems.find(g=>g.slug===props.selected));
const index=computed(()=>gems.indexOf(gem.value));
const link=(slug='')=>'/nine-gems'+(slug?'/'+slug:'')+'?lang='+props.lang;
const orbit=gems.slice(1).map((g,i)=>({g,x:50+37*Math.cos((-90+i*45)*Math.PI/180),y:50+37*Math.sin((-90+i*45)*Math.PI/180)}));
const dust=Array.from({length:24},(_,i)=>({left:((i*131.3)%100)+'%',top:((i*73.1)%100)+'%','--delay':-(i%7)+'s'}));
</script>
<template>
<section class="nawarat" :class="{'nawarat-detail':gem}">
 <template v-if="!gem">
  <section class="nawarat-hero">
   <div class="nawarat-dust" aria-hidden="true"><i v-for="(d,i) in dust" :key="i" :style="d"></i></div>
   <div class="nawarat-hero-text">
    <p class="nawarat-kicker">{{t('Myanmar’s treasured tradition','မြန်မာ့ ရိုးရာအမွေအနှစ်')}}</p>
    <h1>{{t('Nawarat','နဝရတ်')}}<br><em>{{t('The Nine Gems','ကိုးပါး')}}</em></h1>
    <p class="nawarat-lead">{{t('Nine remarkable treasures, each with its own beauty, story and traditional meaning. Discover the gems cherished in Myanmar’s heritage.','မြန်မာ့ ရိုးရာအမွေအနှစ်တွင် တန်ဖိုးထားခဲ့ကြသော ရတနာကိုးပါး၏ အလှအပ၊ ထူးခြားချက်နှင့် ရိုးရာအဓိပ္ပာယ်များကို လေ့လာလိုက်ပါ။')}}</p>
    <a href="#nawarat-guide" class="nawarat-button">{{t('Discover the nine gems','ရတနာကိုးပါး လေ့လာရန်')}} <span aria-hidden="true">↓</span></a>
    <small>{{t('Gemstone images are generated illustrations.','ကျောက်မျက်ပုံများသည် ဖန်တီးထားသော သရုပ်ဖော်ပုံများ ဖြစ်ပါသည်။')}}</small>
   </div>
   <div class="nawarat-orbit" aria-hidden="true">
    <div class="nawarat-orbit-ring"></div><div class="nawarat-orbit-ring inner"></div>
    <img :src="gems[0].image" class="nawarat-orbit-ruby" alt="">
    <div v-for="o in orbit" :key="o.g.slug" class="nawarat-orbit-node" :style="{left:o.x+'%',top:o.y+'%'}">
       <img :src="o.g.image" alt=""><span>{{o.g.name[lang]}}</span>
    </div>
   </div>
  </section>
  <section id="nawarat-guide" class="nawarat-guide">
   <div class="nawarat-section-title"><p class="nawarat-kicker">{{t('A guide to the stones','ရတနာများ အကြောင်း')}}</p><h2>{{t('The nine treasures','ရတနာကိုးပါး')}}</h2><p>{{t('Explore each gem and the meaning it carries in tradition.','ကျောက်မျက်တစ်ခုစီ၏ ထူးခြားချက်နှင့် ရိုးရာအဓိပ္ပာယ်ကို လေ့လာပါ။')}}</p></div>
   <div class="nawarat-grid">
    <a v-for="(g,i) in gems" :key="g.slug" :href="link(g.slug)" class="nawarat-card">
     <div class="nawarat-card-image"><span>{{String(i+1).padStart(2,'0')}}</span><img :src="g.image" :alt="g.name[lang]" width="418" height="418" loading="lazy"></div>
     <div class="nawarat-card-text"><p class="nawarat-card-name">{{g.name.my}} <span>{{g.name.en}}</span></p><h3>{{g.meaning[lang]}}</h3><span class="nawarat-read">{{t('Discover the gem','အကြောင်းအရာ ဖတ်ရန်')}} <b aria-hidden="true">↗</b></span></div>
    </a>
   </div>
   <div class="nawarat-belief-note"><span aria-hidden="true">◇</span><p>{{t('Traditional meanings are cultural beliefs, not scientifically established or guaranteed benefits. Images are generated for education, not verified shop inventory.','ရိုးရာအဓိပ္ပာယ်များသည် ယဉ်ကျေးမှုယုံကြည်ချက်များသာ ဖြစ်ပါသည်။ သိပ္ပံနည်းကျ အတည်ပြုထားသော အကျိုးကျေးဇူးများ မဟုတ်ပါ။ ပုံများသည် ပညာပေး သရုပ်ဖော်ပုံများဖြစ်ပြီး ဆိုင်ရှိပစ္စည်းအစစ်များ မဟုတ်ပါ။')}}</p></div>
  </section>
 </template>
 <template v-else>
  <section class="nawarat-detail-inner">
   <form class="nawarat-back" action="/nine-gems" method="get"><input type="hidden" name="lang" :value="lang"><button type="submit" class="nawarat-button">← {{t('Back to Nine Gems','နဝရတ်ကိုးပါးသို့ ပြန်ရန်')}}</button></form>
   <div class="nawarat-detail-grid">
    <figure class="nawarat-detail-image"><img :src="gem.image" :alt="gem.name[lang]" width="418" height="418"><figcaption>{{t('Generated gemstone illustration','ဖန်တီးထားသော ကျောက်မျက် သရုပ်ဖော်ပုံ')}}</figcaption></figure>
    <div class="nawarat-detail-info">
     <p class="nawarat-kicker">{{t('The Nine Gems','နဝရတ်ကိုးပါး')}} · {{String(index+1).padStart(2,'0')}} / 09</p>
     <h1>{{gem.name[lang]}}</h1><p class="nawarat-subtitle">{{gem.name[lang==='en'?'my':'en']}}</p>
     <div class="nawarat-fact"><h2>{{t('About the stone','ကျောက်မျက်အကြောင်း')}}</h2><p>{{gem.about[lang]}}</p></div>
     <div class="nawarat-tradition"><p class="nawarat-kicker">{{t('Traditional meaning','ရိုးရာအဓိပ္ပာယ်')}}</p><h2>{{gem.meaning[lang]}}</h2><p>{{gem.tradition[lang]}}</p><small>{{t('A cultural belief, not a guaranteed effect.','ရိုးရာယုံကြည်မှုသာဖြစ်ပြီး အကျိုးကျေးဇူးအာမခံချက် မဟုတ်ပါ။')}}</small></div>
     <div class="nawarat-sources"><a :href="gem.source" target="_blank" rel="noopener noreferrer">{{t('Gemological reference: GIA','ကျောက်မျက် ကိုးကားချက်: GIA')}} ↗</a></div>
    </div>
   </div>
   <nav class="nawarat-pager" :aria-label="t('Gem navigation','ကျောက်မျက် လမ်းညွှန်')">
    <a v-if="index>0" class="nawarat-button" :href="link(gems[index-1].slug)">← {{gems[index-1].name[lang]}}</a><span v-else></span>
    <a :href="link()" class="nawarat-button">{{t('All nine gems','ရတနာကိုးပါးလုံး')}}</a>
    <a v-if="index<gems.length-1" class="nawarat-button" :href="link(gems[index+1].slug)">{{gems[index+1].name[lang]}} →</a><span v-else></span>
   </nav>
  </section>
 </template>
 <div class="nawarat-reference"><p>{{t('Cultural references','ရိုးရာအကြောင်း ကိုးကားချက်များ')}}: <a href="https://www.uhtongoldsmith.com/aboutnawayat/" target="_blank" rel="noopener noreferrer">U Hton Goldsmith</a> · <a href="https://my.wikipedia.org/wiki/နဝရတ်_ကိုးပါး" target="_blank" rel="noopener noreferrer">{{t('Myanmar Wikipedia','မြန်မာဝီကီပီးဒီးယား')}}</a></p></div>
</section>
</template>
