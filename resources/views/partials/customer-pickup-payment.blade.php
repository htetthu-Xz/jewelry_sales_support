<section class="mo-quote mo-pickup" aria-labelledby="pickup-payment">
    <h3 id="pickup-payment">{{ $pickup['status'] === 'payment_review' ? $t('Payment review','ငွေချေမှု စစ်ဆေးခြင်း') : ($pickup['status'] === 'payment_expired' ? $t('Payment closed','ငွေချေခွင့်ပိတ်ပြီး') : (in_array($pickup['stock'],['blocked','unavailable'],true) && $pickup['status']==='accepted' ? $t('Payment unavailable','ငွေချေ၍မရပါ') : $t('Choose payment method','ငွေချေမှုနည်းလမ်း ရွေးချယ်ရန်'))) }}</h3>
    @php($attempt = $pickup['attempt'])
    @if ($pickup['manualIssue'])
        <p class="mo-note">{{ $t('The shop needs to reconcile a payment issue. Your jewellery remains reserved. Do not transfer again.','ငွေပေးချေမှု ပြဿနာကို ဆိုင်မှ စစ်ဆေးနေပါသည်။ ပစ္စည်းများ ချန်ထားပါမည်။ ငွေထပ်မလွှဲပါနှင့်။') }}</p>
    @elseif ($attempt && in_array($attempt->status, ['pending','unresolved'], true))
        <p class="mo-note"><strong>{{ $t('Checking payment', 'ငွေပေးချေမှု စစ်ဆေးနေသည်') }}</strong><br>{{ strtoupper($attempt->method) }} · {{ $attempt->reference }}</p>
        @if ($attempt->status === 'unresolved') <p>{{ $attempt->reason }}</p> @endif
        <p>{{ $t('Your pieces stay reserved while the shop checks the payment, even after the deadline. Do not transfer again. Check notifications for the result.', 'ငွေစစ်ဆေးနေစဉ် အချိန်ကျော်သွားပါကလည်း အထည်ချန်ထားဆဲဖြစ်ပါသည်။ ထပ်မလွှဲပါနှင့်။ ရလဒ်ကို အသိပေးချက်တွင် စစ်ကြည့်ပါ။') }}</p>
    @elseif ($pickup['overdue'])
        <p class="mo-note">{{ $t('The payment deadline has passed. You cannot pay or reopen this order. If you already transferred, contact the shop.','ငွေချေသတ်မှတ်ချိန် ကျော်လွန်သွားပါပြီ။ ငွေချေခြင်း သို့မဟုတ် အော်ဒါပြန်ဖွင့်ခြင်း မပြုလုပ်နိုင်တော့ပါ။ ငွေလွှဲပြီးသားဖြစ်ပါက ဆိုင်သို့ ဆက်သွယ်ပါ။') }}</p>
    @elseif (in_array($pickup['stock'], ['blocked','unavailable'], true))
        <p class="mo-note">{{ $t('Payment is unavailable for these pieces right now. Do not transfer money. Refresh to check availability, or contact the shop if already transferred.','ယခုအချိန်တွင် ဤအထည်များအတွက် ငွေပေးချေ၍မရပါ။ ငွေမလွှဲပါနှင့်။ စာမျက်နှာပြန်ဖွင့်၍ စစ်ဆေးပါ။ ငွေလွှဲပြီးသားဖြစ်ပါက ဆိုင်သို့ ဆက်သွယ်ပါ။') }}</p>
    @else
        @if ($attempt?->status === 'rejected')
            <p class="mo-note">{{ $t('Reference rejected:', 'ငွေလွှဲအမှတ် ငြင်းပယ်ထားသည်။') }} {{ $attempt->reason }}</p>
            <p class="mo-note">{{ $t('You may submit a corrected reference only before the original deadline and while the pieces are still available. If you already transferred, contact the shop before paying again.', 'မူလသတ်မှတ်ချိန် မကျော်သေးဘဲ အထည်ရှိနေပါက ငွေလွှဲနံပါတ် မှန်ကန်စွာ ပြန်တင်နိုင်ပါသည်။ ငွေလွှဲပြီးသားဖြစ်ပါက ထပ်မံမလွှဲမီ ဆိုင်သို့ ဆက်သွယ်ပါ။') }}</p>
        @endif
        <p class="mo-note">{{ $t('Choose how to pay. Only the first valid wallet reference temporarily reserves the pieces for payment review. Check availability before transferring.', 'ငွေချေမည့်နည်းလမ်း ရွေးပါ။ မှန်ကန်သော ငွေလွှဲနံပါတ် အရင်တင်သူအတွက်သာ ငွေစစ်ဆေးစဉ် အထည်ယာယီချန်ထားပါမည်။ ငွေမလွှဲမီ အထည်ရှိမရှိ ပြန်စစ်ပါ။') }}</p>
        <form method="post" action="{{ route('customer.orders.pickup.submit', $selected->reference) }}" data-pickup-payment>
            @csrf
            <input type="hidden" name="acceptance_id" value="{{ $acceptance->id }}">
            <label class="mo-pay-option"><input type="radio" name="method" value="cash" checked> <span><strong>{{ $t('Cash at the shop','ဆိုင်တွင် ငွေသားချေမည်') }}</strong><small>{{ $t('Visit the shop and pay within the stated 24-hour deadline.', 'သတ်မှတ်ထားသော ၂၄ နာရီအတွင်း ဆိုင်သို့လာရောက်၍ ငွေချေပါ။') }}</small></span></label>
            @foreach (['wavepay'=>'WavePay','kbzpay'=>'KBZPay'] as $key=>$name)
                <label class="mo-pay-option"><input type="radio" name="method" value="{{ $key }}" @disabled(!isset($wallets[$key]))> <span><strong>{{ $name }}</strong><small>{{ isset($wallets[$key]) ? $t('Transfer the exact amount and submit the reference before the deadline.', 'သတ်မှတ်ချိန်မကျော်မီ ကျသင့်ငွေအပြည့်လွှဲ၍ ငွေလွှဲနံပါတ်တင်ပါ။') : $t('Not available','အသုံးပြု၍ မရသေးပါ။') }}</small></span></label>
                @if (isset($wallets[$key]))
                    <div class="mo-pay-fields" data-wallet="{{ $key }}" hidden>
                        <p><strong>{{ $wallets[$key]['name'] }}</strong><br>{{ $wallets[$key]['number'] }}</p>
                        <p>{{ $t('Transfer exactly', 'လွှဲရမည့် ငွေပမာဏ') }} <strong>{{ $money($quote->details['total']) }} MMK</strong></p>
                        <input type="hidden" name="merchant_key" value="{{ hash('sha256', json_encode($wallets[$key])) }}" disabled>
                        <label>{{ $t('Transaction reference', 'ငွေလွှဲအမှတ်စဉ်') }}<input type="text" name="transaction_reference" maxlength="100" disabled></label>
                        <button class="mo-accept-button" type="submit" disabled>{{ $t('Submit payment reference', 'ငွေလွှဲအမှတ်စဉ် တင်သွင်းရန်') }}</button>
                    </div>
                @endif
            @endforeach
            <p data-cash-copy>{{ $t('No online reference is needed for cash at the shop. You can buy at the quoted price within the deadline only if the pieces are still available. Pieces are not reserved and may sell to someone else. After the deadline this order closes.', 'ဆိုင်တွင် ငွေသားချေပါက ငွေလွှဲနံပါတ် မလိုပါ။ သတ်မှတ်ချိန်အတွင်း အထည်ရှိနေပါက အတည်ပြုဈေးဖြင့် ဝယ်နိုင်ပါသည်။ အထည်မချန်ထားသဖြင့် အခြားသူ ဝယ်ယူသွားနိုင်ပါသည်။ အချိန်ကျော်ပါက အော်ဒါပိတ်ပါမည်။') }}</p>
        </form>
    @endif
</section>
