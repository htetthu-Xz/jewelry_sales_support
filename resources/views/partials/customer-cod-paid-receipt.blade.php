@if ($paid['fulfilment'] === 'delivery')
<p class="mo-note mo-reserved-note"><strong>{{ $t('Delivered and paid.', 'အထည်လွှဲပြီး ငွေချေပြီးပါပြီ။') }}</strong></p>
@endif
<section class="mo-paid-document history-receipt-preview" aria-labelledby="paid-receipt-title">
    <header class="mo-paid-toolbar">
        <h3 id="paid-receipt-title">{{ $t('Paid receipt', 'ငွေချေပြေစာ') }}</h3>
        <button type="button" class="ca-outline" data-print-paid-receipt hidden>{{ $t('Print paid receipt', 'ငွေချေပြေစာ ထုတ်ရန်') }}</button>
    </header>
    <div data-storefront-paid-receipt data-receipt='{{ json_encode($paid, JSON_THROW_ON_ERROR) }}' data-lang="{{ $my ? 'my' : 'en' }}">
        <noscript>{{ $t('Enable JavaScript to view and print this receipt.', 'ပြေစာကြည့်ရှုရန်နှင့် စာရွက်ထုတ်ရန် JavaScript ဖွင့်ပါ။') }}</noscript>
    </div>
</section>
