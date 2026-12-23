@php
$t = fn ($en, $mm) => $my ? $mm : $en;
$n = count($pieces);
$sent = session('customer_order_submitted');
$cod = old('fulfilment') === 'cod';
$review = $t('Review order', 'မှာယူမည့်စာရင်း');
$label = $t('Dismiss message', 'ပိတ်ရန်');
@endphp
<!doctype html><html lang="{{ $my ? 'my' : 'en' }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>{{ $review }} | {{ $shopName }}</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="co-page">
@include('partials.storefront-navigation')
<main class="co-main">
<form class="co-back" method="get" action="{{ route('storefront.collections') }}">
<button class="ca-outline" type="submit">← {{ $t('Continue browsing','လက်ဝတ်ရတနာများ ဆက်ကြည့်ရန်') }}</button></form>
<p class="ca-kicker">{{ $t('Your selection','ရွေးထားသော အထည်များ') }}</p><h1>{{ $review }}</h1>
@if ($sent)
<section class="co-card co-confirmation"><h2>{{ $t('Quote request received','ဈေးနှုန်းတောင်းဆိုချက် လက်ခံရရှိပါပြီ') }}</h2>
<p>{{ $t('Reference','တောင်းဆိုချက်အမှတ်') }}: <strong>{{ session('customer_order_display_reference') }}</strong></p>
<form method="get" action="{{ route('customer.orders.history.show', ['reference' => $sent]) }}"><button type="submit" class="ca-outline">{{ $t('View this order', 'ဤအော်ဒါကို ကြည့်ရန်') }} →</button></form>
<p>{{ $t('No payment was taken and no pieces were reserved. Follow the quote in My Orders or Notifications.', 'ငွေချေထားခြင်း၊ အထည်ချန်ထားခြင်း မရှိသေးပါ။ My Orders သို့မဟုတ် အသိပေးချက်များတွင် ဈေးနှုန်းကို စောင့်ကြည့်နိုင်ပါသည်။') }}</p></section>
@include('partials.customer-toast', ['message' => $t('Quote request sent.','ဈေးနှုန်း တောင်းဆိုပြီးပါပြီ။'), 'dismissLabel' => $label])
@elseif (!$n)
<section class="co-card"><h2>{{ $t('No pieces selected yet','အထည် မရွေးရသေးပါ') }}</h2>
<p>{{ $t('Browse the collection to add a piece to your order.','မှာယူမည့်စာရင်းထဲ ထည့်ရန် အထည်များကို ကြည့်ပါ။') }}</p></section>
@else
<p class="co-lede">{{ $t('Check your pieces and tell the shop how you’d like to receive them.','ရွေးထားသော အထည်များကို စစ်ပြီး လက်ခံမည့်နည်းလမ်းကို ရွေးပါ။') }}</p>
@if ($errors->has('pieces') || $hasUnavailable)
<p class="co-error" role="alert">{{ $t('Remove any unavailable pieces before requesting a quote.','ဈေးမတောင်းမီ မရနိုင်တော့သည့် အထည်များကို ဖယ်ပါ။') }}</p>
@endif
<div class="co-grid"><div>
<section class="co-card"><div class="co-heading"><h2>{{ $t('Selected pieces','ရွေးထားသော အထည်များ') }}</h2><span>{{ $n }} {{ $t($n === 1 ? 'piece' : 'pieces','ထည်') }}</span></div>
@php
    $categoryMy = ['ring'=>'လက်စွပ်','necklace'=>'ဆွဲကြိုး','bracelet'=>'လက်ကောက်','pendant'=>'ဆွဲသီး','earrings'=>'နားကပ်'];
    $stoneMy = ['jade'=>'ကျောက်စိမ်း','diamond'=>'စိန်','ruby'=>'ပတ္တမြား','sapphire'=>'နီလာ','emerald'=>'မြ','cats_eye'=>'ကြောင်မျက်ရှင်','garnet'=>'ဂေါ်မိတ်','zircon'=>'ဇာကွန်','topaz'=>'ဥဿဖရား','coral'=>'သန္တာ','pearl'=>'ပုလဲ','spinel'=>'စပီနယ်','tourmaline'=>'တူမလင်း','peridot'=>'ပယ်ရီဒေါ့','other'=>'အခြားကျောက်မျက်'];
