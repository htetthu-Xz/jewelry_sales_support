@php
    $navText = fn ($en, $mm) => $my ? $mm : $en;
    $navUser = auth()->user();
    $navCustomer = $navUser && ! $navUser->is_admin;
    $navCount = $navCustomer ? count((array) session(\App\Http\Controllers\CustomerOrderController::SELECTION, [])) : 0;
@endphp
<div class="storefront-nav-dock storefront-nav-dock--page is-over-content">
    <header class="storefront-header">
        <a href="{{ route('storefront') }}" class="storefront-brand"><span aria-hidden="true">◇</span>{{ $shopName }}</a>
        <nav aria-label="{{ $navText('Main navigation', 'ပင်မ လမ်းညွှန်') }}">
            <a href="{{ route('storefront') }}" class="storefront-home">{{ $navText('Home', 'ပင်မစာမျက်နှာ') }}</a>
            <a href="{{ route('storefront.collections') }}">{{ $navText('Collections', 'စုစည်းမှုများ') }}</a>
            <a href="{{ route('storefront.nawarat',['lang'=>$my?'my':'en']) }}">{{ $navText('Nine Gems','နဝရတ်ကိုးပါး') }}</a>
            @if ($navCustomer)
                <a href="{{ route('customer.account') }}" @if(request()->routeIs('customer.account', 'customer.orders.history*', 'verification.notice')) aria-current="page" @endif>{{ $navText('My account', 'ကျွန်ုပ်၏အကောင့်') }}</a>
                @if ($navCount)
                    <a class="co-count-link" href="{{ route('customer.orders.review') }}" @if(request()->routeIs('customer.orders.review')) aria-current="page" @endif>{{ $navText('Review order', 'အော်ဒါစစ်ဆေးရန်') }} <b>{{ $navCount }}</b></a>
                @endif
                <div class="storefront-inbox">@include('partials.customer-notifications', ['inbox' => app(\App\Services\CustomerInbox::class)->snapshot($navUser)])</div>
            @else
                <a href="{{ route('customer.login') }}" @if(request()->routeIs('customer.login', 'customer.register')) aria-current="page" @endif>{{ $navText('Sign in', 'အကောင့်ဝင်ရန်') }}</a>
            @endif
            <a class="storefront-nav-language" href="{{ request()->fullUrlWithQuery(['lang' => $my ? 'en' : 'my']) }}">{{ $navText('မြန်မာ', 'English') }}</a>
        </nav>
    </header>
</div>
