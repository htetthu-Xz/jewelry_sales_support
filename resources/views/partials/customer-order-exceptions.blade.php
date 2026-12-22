@if ($cancel || in_array($selected->status,['requested','quoted','accepted'],true))
    <section class="mo-quote mo-exception">
        <h3>{{ $t('Cancellation request','အော်ဒါပယ်ဖျက်ရန် တောင်းဆိုမှု') }}</h3>
        @if ($cancel)
            <p class="mo-note"><strong>{{ match($cancel->status) {
                'pending' => $t('Awaiting shop review','ဆိုင်မှ စစ်ဆေးရန် စောင့်ဆိုင်းနေသည်'),
                'approved' => $t('Cancellation approved','ပယ်ဖျက်မှု အတည်ပြုပြီး'),
                default => $t('Cancellation rejected','ပယ်ဖျက်မှု ငြင်းပယ်ထားသည်'),
            } }}</strong><br>{{ $cancel->decision_reason ?? $cancel->reason }}</p>
        @endif
        @if (($cancel?->status !== 'pending') && in_array($selected->status,['requested','quoted','accepted'],true))
            <details><summary>{{ $t('Request cancellation','ပယ်ဖျက်ရန် တောင်းဆိုမည်') }}</summary>
                <p>{{ $t('The shop must approve the request; submitting it does not cancel your order. Paid orders cannot be cancelled.','ဆိုင်မှ အတည်ပြုပြီးမှ အော်ဒါပယ်ဖျက်နိုင်ပါသည်။ ငွေချေပြီးသော အော်ဒါများ ပယ်ဖျက်၍ မရပါ။') }}</p>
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
    @include('partials.customer-toast',['message'=>($errors->has('exception') || $errors->has('reason')) ? $t($errors->first('exception') ?: $errors->first('reason'), 'ပယ်ဖျက်ရန် တောင်းဆိုမှု မအောင်မြင်ပါ။ အခြေအနေနှင့် အကြောင်းပြချက်ကို ပြန်စစ်ပေးပါ။') : ($t('Cancellation request submitted.','ပယ်ဖျက်ရန် တောင်းဆိုမှု တင်ပြီးပါပြီ။')),'dismissLabel'=>$t('Dismiss message','ပိတ်ရန်'),'isError'=>$errors->has('exception')||$errors->has('reason')])
@endif
