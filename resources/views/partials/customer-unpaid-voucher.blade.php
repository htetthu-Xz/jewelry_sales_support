<ol class="mo-progress">
    <li>✓ {{ $t('Request received', 'တောင်းဆိုချက် ရရှိပြီး') }}</li>
    <li>✓ {{ $t('Quote accepted', 'ဈေးနှုန်း လက်ခံပြီး') }}</li>
    <li aria-current="step">{{ $selected->fulfilment === 'cod' ? $t('3 · Delivery', '၃ · ပို့ဆောင်မှု') : $t('3 · Payment', '၃ · ငွေချေရန်') }}</li>
</ol>
<p class="mo-note{{ !$pickup || $pickup['stock']==='reserved' ? ' mo-reserved-note' : '' }}"><strong>{{ $t('Quote accepted.', 'ဈေးနှုန်း လက်ခံပြီးပါပြီ။') }}</strong> {{ $pickup && $pickup['stock']!=='reserved' ? $t('Your quoted price is fixed for the 24-hour payment window. The pieces are not reserved just by accepting.', '၂၄ နာရီ ငွေချေခွင့်အတွင်း ဈေးနှုန်းအတည်ဖြစ်ပါသည်။ ဈေးလက်ခံရုံဖြင့် အထည်ချန်ထားခြင်းမရှိပါ။') : $t('Your pieces are reserved at the quoted price.', 'အတည်ပြုထားသော ဈေးနှုန်းဖြင့် အထည်ချန်ထားပြီးပါပြီ။') }}</p>
<section class="mo-quote mo-voucher" aria-labelledby="unpaid-voucher">
    <div class="mo-voucher-head"><div><p class="ca-kicker">{{ $acceptance->shop['name'] }}</p>
    <h3 id="unpaid-voucher">{{ $t('Order voucher', 'အော်ဒါ ဘောင်ချာ') }}</h3>
    <p class="mo-voucher-meta">{{ $selected->display_reference }} · {{ $acceptance->acceptedYangon }}</p></div>
    <span class="mo-unpaid">{{ $pickup && $pickup['status'] === 'payment_review' ? $t('Payment review', 'ငွေချေမှု စစ်ဆေးနေဆဲ') : ($pickup && $pickup['status'] === 'payment_expired' ? $t('Payment closed','ငွေချေခွင့်ပိတ်ပြီး') : ($pickup && in_array($pickup['stock'],['blocked','unavailable'],true) ? $t('Payment unavailable','ငွေချေ၍မရပါ') : $t('Unpaid','ငွေမချေရသေး'))) }}</span></div>
    @foreach ($quote->details['items'] as $line)
        <p class="mo-method"><span>@if (!empty($photos[$line['code']]['photo']))<img class="mo-quote-img" src="{{ $photos[$line['code']]['photo'] }}" alt="" width="48" height="43">@endif{{ $line['name'] }}</span><strong>{{ $money($line['total']) }} MMK</strong></p>
    @endforeach
    @if ($quote->details['discount'] !== '0')
        <p class="mo-method"><span>{{ $t('Discount', 'လျှော့ဈေး') }}</span><strong>−{{ $money($quote->details['discount']) }} MMK</strong></p>
    @endif
    <p class="mo-method"><span>{{ $t('Receiving method', 'လက်ခံမည့်နည်းလမ်း') }}</span><strong>{{ $method($selected) }}</strong></p>
    <p class="mo-method mo-voucher-total"><strong>{{ $pickup && (in_array($pickup['status'],['payment_review','payment_expired'],true) || in_array($pickup['stock'],['blocked','unavailable'],true)) ? $t('Quoted total','ပေးပို့ထားသော ဈေးနှုန်း') : $t('Amount due','ကျသင့်ငွေ') }}</strong><strong>{{ $money($quote->details['total']) }} MMK</strong></p>
    <div class="mo-deadline">
        <strong>{{ $selected->fulfilment === 'cod' ? $t('Delivery due', 'ပို့ဆောင်ရမည့် နောက်ဆုံးအချိန်') : $t('Payment due', 'ငွေချေရမည့် နောက်ဆုံးအချိန်') }} {{ $acceptance->dueYangon }} · {{ $t('Yangon time', 'ရန်ကုန်စံတော်ချိန်') }}</strong>
        @if ($pickup && $pickup['status'] === 'payment_review')
            <p>{{ $t('Payment is under review. Do not transfer again, even if the deadline passes. The shop will notify you of the result.', 'ငွေချေမှု စစ်ဆေးနေပါသည်။ သတ်မှတ်ချိန်ကျော်သွားလျှင်လည်း ထပ်မံငွေမလွှဲပါနှင့်။ ဆိုင်မှ ရလဒ်ကို အသိပေးပါမည်။') }}</p>
        @elseif ($acceptance->overdue)
            @if ($selected->fulfilment === 'cod')
                <p>{{ $t('The delivery deadline has passed. The shop is responsible for resolving the delay. Your pieces remain reserved; check Order updates or contact the shop.', 'ပို့ဆောင်ရမည့်အချိန် ကျော်လွန်သွားပါပြီ။ ဆိုင်မှ ဖြေရှင်းပေးရမည်ဖြစ်ပြီး အထည်ချန်ထားဆဲဖြစ်ပါသည်။ အော်ဒါမှတ်တမ်းကို စစ်ပါ သို့မဟုတ် ဆိုင်သို့ ဆက်သွယ်ပါ။') }}</p>
            @elseif ($pickup && $pickup['status'] === 'payment_review')
                <p>{{ $t('The payment window has ended. The shop is checking the submitted payment. Do not transfer again.', 'ငွေချေချိန် ကုန်ဆုံးပါပြီ။ တင်ထားသော ငွေလွှဲမှုကို ဆိုင်မှ စစ်ဆေးနေပါသည်။ ထပ်မံငွေမလွှဲပါနှင့်။') }}</p>
            @else
                <p>{{ $t('Payment is closed. This order cannot be reopened.', 'ငွေချေခွင့် ပိတ်သွားပါပြီ။ ဤအော်ဒါကို ပြန်ဖွင့်၍ မရပါ။') }}</p>
            @endif
        @elseif ($selected->fulfilment === 'cod')
            <p>{{ $t('The shop delivers within 24 hours. Pay in cash on delivery.', 'ဆိုင်မှ ၂၄ နာရီအတွင်း ပို့ပေးပါမည်။ အထည်ရောက်မှ ငွေသားဖြင့် ချေပါ။') }}</p>
            <p>{{ $selected->display_status === 'dispatched' ? $t('Your jewellery is on its way. Have the full cash amount ready.', 'အထည်ပို့ဆောင်နေပါပြီ။ ကျသင့်ငွေအပြည့်ကို အဆင်သင့်ထားပါ။') : $t('Delivery is free. You do not need to transfer money; check notifications for dispatch.', 'ပို့ခအခမဲ့ဖြစ်ပါသည်။ ကြိုတင်ငွေလွှဲရန် မလိုပါ။ ပို့ဆောင်မှုကို အသိပေးချက်တွင် စစ်ကြည့်နိုင်ပါသည်။') }}</p>
        @else
            <p>{{ $t('Pay within 24 hours of accepting. After the deadline, payment closes permanently and this order cannot be reopened.','ဈေးလက်ခံပြီး ၂၄ နာရီအတွင်း ငွေချေရပါမည်။ သတ်မှတ်ချိန်ကျော်လျှင် ငွေချေခွင့်ပိတ်မည်ဖြစ်ပြီး အော်ဒါကို ပြန်ဖွင့်၍မရပါ။') }}</p>
        @endif
    </div>
</section>