@php
    $t = fn ($en, $mm) => $my ? $mm : $en;
    $register = $screen === 'register';
    $title = $register ? $t('Create an account', 'အကောင့်ဖွင့်ပါ') : $t('Sign in', 'အကောင့်ဝင်ပါ');
    $notice = match (session('customer_notice')) {
        'throttled' => $t('Too many attempts. Try again in a minute.', 'အကြိမ်များလွန်းနေပါသည်။ တစ်မိနစ်ကြာမှ ပြန်စမ်းပါ။'),
        'session_expired' => $t('Your password changed. Sign in again.', 'စကားဝှက် ပြောင်းလဲထားသဖြင့် အကောင့်ပြန်ဝင်ပါ။'),
        'invalid' => $t('Email or password did not match.', 'အီးမေးလ် သို့မဟုတ် စကားဝှက် မမှန်ပါ။'),
        'verification_queued' => $t('Check your email shortly for the verification link.', 'အီးမေးလ် အတည်ပြုရန် ပို့ထားသောလင့်ခ်ကို စစ်ပါ။'),
        'verification_failed' => $t('Could not send the verification email. Please try again.', 'အတည်ပြုအီးမေးလ် ပို့မရပါ။ ပြန်စမ်းပါ။'),
        default => null,
    };
    $noticeIsError = in_array(session('customer_notice'), ['invalid', 'throttled', 'verification_failed', 'session_expired'], true);
    $pageRoute = match ($screen) { 'register' => 'customer.register', default => 'customer.login' };
@endphp
<!doctype html>
<html lang="{{ $my ? 'my' : 'en' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | {{ $shopName }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="ca">
    @include('partials.storefront-navigation')
    <main class="ca-main">
        <p class="ca-kicker">{{ $t('Customer access', 'ဖောက်သည်အကောင့်') }}</p>
        <div class="ca-intro">
            <h1>{{ $t('One account. Back to your pieces.', 'အကောင့်တစ်ခုနဲ့ သင့်အထည်တွေကို ပြန်ကြည့်ပါ။') }}</h1>
            @if ($canResume)
                <span class="ca-outline">{{ $selectionCount }} {{ $t('in your order', 'ခု ရွေးထားပါသည်') }}</span>
            @endif
        </div>

        <section class="ca-card" aria-labelledby="access-heading">
            <div class="ca-banner"><p class="ca-kicker">Shwe Nadi</p>
                <p>{{ $register ? $t('Welcome to the shop', 'ဆိုင်မှ ကြိုဆိုပါတယ်') : $t('Welcome back', 'ပြန်လည်ကြိုဆိုပါတယ်') }}</p>
            </div>
            <div class="ca-form-body">
                <a class="ca-outline" href="{{ $backUrl }}"><span aria-hidden="true">←</span> {{ $canResume ? $t('Back to your order', 'အော်ဒါသို့ ပြန်သွားရန်') : $t('Back to collections', 'အထည်များသို့ ပြန်သွားရန်') }}</a>
                <h2 id="access-heading">{{ $title }}</h2>

                @if ($notice)
                    <p class="ca-notice {{ $noticeIsError ? 'ca-error' : '' }}" role="{{ $noticeIsError ? 'alert' : 'status' }}">{{ $notice }}</p>
                @endif
                @if ($errors->any())
                    <ul class="ca-notice ca-error" role="alert">
                        @foreach ($errors->getMessages() as $field => $messages)
                            <li id="customer-error-{{ $field }}">{{ $messages[0] }}</li>
                        @endforeach
                    </ul>
                @endif

                    <p>{{ $register ? $t('Just the basics. We’ll ask for your phone at order review.', 'အခြေခံအချက်အလက်ပဲ လိုပါတယ်။ အော်ဒါတင်တဲ့အခါမှ ဖုန်းနံပါတ် တောင်းပါမယ်။') : ($canResume ? $t('Your selected pieces will be here when you return.', 'ရွေးထားတဲ့ အထည်တွေ မပျောက်ပါဘူး။') : $t('Sign in with your customer account.', 'သင့်ဖောက်သည်အကောင့်ဖြင့် ဝင်ပါ။')) }}</p>
                    <form method="post" action="{{ route($register ? 'customer.register.store' : 'customer.login.store') }}">
                        @csrf
                        @if ($register)
                            <label for="customer-name">{{ $t('Full name', 'အမည်အပြည့်အစုံ') }}</label>
                            <input id="customer-name" name="name" value="{{ old('name') }}" autocomplete="name" maxlength="100" required @error('name') aria-invalid="true" aria-describedby="customer-error-name" @enderror>
                        @endif
                        <label for="customer-email">{{ $t('Email address', 'အီးမေးလ်') }}</label>
                        <input id="customer-email" name="email" type="email" value="{{ old('email') }}" placeholder="you@example.com" autocomplete="{{ $register ? 'email' : 'username' }}" maxlength="255" required @error('email') aria-invalid="true" aria-describedby="customer-error-email" @enderror>
                        <label for="customer-password">{{ $t('Password', 'စကားဝှက်') }}</label>
                        <div class="ca-password">
                            <input id="customer-password" name="password" type="password" autocomplete="{{ $register ? 'new-password' : 'current-password' }}" @if ($register) minlength="8" maxlength="72" @endif required @error('password') aria-invalid="true" aria-describedby="customer-error-password" @enderror>
                            <button type="button" hidden data-password-toggle data-hide-label="{{ $t('Hide', 'ဖျောက်ရန်') }}" aria-controls="customer-password" aria-pressed="false">{{ $t('Show', 'ပြရန်') }}</button>
                        </div>
                        <button class="ca-submit" type="submit">{{ $title }}</button>
                    </form>
                    <p class="ca-switch">{{ $register ? $t('Already registered?', 'အကောင့်ရှိပြီးသားလား။') : $t('New to Shwe Nadi?', 'အကောင့်မရှိသေးဘူးလား။') }}
                        <a href="{{ route($register ? 'customer.login' : 'customer.register') }}">{{ $register ? $t('Sign in', 'အကောင့်ဝင်ရန်') : $t('Create an account', 'အကောင့်ဖွင့်ရန်') }}</a>
                    </p>
            </div>
        </section>
            <p class="ca-foot">{{ $t('Email verification is required before sending your first order.', 'ပထမဆုံး အော်ဒါမတင်မီ အီးမေးလ် အတည်ပြုရန် လိုအပ်ပါသည်။') }}</p>
    </main>
</body>
</html>