@endphp
@foreach ($pieces as $piece)
<article class="co-piece">
@if (isset($piece['photo'])) <img src="{{ $piece['photo'] }}" alt="" width="78" height="74"> @else <span class="co-no-photo">◇</span> @endif
<div>@if (isset($piece['name']))<p class="ca-kicker">{{ $my ? ($categoryMy[$piece['category']] ?? Str::headline($piece['category'])) : Str::headline($piece['category']) }}@foreach ($piece['stones'] as $stone) · {{ $my ? ($stoneMy[$stone] ?? Str::headline($stone)) : Str::headline($stone) }}@endforeach</p>
@else <p class="co-error">{{ $t('No longer available','မရနိုင်တော့ပါ') }}</p>@endif
<h3>{{ $piece['name'] ?? $piece['code'] }}</h3></div>
<form method="post" action="{{ route('customer.orders.remove', $piece['code']) }}">@csrf @method('DELETE')
<button class="co-remove" type="submit" aria-label="{{ $t('Remove','ဖယ်ရန်') }} {{ $piece['name'] ?? $piece['code'] }}">{{ $t('Remove','ဖယ်ရန်') }}</button></form>
</article>
@endforeach
</section>
<aside class="co-next"><h2>{{ $t('What happens next?','ပြီးရင် ဘာဆက်လုပ်မလဲ။') }}</h2>
<p>{{ $t('The shop checks availability and sends a quote. Accept it within 3 hours of issue. No payment or reservation is made at this step.', 'ဆိုင်မှ အထည်ရှိမရှိ စစ်ပြီး ဈေးနှုန်းပို့ပါမည်။ ဈေးပို့ပြီး ၃ နာရီအတွင်း လက်ခံပါ။ ယခုအဆင့်တွင် ငွေချေရန်နှင့် အထည်ချန်ထားခြင်း မရှိသေးပါ။') }}</p></aside>
</div>
<form class="co-card" method="post" action="{{ route('customer.orders.store') }}" data-order-review>
@csrf
<h2>{{ $t('Contact & fulfilment','ဆက်သွယ်ရန်နှင့် လက်ခံယူမည့်နည်းလမ်း') }}</h2>
@if ($verified)<p class="co-verified">✓ {{ $t('Signed in · Email verified','အကောင့်ဝင်ထားသည် · အီးမေးလ် အတည်ပြုပြီး') }}</p>@endif
<label class="co-field">{{ $t('Phone number','ဖုန်းနံပါတ်') }}<input name="phone" type="tel" autocomplete="tel" maxlength="24" value="{{ old('phone') }}" placeholder="09 …" required></label>
@error('phone') <p role="alert" class="co-error">{{ $t('Enter a valid phone number.','မှန်ကန်သည့် ဖုန်းနံပါတ် ထည့်ပါ။') }}</p> @enderror
<fieldset class="co-options"><legend>{{ $t('How would you like to receive your order?','အထည်ကို ဘယ်လို လက်ခံယူချင်ပါသလဲ။') }}</legend>
<label><input type="radio" name="fulfilment" value="pickup" @checked(!$cod)><span><strong>{{ $t('Pick up at the shop','ဆိုင်မှာ လာယူမယ်') }}</strong><small>{{ $t('Pay in cash at the shop or by WavePay / KBZPay within 24 hours of accepting. Stock is not reserved just by accepting.', 'ဈေးလက်ခံပြီး ၂၄ နာရီအတွင်း ဆိုင်တွင် ငွေသား သို့မဟုတ် WavePay / KBZPay ဖြင့် ငွေချေနိုင်ပါသည်။ ဈေးလက်ခံရုံဖြင့် အထည်မချန်ထားပါ။') }}</small></span></label>
<label><input type="radio" name="fulfilment" value="cod" @checked($cod)><span><strong>{{ $t('Free local delivery','မြို့တွင်း အခမဲ့ပို့ဆောင်ရန်') }}</strong><small>{{ $city }} · {{ $t('Cash on delivery','အထည်ရောက်မှ ငွေချေရန်') }} · {{ $t('Within 24 hours of accepting; stock reserved on acceptance.', 'ဈေးလက်ခံပြီး ၂၄ နာရီအတွင်း ပို့ပေးမည်။ ဈေးလက်ခံချိန်တွင် အထည်ချန်ထားမည်။') }}</small></span></label>
</fieldset>
@error('fulfilment') <p role="alert" class="co-error">{{ $t('Choose a receiving method.','အထည်လက်ခံယူမည့် နည်းလမ်းကို ရွေးပါ။') }}</p> @enderror
<div data-delivery-fields @if (!$cod) hidden @endif>
<label class="co-field">{{ $t('Delivery city','ပို့ဆောင်မည့်မြို့') }}<select name="delivery_city" @disabled(!$cod) @required($cod)><option value="{{ $city }}">{{ $city }}</option></select></label>
<label class="co-field">{{ $t('Delivery address','ပို့ဆောင်မည့်လိပ်စာ') }}<textarea name="address" maxlength="500" @disabled(!$cod) @required($cod) placeholder="{{ $t('House no., street and ward','အိမ်အမှတ်၊ လမ်းနှင့် ရပ်ကွက်') }}">{{ old('address') }}</textarea></label>
@if ($errors->has('address') || $errors->has('delivery_city'))<p role="alert" class="co-error">{{ $t('Enter a complete address within the delivery city.','သတ်မှတ်ထားသည့်မြို့အတွင်း လိပ်စာအပြည့်အစုံ ထည့်ပါ။') }}</p>@endif
</div>
<button class="co-primary" @disabled($hasUnavailable) type="submit" @unless($verified) formnovalidate @endunless>{{ $t('Request quote','ဈေးနှုန်းတောင်းရန်') }} <span aria-hidden="true">→</span></button>
<p class="co-note">{{ $t('No payment is due now.','ယခု ငွေချေရန် မလိုသေးပါ။') }}</p>
</form></div>
@endif
@if (!$verified && session('customer_order_verification_required'))
    @include('partials.customer-toast', [
        'message' => $t('Your email isn’t verified yet. Verify your email to place an order.', 'အီးမေးလ် အတည်မပြုရသေးပါ။ အမှာစာတင်ရန် အီးမေးလ် အတည်ပြုဖို့ လိုအပ်ပါတယ်။'),
        'dismissLabel' => $label,
        'isError' => true,
    ])
@elseif ($duplicates = session('customer_order_duplicate'))
    @include('partials.customer-toast', [
        'message' => $t('You already have a pending quote request for: ', 'ဈေးနှုန်းတောင်းထားပြီးသား အထည်များ: ')
            .implode(', ', $duplicates)
            .$t('. Remove those pieces to request a quote for the others.', '။ ထပ်တင်လို့မရပါ။ တခြားအထည်တွေအတွက် ဈေးနှုန်းတောင်းရန် အဲဒီအထည်တွေကို ဖယ်ပါ။'),
        'dismissLabel' => $label,
        'isError' => true,
    ])
@elseif (session('customer_order_removed')) @include('partials.customer-toast', ['message' => $t('Piece removed.','အထည်ကို စာရင်းမှ ဖယ်ပြီးပါပြီ။'), 'dismissLabel' => $label]) @endif
</main></body></html>