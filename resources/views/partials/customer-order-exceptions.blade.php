@if ($cancel || (!$paid && in_array($selected->status,['requested','quoted','accepted'],true)))
    <section class="mo-quote mo-exception">
        <h3>{{ $t('Cancellation request','အော်ဒါပယ်ဖျက်ရန် တောင်းဆိုမှု') }}</h3>
        @if ($cancel)
            <p class="mo-note"><strong>{{ match($cancel->status) {
                'pending' => $t('Awaiting shop review','ဆိုင်မှ စစ်ဆေးရန် စောင့်ဆိုင်းနေသည်'),
                'approved' => $t('Cancellation approved','ပယ်ဖျက်မှု အတည်ပြုပြီး'),
                default => $t('Cancellation rejected','ပယ်ဖျက်မှု ငြင်းပယ်ထားသည်'),
            } }}</strong><br>{{ $cancel->decision_reason ?? $cancel->reason }}</p>
            @if ($cancel->status === 'pending')<p>{{ $t('Your order is still active until the shop decides. Check notifications or My Orders for the outcome.', 'ဆိုင်က မဆုံးဖြတ်မီ အော်ဒါအတည်ဖြစ်နေဆဲပါ။ ရလဒ်ကို အသိပေးချက် သို့မဟုတ် အော်ဒါစာမျက်နှာတွင် စစ်ဆေးပါ။') }}</p>@elseif ($cancel->status === 'rejected' && !$paid && in_array($selected->status,['requested','quoted','accepted'],true))<p>{{ $t('Your order is still active. Follow the current order instructions and deadline.', 'အော်ဒါအတည်ဖြစ်နေဆဲပါ။ လက်ရှိအော်ဒါညွှန်ကြားချက်နှင့် သတ်မှတ်ချိန်အတိုင်း ဆောင်ရွက်ပါ။') }}</p>@endif
        @endif
        @if (!$paid && ($cancel?->status !== 'pending') && in_array($selected->status,['requested','quoted','accepted'],true))
            <details><summary>{{ $t('Request cancellation','ပယ်ဖျက်ရန် တောင်းဆိုမည်') }}</summary>
                <p>{{ $t('The shop must approve the request; submitting it does not cancel your order. Wait for the decision and do not assume the order is cancelled. Paid orders cannot be cancelled.', 'ဆိုင်မှ အတည်ပြုမှသာ အော်ဒါပယ်ဖျက်ပါမည်။ တောင်းဆိုရုံဖြင့် မပယ်ဖျက်သေးပါ။ ဆုံးဖြတ်ချက်ကို စောင့်ပါ။ ငွေချေပြီးသောအော်ဒါကို ပယ်ဖျက်၍မရပါ။') }}</p>
                <form method="post" action="{{ route('customer.orders.cancel',$selected->reference) }}">
                    @csrf
                    <label>{{ $t('Reason','အကြောင်းရင်း') }}<textarea name="reason" rows="3" required maxlength="350"></textarea></label>
                    <button type="submit" class="mo-accept-button">{{ $t('Submit cancellation request','ပယ်ဖျက်ရန် တောင်းဆိုမှု တင်မည်') }}</button>
                </form>
            </details>
        @endif
    </section>
@endif
@if ($events)
    <section class="mo-quote mo-exception"><h3>{{ $t('Order updates','အော်ဒါ အခြေအနေ') }}</h3>
        @foreach ($events as $event)
            <p class="mo-note">{{ $event->reason }}
              @if(isset($event->details['eta']))<br>{{ $t('Revised delivery estimate','ပြင်ဆင်ထားသော ပို့ဆောင်ချိန်') }}: {{ \Carbon\CarbonImmutable::parse($event->details['eta'])->setTimezone('Asia/Yangon')->format('d M Y, g:i A') }} ({{ $t('Yangon time','ရန်ကုန်အချိန်') }}) @endif
              @if(isset($event->details['address']))<br>{{ $t('Updated address','ပြင်ဆင်ထားသော လိပ်စာ') }}: {{ $event->details['address'] }} @endif
            </p>
        @endforeach
    </section>
@endif
@if(session('exception_notice') || $errors->has('exception') || $errors->has('reason'))
    @include('partials.customer-toast',['message'=>($errors->has('exception') || $errors->has('reason')) ? match ($errors->first('exception')) { 'This order is closed.' => $t('This order is closed.', 'ဤအော်ဒါပိတ်ပြီးပါပြီ။'), 'Paid orders cannot be cancelled.' => $t('Paid orders cannot be cancelled.', 'ငွေချေပြီးသော အော်ဒါကို ပယ်ဖျက်၍မရပါ။'), 'A cancellation request is already under review.' => $t('A cancellation request is already under review.', 'ပယ်ဖျက်ရန် တောင်းဆိုမှုကို စစ်ဆေးနေဆဲပါ။'), default => $errors->has('reason') ? $t('Enter a cancellation reason (up to 350 characters).', 'ပယ်ဖျက်လိုသည့် အကြောင်းပြချက်ကို စာလုံး ၃၅၀ အတွင်း ရေးပါ။') : $t($errors->first('exception'), 'အော်ဒါအခြေအနေကို ပြန်စစ်ပါ။ လောလောဆယ် ပယ်ဖျက်၍မရပါ။') } : ($t('Cancellation request submitted.','ပယ်ဖျက်ရန် တောင်းဆိုမှု တင်ပြီးပါပြီ။')),'dismissLabel'=>$t('Dismiss message','ပိတ်ရန်'),'isError'=>$errors->has('exception')||$errors->has('reason')])
@endif
