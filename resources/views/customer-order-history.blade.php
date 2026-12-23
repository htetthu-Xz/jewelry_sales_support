@php
    $t = fn ($en, $mm) => $my ? $mm : $en;
    $heading = $t('My Orders', 'ကျွန်ုပ်၏ အော်ဒါများ');
    $money = fn ($value) => preg_replace('/(?<=\d)(?=(\d{3})+(?!\d))/', ',', (string) $value);
    $status = fn ($value, $fulfilment = 'pickup') => $value === 'requested'
        ? $t('Awaiting quote', 'ဈေးနှုန်း စောင့်ဆိုင်းနေသည်')
        : match ($value) {
            'quoted' => $t('Quote sent', 'ဈေးနှုန်း ပို့ပြီး'),
            'expired' => $t('Quote expired', 'ဈေးနှုန်း သက်တမ်းကုန်'),
            'dispatched' => $t('Out for delivery', 'ပို့ဆောင်နေပါသည်'),
            'overdue' => $t('Delivery overdue', 'ပို့ဆောင်ချိန် ကျော်လွန်နေပါသည်'),
            'cancelled' => $t('Cancelled','ပယ်ဖျက်ပြီး'),
            'closed' => $t('Request closed','တောင်းဆိုမှု ပိတ်ပြီး'),
            'payment_closed' => $t('Payment expired','ငွေချေချိန်ကျော်၍ ပိတ်ပြီး'),
            'stock_closed' => $t('Pieces sold','အထည်ရောင်းပြီးပါပြီ'),
            'delivery_failed' => $t('Delivery failed','ပို့ဆောင်မှု မအောင်မြင်'),
            'payment_blocked' => $t('Payment unavailable','ငွေချေ၍မရပါ'),
            'payment_review' => $t('Checking payment', 'ငွေပေးချေမှု စစ်ဆေးနေသည်'),
            'payment_expired' => $t('Payment overdue', 'ငွေပေးချေချိန် ကျော်လွန်နေသည်'),
            'ready_pickup' => $t('Ready for pickup', 'ဆိုင်တွင် လာယူနိုင်ပါပြီ'),
            'collected' => $t('Collected', 'ပစ္စည်းလက်ခံပြီး'),
            'delivered' => $t('Delivered', 'ပို့ဆောင်ပြီးပါပြီ'),
            'accepted' => $fulfilment === 'cod' ? $t('Delivery scheduled', 'ပို့ဆောင်ရန် စီစဉ်ထားသည်') : $t('Awaiting payment', 'ငွေချေရန် စောင့်နေသည်'),
            default => $t('Order updated', 'အော်ဒါ အခြေအနေ ပြောင်းလဲထားသည်'),
        };
    $method = fn ($order) => $order->fulfilment === 'cod'
        ? $t('Cash on delivery', 'ပစ္စည်းရောက်မှ ငွေချေမည်') : $t('Pick up at the shop', 'ဆိုင်တွင် လာယူမည်');
