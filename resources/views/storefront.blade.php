<!doctype html>
<html lang="{{ session('customer.locale') === 'my' ? 'my' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $shopName }} | {{ $nawarat ? 'Nine Gems' : ($productDetail['name'] ?? ($isCollections ? 'Collections' : 'Jewellery')) }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div id="storefront-app" data-csrf-token="{{ csrf_token() }}" data-order-codes="{{ json_encode(auth()->check() && !auth()->user()->is_admin ? session('customer.order_selection', []) : [], JSON_THROW_ON_ERROR) }}" data-customer-signed-in="{{ auth()->check() && !auth()->user()->is_admin ? 'yes' : 'no' }}" data-nawarat="{{ json_encode($nawarat, JSON_THROW_ON_ERROR) }}" data-collections="{{ $isCollections ? 'yes' : 'no' }}" data-collection-banner="{{ $collectionBanner }}" data-product-detail="{{ json_encode($productDetail, JSON_THROW_ON_ERROR) }}" data-collection-items="{{ json_encode($collectionItems, JSON_THROW_ON_ERROR) }}" data-shop-name="{{ $shopName }}" data-shop-contact="{{ json_encode($shopContact, JSON_THROW_ON_ERROR) }}" data-featured-jewellery="{{ json_encode($featuredJewellery, JSON_THROW_ON_ERROR) }}"></div>
    @if (request()->routeIs('storefront') && auth()->check() && (session('customer_email_verified') || session('customer_signed_in')))
        @php
            $my = session('customer.locale') === 'my';
            $message = session('customer_email_verified')
                ? ($my ? 'အီးမေးလ် အတည်ပြုပြီးပါပြီ။' : 'Your email is verified.')
                : ($my ? 'အကောင့်ဝင်ရောက်ပြီးပါပြီ။' : 'Signed in successfully.');
        @endphp
        @include('partials.customer-toast', ['message' => $message, 'dismissLabel' => $my ? 'ပိတ်ရန်' : 'Dismiss message'])
    @endif
    @if (request()->routeIs('storefront.piece') && session('customer_order_added'))
        @include('partials.customer-toast', [
            'message' => session('customer.locale') === 'my' ? 'မှာယူမည့်စာရင်းထဲ ထည့်ပြီးပါပြီ။' : 'Added to your order.',
            'dismissLabel' => session('customer.locale') === 'my' ? 'ပိတ်ရန်' : 'Dismiss message',
        ])
    @endif
    @if (auth()->check() && !auth()->user()->is_admin)
        @php($inbox = app(\App\Services\CustomerInbox::class)->snapshot(auth()->user()))
        <template id="customer-inbox-en">@include('partials.customer-notifications', ['my' => false])</template>
        <template id="customer-inbox-my">@include('partials.customer-notifications', ['my' => true])</template>
    @endif
    <noscript><p>{{ $shopName }}</p><p><a href="{{ route('storefront.collections') }}">Collections</a></p></noscript>
</body>
</html>
