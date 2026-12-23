@php
    $t = fn ($en, $mm) => $my ? $mm : $en;
    $verified = $customer->hasVerifiedEmail();
    $initials = collect(preg_split('/\s+/u', trim($customer->name), -1, PREG_SPLIT_NO_EMPTY) ?: [])
        ->take(2)->map(fn ($part) => mb_substr($part, 0, 1))->implode('');
    $notice = match (session('customer_notice')) {
        'verification_queued' => $t('Check your email shortly for the verification link.', 'အတည်ပြုလင့်ခ်အတွက် အီးမေးလ်ကို ခဏနေ စစ်ကြည့်ပါ။'),
        'verification_failed' => $t('Could not queue the verification email. Please try again.', 'အတည်ပြုအီးမေးလ် ပို့ရန် မအောင်မြင်ပါ။ ထပ်ကြိုးစားပါ။'),
        default => null,
    };
    $fields = [
        'current_password' => $t('Current password', 'လက်ရှိ စကားဝှက်'),
        'password' => $t('New password', 'စကားဝှက်အသစ်'),
        'password_confirmation' => $t('Confirm new password', 'စကားဝှက်အသစ် အတည်ပြုရန်'),
    ];
@endphp
<!doctype html>
<html lang="{{ $my ? 'my' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $t('Your profile', 'သင့်ပရိုဖိုင်') }} | {{ $shopName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ca ca-profile">
    @include('partials.storefront-navigation')
    <main class="ca-profile-main">
        <p class="ca-kicker">{{ $t('Customer profile', 'ဝယ်ယူသူ ပရိုဖိုင်') }}</p>
        <h1 class="mo-profile-title">{{ $t('My account', 'ကျွန်ုပ်၏အကောင့်') }}</h1>
        <p class="mo-profile-subtitle">{{ $t('Manage your profile and follow your orders.', 'ပရိုဖိုင်နှင့် အော်ဒါများကို ကြည့်ရှုနိုင်ပါသည်။') }}</p>
        <div class="ca-profile-grid mo-profile-card">
            <section class="ca-profile-identity" aria-labelledby="profile-name">
                <p class="ca-kicker">{{ $t('Your profile', 'သင့်ပရိုဖိုင်') }}</p>
                <div class="ca-profile-monogram" aria-hidden="true">{{ mb_strtoupper($initials) }}</div>
                <h1 id="profile-name">{{ $customer->name }}</h1>
                <p class="ca-profile-email">{{ $customer->email }}</p>
                @if ($verified)
                    <span class="ca-profile-badge"><span aria-hidden="true">✓</span> {{ $t('Email verified', 'အီးမေးလ် အတည်ပြုပြီး') }}</span>
                @else
                    <p class="ca-profile-unverified">{{ $t('Verify your email before placing your first order.', 'ပထမဆုံး အမှာစာမတင်မီ အီးမေးလ် အတည်ပြုပါ။') }}</p>
                    @if ($notice)
                        <p class="ca-profile-unverified" role="{{ session('customer_notice') === 'verification_failed' ? 'alert' : 'status' }}">{{ $notice }}</p>
                    @endif
                    <form method="post" action="{{ route('verification.send') }}">
                        @csrf
                        <button class="ca-outline" type="submit">{{ $t('Resend verification link', 'အတည်ပြုလင့်ခ် ပြန်ပို့ရန်') }}</button>
                    </form>
                @endif
            <form class="ca-profile-signout mo-profile-signout" method="post" action="{{ route('customer.logout') }}">
                    @csrf
                    <button class="ca-outline" type="submit">{{ $t('Sign out', 'အကောင့်မှထွက်ရန်') }} <span aria-hidden="true">↗</span></button>
                </form>
            </section>
            <div class="mo-profile-actions">
            <form class="mo-profile-orders" method="get" action="{{ route('customer.orders.history') }}">
                <button type="submit"><span class="profile-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="4" width="14" height="16" rx="2"/><path d="M9 4V2m6 2V2M8 9h8m-8 4h8m-8 4h5"/></svg></span><span class="profile-action-copy"><strong>{{ $t('My Orders', 'ကျွန်ုပ်၏ အော်ဒါများ') }}</strong><small>{{ $t('Track quote requests and orders.', 'သင့်အော်ဒါနှင့် ဈေးနှုန်းတောင်းဆိုချက်များကို ကြည့်ရှုရန်။') }}</small></span><span class="profile-action-arrow" aria-hidden="true">→</span></button>
            </form>
            <details class="ca-profile-security mo-profile-security" @if ($errors->any()) open @endif>
                <summary><span class="profile-action-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3"/></svg></span><span class="profile-action-copy"><strong>{{ $t('Change password', 'စကားဝှက် ပြောင်းရန်') }}</strong><small>{{ $t('Update your account password.', 'သင့်အကောင့်ကို လုံခြုံအောင် စကားဝှက်အသစ် သတ်မှတ်ရန်') }}</small></span><span class="profile-action-arrow" aria-hidden="true">⌄</span></summary>
                <p>{{ $t('Enter your current password to set a new one.', 'စကားဝှက်အသစ် သတ်မှတ်ရန် လက်ရှိစကားဝှက်ကို ထည့်ပါ။') }}</p>
                <form method="post" action="{{ route('customer.password.update') }}">
                    @csrf
                    @method('PATCH')
                    @foreach ($fields as $field => $label)
                        <label for="profile-{{ $field }}">{{ $label }}</label>
                        <div class="ca-password">
                            <input id="profile-{{ $field }}" type="password" name="{{ $field }}" autocomplete="{{ $field === 'current_password' ? 'current-password' : 'new-password' }}" @if($field !== 'current_password') minlength="8" maxlength="72" @endif required @error($field) aria-invalid="true" aria-describedby="profile-error-{{ $field }}" @enderror>
                            <button type="button" hidden data-password-toggle data-hide-label="{{ $t('Hide', 'ဖျောက်ရန်') }}" aria-controls="profile-{{ $field }}" aria-pressed="false">{{ $t('Show', 'ပြရန်') }}</button>
                        </div>
                        @error($field)<p class="ca-profile-field-error" id="profile-error-{{ $field }}" role="alert">{{ $message }}</p>@enderror
                    @endforeach
                    <button class="ca-submit" type="submit">{{ $t('Update password', 'စကားဝှက် သိမ်းရန်') }}</button>
                </form>
            </details>
            </div>
        </div>
    </main>
    @if (session('customer_password_updated'))
        @include('partials.customer-toast', [
            'message' => $t('Your password was updated.', 'စကားဝှက် ပြောင်းပြီးပါပြီ။'),
            'dismissLabel' => $t('Dismiss message', 'ပိတ်ရန်'),
        ])
    @endif
</body>
</html>