@endphp
<!doctype html>
<html lang="{{ $my ? 'my' : 'en' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $heading }} | {{ $shopName }}</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ca mo-page{{ $paid ? ' mo-has-paid-receipt' : '' }}">
@include('partials.storefront-navigation')
<main class="mo-main">
    <div class="mo-intro"><div><p class="ca-kicker">{{ $t('Your account', 'သင့်အကောင့်') }}</p>
        <h1>{{ $heading }}</h1><p>{{ $t("Follow your quote requests and see what's next.", 'သင့်အော်ဒါနှင့် ဈေးနှုန်းတောင်းဆိုချက်များကို စစ်ဆေးနိုင်ပါသည်။') }}</p></div>
        <form method="get" action="{{ route('customer.account') }}"><button type="submit" class="ca-outline">← {{ $t('Back to profile', 'ပရိုဖိုင်သို့ ပြန်သွားရန်') }}</button></form>
    </div>
    @if ($selected)
    <div class="mo-grid">
        <section aria-label="{{ $t('Order requests', 'အော်ဒါတောင်းဆိုချက်များ') }}">
            <p class="mo-list-heading">{{ $t('Order requests', 'အော်ဒါတောင်းဆိုချက်များ') }}</p>
            @forelse ($orders as $order)
                <a class="mo-entry {{ $order->reference === $selected->reference ? 'is-current' : '' }}"
                    href="{{ route('customer.orders.history.show', ['reference' => $order->reference, 'page' => $orders->currentPage()]) }}"
                    @if($order->reference === $selected->reference) aria-current="true" @endif>
                    <span class="mo-entry-top"><strong>{{ $t('Order', 'အော်ဒါ') }} {{ $order->display_reference }}</strong><span class="mo-badge">{{ $status($order->display_status, $order->fulfilment) }}</span></span>
                    <span class="mo-thumbs">
                        @foreach (array_slice($order->pieces, 0, 3) as $piece)
                            @if (!empty($photos[$piece['code']]['photo'])) <img src="{{ $photos[$piece['code']]['photo'] }}" alt="" width="39" height="36"> @endif
                        @endforeach
                        {{ count($order->pieces) }} {{ $t(count($order->pieces) === 1 ? 'piece' : 'pieces', 'ထည်') }} · {{ $method($order) }}
                    </span>
                    <small>{{ $order->yangon }}</small>
                </a>
            @empty
                <a class="ca-outline" href="{{ route('customer.orders.history') }}">{{ $t('Back to orders', 'အော်ဒါစာရင်းသို့ ပြန်သွားရန်') }}</a>
            @endforelse
            @if ($orders->previousPageUrl() || $orders->nextPageUrl())
                <nav class="mo-pages" aria-label="{{ $t('Order pages', 'အော်ဒါစာမျက်နှာများ') }}">
                    @if($orders->previousPageUrl())<a class="ca-outline" href="{{ route('customer.orders.history', ['page' => $orders->currentPage() - 1]) }}">← {{ $t('Previous', 'ယခင်') }}</a>@endif
                    @if($orders->nextPageUrl())<a class="ca-outline" href="{{ route('customer.orders.history', ['page' => $orders->currentPage() + 1]) }}">{{ $t('Next', 'နောက်တစ်ခု') }} →</a>@endif
                </nav>
            @endif
        </section>
        <section class="mo-detail" aria-labelledby="order-reference">
            <div class="mo-detail-head"><div><p class="ca-kicker">{{ $t('Order reference', 'အော်ဒါအမှတ်') }}</p>
                <h2 id="order-reference">{{ $selected->display_reference }}</h2></div><span class="mo-badge">{{ $status($selected->display_status, $selected->fulfilment) }}</span></div>
            <div class="mo-detail-body">
                @if ($selected->status === 'requested')
                    <ol class="mo-progress"><li>✓ {{ $t('Request received', 'တောင်းဆိုချက် ရရှိပြီး') }}</li><li aria-current="step">2 · {{ $t('Shop reviewing', 'ဆိုင်မှ စစ်ဆေးနေသည်') }}</li><li>3 · {{ $t('Quote ready', 'ဈေးနှုန်း ရရှိမည်') }}</li></ol>
                    <p class="mo-note">{{ $t('The shop is checking availability. Your quote will appear here when ready; check your notifications or email.', 'ဆိုင်မှ အထည်ရှိမရှိ စစ်ဆေးနေပါသည်။ ဈေးနှုန်းရရှိပါက ဤနေရာ၊ အသိပေးချက် သို့မဟုတ် အီးမေးလ်တွင် စစ်ကြည့်နိုင်ပါသည်။') }}
                        <strong>{{ $t('No payment is due yet.', 'ယခု ငွေချေရန် မလိုသေးပါ။') }}</strong></p>
                @endif
                @if ($renewal = session('quote_renewal'))
                    @php
                        $renewalMessage = match ($renewal) {
                            'requested' => $t('Your new quote request was sent.', 'ဈေးနှုန်းအသစ် တောင်းဆိုချက် ပို့ပြီးပါပြီ။'),
                            'already' => $t('The shop already has your request for a new quote.', 'ဈေးနှုန်းအသစ် တောင်းဆိုချက်ကို ဆိုင်မှ လက်ခံရရှိပြီးပါပြီ။'),
                            'verify' => $t('Verify your email before requesting a new quote.', 'ဈေးနှုန်းအသစ် မတောင်းမီ အီးမေးလ် အတည်ပြုပါ။'),
                            default => $t('You can only request a new quote after the current quote expires.', 'လက်ရှိဈေးနှုန်း သက်တမ်းကုန်မှ အသစ် တောင်းနိုင်ပါသည်။'),
                        };
                    @endphp
                    @include('partials.customer-toast', ['message' => $renewalMessage, 'dismissLabel' => $t('Dismiss message', 'ပိတ်ရန်'), 'isError' => !in_array($renewal, ['requested', 'already'], true)])
                @endif
                @error('accept_quote')
                    @php
                        $message = match ($message) {
                            'verify' => $t('Verify your email before accepting this quote.', 'ဈေးနှုန်း လက်မခံမီ အီးမေးလ် အတည်ပြုပါ။'),
                            'expired' => $t('This quote has expired. No pieces were reserved.', 'ဈေးနှုန်း သက်တမ်းကုန်ပါပြီ။ အထည် မချန်ထားပါ။'),
                            'stock' => $t('One or more pieces are no longer available. No pieces were reserved.', 'အထည်တစ်ခု သို့မဟုတ် တစ်ခုထက်ပို၍ မရရှိနိုင်တော့ပါ။ အထည် မချန်ထားပါ။'),
                            default => $t('The quote or a piece has changed. No pieces were reserved. Refresh My Orders to see the current quote, or contact the shop.', 'ဈေးနှုန်း သို့မဟုတ် အထည်အခြေအနေ ပြောင်းလဲသွားပါသည်။ အထည်မချန်ထားပါ။ အော်ဒါစာမျက်နှာ ပြန်ဖွင့်၍ လက်ရှိဈေးကို စစ်ပါ သို့မဟုတ် ဆိုင်သို့ ဆက်သွယ်ပါ။'),
                        };
                    @endphp
                    @include('partials.customer-toast', ['message' => $message, 'dismissLabel' => $t('Dismiss message', 'ပိတ်ရန်'), 'isError' => true])
                @enderror
                @if ($errors->has('payment') || $errors->has('transaction_reference') || $errors->has('merchant_key') || $errors->has('method') || $errors->has('acceptance_id'))
                    @php
                        $paymentError = $errors->first('payment');
                        $paymentMessage = match ($paymentError) {
                            'This order does not have an accepted pickup quote.' => $t($paymentError, 'ဤအော်ဒါတွင် လက်ခံထားသော ဆိုင်လာယူမည့် ဈေးနှုန်းမရှိပါ။ အော်ဒါအခြေအနေ ပြန်စစ်ပါ။'),
                            'This order changed. Refresh before paying.', 'The order changed. Refresh before continuing.' => $t($paymentError, 'အော်ဒါပြောင်းလဲသွားပါသည်။ ငွေမချေမီ စာမျက်နှာ ပြန်ဖွင့်ပါ။'),
                            'Payment reference cannot be submitted for this order right now.' => $t($paymentError, 'လောလောဆယ် ငွေလွှဲနံပါတ်တင်၍မရပါ။ ငွေထပ်မလွှဲမီ အော်ဒါအခြေအနေကို စစ်ဆေးပါ။'),
                            'Payment account changed or is not configured. Check the current details.' => $t($paymentError, 'ဆိုင်၏ ငွေလက်ခံအကောင့် ပြောင်းလဲသွားပါသည် သို့မဟုတ် မသတ်မှတ်ရသေးပါ။ အကောင့်အသေးစိတ်ကို ပြန်စစ်ပါ။'),
                            'The 24-hour payment deadline expired.' => $t($paymentError, '၂၄ နာရီ ငွေချေခွင့်ကုန်ဆုံးသွားပါပြီ။ ဤအော်ဒါအတွက် ငွေမလွှဲပါနှင့်။'),
                            'This payment reference has already been submitted. Contact the shop if necessary.' => $t($paymentError, 'ဤငွေလွှဲနံပါတ် တင်ပြီးသားဖြစ်ပါသည်။ လိုအပ်ပါက ဆိုင်သို့ဆက်သွယ်ပါ။'),
                            'These pieces are no longer available for payment. Do not transfer money.' => $t($paymentError, 'ဤအထည်များအတွက် ငွေချေနိုင်ခြင်းမရှိတော့ပါ။ ငွေမလွှဲပါနှင့်။'),
                            default => $errors->has('transaction_reference') ? $t('Enter a valid transaction reference (4–100 letters, numbers, hyphens or underscores).', 'ငွေလွှဲနံပါတ်မှန် ထည့်ပါ။ အက္ခရာ၊ ဂဏန်း၊ တုံးတို သို့မဟုတ် အောက်မျဉ်း ၄ မှ ၁၀၀ အထိ ထည့်နိုင်ပါသည်။') : ($errors->has('merchant_key') || $errors->has('acceptance_id') ? $t('Refresh the order and check the current payment details.', 'အော်ဒါစာမျက်နှာ ပြန်ဖွင့်၍ လက်ရှိငွေချေမှု အသေးစိတ်ကို ပြန်စစ်ပါ။') : ($errors->has('method') ? $t('Choose an available wallet payment method.', 'အသုံးပြုနိုင်သော မိုဘိုင်းငွေလွှဲနည်းလမ်းကို ရွေးပါ။') : $t($paymentError, 'ငွေချေမှု မပြီးမြောက်ပါ။ အော်ဒါအခြေအနေ ပြန်စစ်ပါ။ ငွေလွှဲပြီးပါက ဆိုင်နှင့် ဆက်သွယ်ပါ။'))),
                        };
                    @endphp
                    @include('partials.customer-toast', ['message' => $paymentMessage, 'dismissLabel' => $t('Dismiss message', 'ပိတ်ရန်'), 'isError' => true])
                @endif

                @if (session('pickup_notice'))
                    @include('partials.customer-toast', ['message' => $t(session('pickup_notice'), 'ငွေပေးချေမှု အချက်အလက် တင်သွင်းပြီးပါပြီ။'), 'dismissLabel' => $t('Dismiss message','ပိတ်ရန်'), 'isError' => false])
                @endif
                @if ($paid)
                    @if ($pickup)
                        <p class="mo-note">{{ $pickup['status'] === 'collected' ? $t('Paid and collected. This order is complete. Keep or print your receipt.', 'ငွေချေပြီး အထည်လက်ခံရရှိပြီးပါပြီ။ အော်ဒါပြီးဆုံးပါပြီ။ ဘောင်ချာကို သိမ်းထားပါ သို့မဟုတ် ပုံနှိပ်နိုင်ပါသည်။') : $t('Paid. Your jewellery is ready for pickup at the shop. Bring your order reference when collecting; no further payment is needed.', 'ငွေချေပြီးပါပြီ။ ဆိုင်တွင် အထည်လာယူနိုင်ပါပြီ။ အော်ဒါနံပါတ်ကို ပြ၍ လာယူပါ။ ထပ်မံငွေချေရန် မလိုပါ။') }}</p>
                    @endif
                    @include('partials.customer-cod-paid-receipt')
                @elseif ($acceptance && $quote)
                    @include('partials.customer-unpaid-voucher')
                    @if ($pickup)
                        @include('partials.customer-pickup-payment')
                    @endif
                @elseif ($quote && in_array($selected->status,['requested','quoted'],true))
                    @if ($quote->active)
                        <ol class="mo-progress"><li>✓ {{ $t('Request received', 'တောင်းဆိုချက် ရရှိပြီး') }}</li><li aria-current="step">2 · {{ $t('Quote ready', 'ဈေးနှုန်း ရရှိပါပြီ') }}</li><li>3 · {{ $t('Handover and payment', 'အထည်လက်ခံခြင်းနှင့် ငွေချေခြင်း') }}</li></ol>
                    @endif
                    <section class="mo-quote"  aria-labelledby="customer-quote">
                        <h3 id="customer-quote">{{ $selected->status === 'requested' && !$quote->active ? $t('Previous quote', 'ယခင် ဈေးနှုန်း') : ($quote->active ? $t('Quote ready', 'ဈေးနှုန်း ရရှိပါပြီ') : $t('Quote expired', 'ဈေးနှုန်း သက်တမ်းကုန်ပါပြီ')) }}</h3>
                        <p>{{ $t('Valid until', 'သက်တမ်းကုန်မည့်အချိန်') }}: <time>{{ $quote->yangon }}</time> ({{ $t('Yangon time', 'ရန်ကုန်စံတော်ချိန်') }})</p>
                        @if (!empty($quote->details['revisionReason']))<p class="mo-note">{{ $quote->details['revisionReason'] }}</p>@endif
                        @if (!empty($quote->details['removed']))<div class="mo-note"><strong>{{ $t('Removed from this quote','ဈေးနှုန်းမှ ဖယ်ရှားထားသည့် ပစ္စည်းများ') }}</strong>@foreach($quote->details['removed'] as $removed)<p>{{ $removed['name'] }} · {{ $removed['code'] }}</p>@endforeach</div>@endif
                        @foreach ($quote->details['items'] as $line)
                            <p class="mo-method"><span>@if (!empty($photos[$line['code']]['photo']))<img class="mo-quote-img" src="{{ $photos[$line['code']]['photo'] }}" alt="" width="48" height="43">@endif{{ $line['name'] }}</span><strong>{{ $money($line['total']) }} MMK</strong></p>
                        @endforeach
                        @if ($quote->details['discount'] !== '0')
                            <p class="mo-method"><span>{{ $t('Discount', 'လျှော့ဈေး') }}</span><strong>−{{ $money($quote->details['discount']) }} MMK</strong></p>
                        @endif
                        <p class="mo-method"><strong>{{ $t('Quote total', 'စုစုပေါင်း ဈေးနှုန်း') }}</strong><strong>{{ $money($quote->details['total']) }} MMK</strong></p>
                        <p class="mo-note">{{ $quote->active ? $t('The pieces are not reserved. No payment is due yet.', 'အထည် မချန်ရသေးပါ။ ငွေချေရန် မလိုသေးပါ။') : ($selected->status === 'requested'
                            ? $t('The previous quote is no longer valid. The shop is preparing a new quote.', 'ယခင်ဈေးနှုန်း သက်တမ်းကုန်ပါပြီ။ ဆိုင်မှ တောင်းဆိုချက်အသစ်ကို စစ်ဆေးနေပါသည်။')
                            : $t('This quote is no longer valid. Request a new quote if you still want these pieces.', 'ဤဈေးနှုန်း သက်တမ်းကုန်ပါပြီ။ အထည်များကို လိုချင်သေးလျှင် ဈေးနှုန်းအသစ် တောင်းပါ။')) }}</p>
                        @if ($quote->active && $cancel?->status !== 'pending')
                            <p class="mo-note">{{ $t('Accept within 3 hours of issue. After acceptance:', 'ဈေးပို့ပြီး ၃ နာရီအတွင်း လက်ခံပါ။ ဈေးလက်ခံပြီးနောက်-') }} {{ $selected->fulfilment === 'cod' ? $t('Your pieces will be reserved and delivered free within 24 hours. Pay cash on delivery.', 'အထည်ချန်ထားပြီး ၂၄ နာရီအတွင်း အခမဲ့ပို့ပေးပါမည်။ အထည်ရောက်ချိန်တွင် ငွေသားဖြင့် ချေပါ။') : $t('Pay within 24 hours at the shop or by wallet. The quoted price is fixed, but pieces may sell to someone else before payment.', '၂၄ နာရီအတွင်း ဆိုင်တွင် ငွေသား သို့မဟုတ် မိုဘိုင်းငွေလွှဲဖြင့် ချေပါ။ ဈေးနှုန်းအတည်ဖြစ်သော်လည်း ငွေမချေမီ အခြားသူ ဝယ်သွားနိုင်ပါသည်။') }}</p>
                            <p class="mo-method"><span>{{ $t('Receiving method', 'လက်ခံမည့်နည်းလမ်း') }}</span><strong>{{ $method($selected) }}</strong></p>
                            <form class="mo-accept" method="post" action="{{ route('customer.orders.accept', $selected->reference) }}">
                                @csrf
                                <input type="hidden" name="version" value="{{ $quote->version }}">
                                <button type="submit" class="mo-accept-button">{{ $t('Accept quote', 'ဈေးနှုန်း လက်ခံရန်') }} →</button>
                            </form>
                        @elseif ($selected->display_status === 'expired')
                            <form class="mo-accept" method="post" action="{{ route('customer.orders.renew', $selected->reference) }}">
                                @csrf
                                <input type="hidden" name="version" value="{{ $quote->version }}">
                                <button type="submit" class="mo-accept-button">{{ $t('Request a new quote', 'ဈေးနှုန်းအသစ် တောင်းရန်') }} →</button>
                            </form>
                        @endif
                    </section>
                @endif
                @if (!$quote || in_array($selected->status,['cancelled','closed','payment_closed','stock_closed','delivery_failed'],true))
                <h3>{{ $t('Requested pieces', 'တောင်းဆိုထားသော အထည်များ') }}</h3>
                @foreach ($selected->pieces as $piece)
                    <article class="mo-piece">
                        @if (!empty($photos[$piece['code']]['photo']))<img src="{{ $photos[$piece['code']]['photo'] }}" alt="" width="49" height="43">@else<span class="mo-placeholder" aria-hidden="true">◇</span>@endif
                        <div><h4>{{ $piece['name'] }}</h4><p>{{ $t('Item code', 'အထည်ကုဒ်') }} · {{ $piece['code'] }}</p></div>
                    </article>
                @endforeach
                <p class="mo-method"><span>{{ $t('Receiving method', 'လက်ခံမည့်နည်းလမ်း') }}</span><strong>{{ $method($selected) }}</strong></p>
                @endif
                @if ($selected->status === 'stock_closed')
                    <p class="mo-note"><strong>{{ $t('Order closed.','အော်ဒါပိတ်ပြီးပါပြီ။') }}</strong> {{ $t('One or more pieces have been sold. Do not transfer money for this order. If you already transferred, contact the shop.','အထည်တစ်ခု သို့မဟုတ် တစ်ခုထက်ပို၍ ရောင်းပြီးပါပြီ။ ဤအော်ဒါအတွက် ငွေမလွှဲပါနှင့်။ ငွေလွှဲပြီးသားဖြစ်ပါက ဆိုင်သို့ ဆက်သွယ်ပါ။') }}</p>
                @endif
                @if ($selected->status === 'payment_closed')
                    <p class="mo-note"><strong>{{ $t('Order closed.', 'အော်ဒါပိတ်ပြီးပါပြီ။') }}</strong> {{ $t('The 24-hour payment deadline expired. Place a new order if the pieces are still available.', '၂၄ နာရီ ငွေချေသတ်မှတ်ချိန် ကျော်လွန်သွားပါပြီ။ အထည်များ ရရှိနိုင်သေးပါက အော်ဒါအသစ် တင်ပါ။') }}</p>
                @endif
                @if ($selected->status === 'closed')
                    <p class="mo-note">{{ $t('This request is closed because the pieces are unavailable. Browse the collection to choose other pieces.', 'အထည်မရနိုင်တော့သဖြင့် ဤတောင်းဆိုမှုကို ပိတ်ပြီးပါပြီ။ အခြားအထည်များကို စုစည်းမှုစာမျက်နှာတွင် ရွေးချယ်နိုင်ပါသည်။') }}</p>
                @elseif ($selected->status === 'delivery_failed')
                    <p class="mo-note">{{ $t('The delivery could not be completed and this order is closed. See the order updates for the reason; contact the shop if you need assistance.', 'ပို့ဆောင်မှု မပြီးမြောက်သဖြင့် အော်ဒါပိတ်ပြီးပါပြီ။ အကြောင်းပြချက်ကို အော်ဒါမှတ်တမ်းတွင်ကြည့်ပြီး လိုအပ်ပါက ဆိုင်သို့ဆက်သွယ်ပါ။') }}</p>
                @elseif ($selected->status === 'cancelled')
                    <p class="mo-note">{{ $t('This order has been cancelled. No further payment is needed. You may place a new order if the pieces are still available.', 'အော်ဒါပယ်ဖျက်ပြီးပါပြီ။ ထပ်မံငွေချေရန် မလိုပါ။ အထည်ရှိနေသေးပါက အော်ဒါအသစ်တင်နိုင်ပါသည်။') }}</p>
                @endif

                @include('partials.customer-order-exceptions')
            </div>
        </section>
    </div>
    @else
        <section class="mo-detail mo-detail-body"><h2>{{ $t('No orders on this page', 'ဤစာမျက်နှာတွင် အော်ဒါမရှိသေးပါ') }}</h2>
        <form method="get" action="{{ $orders->currentPage() > 1 ? route('customer.orders.history') : route('storefront.collections') }}">
            <button type="submit" class="ca-outline">{{ $orders->currentPage() > 1 ? $t('Back to orders', 'အော်ဒါစာရင်းသို့ ပြန်သွားရန်') : $t('Browse jewellery', 'အထည်များ ကြည့်ရန်') }} →</button>
        </form></section>
    @endif
</main></body></html>
