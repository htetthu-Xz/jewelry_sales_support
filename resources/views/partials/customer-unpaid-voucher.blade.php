<ol class="mo-progress">
    <li>✓ {{ $t('Request received', 'တောင်းဆိုချက် ရရှိပြီး') }}</li>
    <li>✓ {{ $t('Quote accepted', 'ဈေးနှုန်း လက်ခံပြီး') }}</li>
    <li aria-current="step">{{ $selected->fulfilment === 'cod' ? $t('3 · Delivery', '၃ · ပို့ဆောင်မှု') : $t('3 · Payment', '၃ · ငွေချေရန်') }}</li>
</ol>
<p class="mo-note mo-reserved-note"><strong>{{ $t('Quote accepted.', 'ဈေးနှုန်း လက်ခံပြီးပါပြီ။') }}</strong> {{ $t('Your pieces are reserved at the quoted price.', 'သတ်မှတ်ဈေးနှုန်းအတိုင်း အထည်များ ချန်ထားပါသည်။') }}</p>
<section class="mo-quote mo-voucher" aria-labelledby="unpaid-voucher">
    <div class="mo-voucher-head"><div><p class="ca-kicker">{{ $acceptance->shop['name'] }}</p>
    <h3 id="unpaid-voucher">{{ $t('Order voucher', 'အော်ဒါ ဘောင်ချာ') }}</h3>
    <p class="mo-voucher-meta">{{ $selected->display_reference }} · {{ $acceptance->acceptedYangon }}</p></div>
    <span class="mo-unpaid">{{ $t('Unpaid', 'ငွေမချေရသေး') }}</span></div>
    @foreach ($quote->details['items'] as $line)
        <p class="mo-method"><span>@if (!empty($photos[$line['code']]['photo']))<img class="mo-quote-img" src="{{ $photos[$line['code']]['photo'] }}" alt="" width="48" height="43">@endif{{ $line['name'] }}</span><strong>{{ $money($line['total']) }} MMK</strong></p>
    @endforeach
    @if ($quote->details['discount'] !== '0')
        <p class="mo-method"><span>{{ $t('Discount', 'လျှော့ဈေး') }}</span><strong>−{{ $money($quote->details['discount']) }} MMK</strong></p>
    @endif
    <p class="mo-method"><span>{{ $t('Receiving method', 'လက်ခံမည့်နည်းလမ်း') }}</span><strong>{{ $method($selected) }}</strong></p>
    <p class="mo-method mo-voucher-total"><strong>{{ $t('Amount due', 'ပေးရမည့်ငွေ') }}</strong><strong>{{ $money($quote->details['total']) }} MMK</strong></p>
    <div class="mo-deadline">
        <strong>{{ $selected->fulfilment === 'cod' ? $t('Delivery due', 'ပို့ဆောင်ရမည့် နောက်ဆုံးအချိန်') : $t('Payment due', 'ငွေချေရမည့် နောက်ဆုံးအချိန်') }} {{ $acceptance->dueYangon }} · {{ $t('Yangon time', 'ရန်ကုန်စံတော်ချိန်') }}</strong>
        @if ($acceptance->overdue)
            <p>{{ $t('The deadline has passed. The shop needs to review this order.', 'သတ်မှတ်ချိန် ကျော်သွားပါပြီ။ ဆိုင်မှ ဤအော်ဒါကို စစ်ဆေးရန် လိုအပ်ပါသည်။') }}</p>
        @elseif ($selected->fulfilment === 'cod')
            <p>{{ $t('The shop delivers within 24 hours. Pay in cash on delivery.', 'ဆိုင်မှ ၂၄ နာရီအတွင်း ပို့ပေးပါမည်။ အထည်ရောက်မှ ငွေသားဖြင့် ချေပါ။') }}</p>
        @else
            <p>{{ $t('Pay within 24 hours of accepting. No payment has been received yet.', 'လက်ခံပြီး ၂၄ နာရီအတွင်း ငွေချေပါ။ ငွေမရရှိသေးပါ။') }}</p>
        @endif
    </div>
</section>