@php
    $nt = fn ($en, $mm) => $my ? $mm : $en;
    $unread = $inbox['unread'];
@endphp
<details class="customer-bell" data-customer-bell>
    <summary aria-label="{{ $nt('Notifications', 'အသိပေးချက်များ') }}{{ $unread ? ', '.$unread.' '.$nt('unread', 'မဖတ်ရသေး') : '' }}">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.45" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/></svg>
        @if ($unread)<span class="customer-bell-count" data-unread-count="{{ $unread }}" aria-hidden="true">{{ $unread }}</span>@endif
    </summary>
    <section class="customer-inbox" aria-label="{{ $nt('Notifications', 'အသိပေးချက်များ') }}">
        <div class="customer-inbox-head">
            <h2>{{ $nt('Notifications', 'အသိပေးချက်များ') }}</h2>
            @if ($unread)<span>{{ $unread }} {{ $nt('unread', 'မဖတ်ရသေး') }}</span>@endif
        </div>
        <div class="customer-inbox-items">
            @forelse ($inbox['items'] as $notification)
                @php
                    [$category, $title, $detail, $icon] = match ($notification->type) {
                        \App\Services\CustomerInbox::ORDER_RECEIVED => [
                            $nt('Order update', 'အော်ဒါအခြေအနေ'), $nt('Quote request received', 'ဈေးနှုန်းတောင်းဆိုချက် လက်ခံရရှိပါပြီ'),
                            $nt('The shop is reviewing your request.', 'ဆိုင်မှ သင့်တောင်းဆိုချက်ကို စစ်ဆေးနေပါသည်။'), '◇',
                        ],
                        \App\Services\CustomerInbox::EMAIL_VERIFIED => [
                            $nt('Account', 'အကောင့်'), $nt('Email verified', 'အီးမေးလ် အတည်ပြုပြီးပါပြီ'),
                            $nt('Your email address has been verified.', 'သင့်အီးမေးလ်ကို အတည်ပြုပြီးပါပြီ။'), '✓',
                        ],
                        \App\Services\CustomerInbox::QUOTE_READY => [
                            $nt('Order update', 'အော်ဒါအခြေအနေ'), $nt('Quote ready', 'ဈေးနှုန်း ရရှိပါပြီ'),
                            $nt('Open My Orders to see your quote.', 'ဈေးနှုန်းကြည့်ရန် သင့်အော်ဒါကို ဖွင့်ပါ။'), '◇',
                        ],
                        \App\Services\CustomerInbox::QUOTE_EXPIRED => [
                            $nt('Order update', 'အော်ဒါ အခြေအနေ'), $nt('Quote expired', 'ဈေးနှုန်း အချိန်ကုန်ဆုံးပြီ'),
                            $nt('Request a new quote in My Orders if you still want these pieces.', 'အထည်များကို ဝယ်ယူလိုသေးပါက My Orders တွင် ဈေးနှုန်းအသစ် တောင်းဆိုနိုင်ပါသည်။'), '!',
                        ],
                        \App\Services\CustomerInbox::COD_DISPATCHED => [
                            $nt('Order update', 'အော်ဒါအသိပေးချက်'), $nt('Out for delivery', 'ပို့ဆောင်နေပါသည်'),
                            $nt('Have the cash ready for handover.', 'လက်ခံချိန်တွင် ပေးချေရန် ငွေသား အဆင်သင့်ထားပါ။'), '→',
                        ],
                        \App\Services\CustomerInbox::COD_DELIVERED => [
                            $nt('Order update', 'အော်ဒါအသိပေးချက်'), $nt('Delivered and paid', 'ပို့ဆောင်ပြီး ငွေချေပြီးပါပြီ'),
                            $nt('Your paid receipt is in My Orders.', 'ငွေချေပြေစာကို My Orders တွင် ကြည့်နိုင်ပါသည်။'), '✓',
                        ],
                        \App\Services\CustomerInbox::PICKUP_PAID => [
                            $nt('Order update','အော်ဒါ အခြေအနေ'), $nt('Payment verified','ငွေပေးချေမှု အတည်ပြုပြီး'),
                            $nt('Your jewellery is ready for pickup.','ဆိုင်တွင် ပစ္စည်းလာယူနိုင်ပါပြီ။'), '✓',
                        ],
                        \App\Services\CustomerInbox::PICKUP_COLLECTED => [
                            $nt('Order update','အော်ဒါ အခြေအနေ'), $nt('Collected and paid','ငွေချေပြီး ပစ္စည်းလက်ခံပြီး'),
                            $nt('Your paid receipt is in My Orders.','ပြေစာကို My Orders တွင် ကြည့်နိုင်ပါသည်။'), '✓',
                        ],
                        \App\Services\CustomerInbox::PICKUP_REVIEW => [
                            $nt('Order update','အော်ဒါ အခြေအနေ'), match ($notification->data['event'] ?? null) {
                                'reject' => $nt('Payment reference rejected','ငွေလွှဲအမှတ်စဉ် ငြင်းပယ်ထားသည်'),
                                'unresolved' => $nt('Payment review needs attention','ငွေပေးချေမှု ထပ်မံစစ်ဆေးရန် လိုအပ်သည်'),
                                default => $nt('Payment review updated','ငွေပေးချေမှု အခြေအနေ ပြောင်းလဲခဲ့သည်'),
                            },
                            $nt('Open My Orders for details.','အသေးစိတ်ကို My Orders တွင် ကြည့်ပါ။'), '!',
                        ],
                        \App\Services\CustomerInbox::PICKUP_EXPIRED => [
                            $nt('Order update','အော်ဒါ အခြေအနေ'), $nt('Payment expired','ငွေချေချိန်ကျော်လွန်'),
                            $nt('The unpaid order is closed.','ငွေမချေရသေးသော အော်ဒါပိတ်ပြီးပါပြီ။'), '!',
                        ],
                        \App\Services\CustomerInbox::PICKUP_SOLD => [
                            $nt('Order update','အော်ဒါ အခြေအနေ'), $nt('Pieces sold','အထည်ရောင်းပြီးပါပြီ'),
                            $nt('This order is closed. Do not transfer money.','အော်ဒါပိတ်ပြီးပါပြီ။ ငွေမလွှဲပါနှင့်။'), '!',
                        ],
                        \App\Services\CustomerInbox::ORDER_EXCEPTION => [
                            $nt('Order update','အော်ဒါ အခြေအနေ'), $nt('Order updated','အော်ဒါ ပြင်ဆင်ပြီး'),
                            $nt('Open My Orders for details.','အသေးစိတ်ကို My Orders တွင် ကြည့်ပါ။'), '!',
                        ],
                        default => [$nt('Update', 'အသိပေးချက်'), $nt('You have an update', 'အသိပေးချက်အသစ်'), '', '•'],
                    };
                @endphp
                <form method="post" action="{{ route('customer.notifications.open', ['id' => $notification->id]) }}">
                    @csrf
                    <button type="submit" class="customer-inbox-row {{ $notification->read_at ? '' : 'is-unread' }}">
                        <span class="customer-inbox-icon" aria-hidden="true">{{ $icon }}</span>
                        <span><small>{{ $category }} · {{ $notification->created_at->copy()->setTimezone('Asia/Yangon')->format('d M, g:i A') }}</small>
                            <strong>{{ $title }}</strong><span class="customer-inbox-description">{{ $detail }}</span></span>
                        <span aria-hidden="true">↗</span>
                    </button>
                </form>
            @empty
                <p class="customer-inbox-empty">{{ $nt('No notifications yet.', 'အသိပေးချက် မရှိသေးပါ။') }}</p>
            @endforelse
        </div>
    </section>
</details>
