<section class="mo-quote mo-pickup" aria-labelledby="pickup-payment">
    <h3 id="pickup-payment">{{ $t('Choose payment method', 'ငွေပေးချေမည့် နည်းလမ်းရွေးရန်') }}</h3>
    @php($attempt = $pickup['attempt'])
    @if ($pickup['manualIssue'])
        <p class="mo-note">{{ $t('The shop needs to reconcile a payment issue. Your jewellery remains reserved. Do not transfer again.','ငွေပေးချေမှု ပြဿနာကို ဆိုင်မှ စစ်ဆေးနေပါသည်။ ပစ္စည်းများ ချန်ထားပါမည်။ ငွေထပ်မလွှဲပါနှင့်။') }}</p>
    @elseif ($attempt && in_array($attempt->status, ['pending','unresolved'], true))
        <p class="mo-note"><strong>{{ $t('Checking payment', 'ငွေပေးချေမှု စစ်ဆေးနေသည်') }}</strong><br>{{ strtoupper($attempt->method) }} · {{ $attempt->reference }}</p>
        @if ($attempt->status === 'unresolved') <p>{{ $attempt->reason }}</p> @endif
        <p>{{ $t('Your pieces stay reserved while the shop checks the payment. Do not transfer again.', 'ဆိုင်မှ ငွေစစ်ဆေးနေစဉ် ပစ္စည်းများ ချန်ထားပါမည်။ ငွေထပ်မလွှဲပါနှင့်။') }}</p>
    @elseif ($pickup['overdue'])
        <p class="mo-note">{{ $t('Payment deadline passed. Contact the shop if you already transferred money.', 'ငွေပေးချေရမည့်အချိန် ကျော်လွန်သွားပါပြီ။ ငွေလွှဲပြီးပါက ဆိုင်ကို ဆက်သွယ်ပါ။') }}</p>
    @else
        @if ($attempt?->status === 'rejected')
            <p class="mo-note">{{ $t('Reference rejected:', 'ငွေလွှဲအမှတ် ငြင်းပယ်ထားသည်။') }} {{ $attempt->reason }}</p>
        @endif
        <form method="post" action="{{ route('customer.orders.pickup.submit', $selected->reference) }}" data-pickup-payment>
            @csrf
            <input type="hidden" name="acceptance_id" value="{{ $acceptance->id }}">
            <label class="mo-pay-option"><input type="radio" name="method" value="cash" checked> <span><strong>{{ $t('Cash at the shop','ဆိုင်တွင် ငွေသားချေမည်') }}</strong><small>{{ $t('Pay when collecting your jewellery.', 'ပစ္စည်းလာယူချိန်တွင် ငွေချေပါ။') }}</small></span></label>
            @foreach (['wavepay'=>'WavePay','kbzpay'=>'KBZPay'] as $key=>$name)
                <label class="mo-pay-option"><input type="radio" name="method" value="{{ $key }}" @disabled(!isset($wallets[$key]))> <span><strong>{{ $name }}</strong><small>{{ isset($wallets[$key]) ? $t('Transfer and submit your reference.','ငွေလွှဲပြီး အမှတ်စဉ် ထည့်ပါ။') : $t('Not available','အသုံးပြု၍ မရသေးပါ။') }}</small></span></label>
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
            <p data-cash-copy>{{ $t('No online reference is needed for cash at the shop.', 'ဆိုင်တွင် ငွေသားချေပါက ငွေလွှဲအမှတ်စဉ် မလိုအပ်ပါ။') }}</p>
        </form>
    @endif
    @if ($errors->has('payment') || $errors->has('transaction_reference') || $errors->has('merchant_key') || $errors->has('method'))
        @include('partials.customer-toast', ['message' => $t($errors->first(), 'ငွေပေးချေမှု အချက်အလက်ကို ပြန်စစ်ပေးပါ။'), 'dismissLabel' => $t('Dismiss message','ပိတ်ရန်'), 'isError' => true])
    @endif
</section>
