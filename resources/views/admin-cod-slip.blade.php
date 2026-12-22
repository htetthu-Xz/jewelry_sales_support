@php
 $my = request()->query('lang') === 'my';
 $t = fn ($en, $mm) => $my ? $mm : $en;
 $money = fn ($n) => preg_replace('/(?<=\d)(?=(\d{3})+(?!\d))/', ',', (string) $n).' MMK';
@endphp
<!doctype html><html lang="{{ $my ? 'my' : 'en' }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>COD Delivery Slip | {{ $reference }}</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
*{box-sizing:border-box}body{margin:0;background:#eeeae4;color:#211a15;font:15px Arial,sans-serif;padding:20px}main{max-width:760px;margin:auto;background:white;border:1px solid #cfc9c2;padding:34px 40px}.toolbar{max-width:760px;margin:0 auto 12px;display:flex;gap:8px;justify-content:flex-end}.toolbar a,.toolbar button{border:1px solid #aa8a70;padding:8px 12px;border-radius:4px;background:white;color:#39291c}small{font-size:12px;letter-spacing:.1em}header{display:flex;justify-content:space-between;border-bottom:2px solid #30261e;padding-bottom:14px;align-items:flex-start;gap:10px}h1{font:38px Georgia;margin:9px 0 5px}h2{font:21px Georgia;margin:0 0 9px}p{margin:6px 0;line-height:1.4}.badge{border:2px solid #31271e;padding:8px 12px;font-weight:bold;letter-spacing:.1em}.meta{display:grid;grid-template-columns:1fr 1fr;gap:18px;padding:15px 0;border-bottom:1px solid #ccc;overflow-wrap:anywhere}.meta b{display:block;margin-top:6px}table{width:100%;border-collapse:collapse;margin-top:14px;text-align:left}th,td{padding:8px 0;border-bottom:1px solid #ddd}th:last-child,td:last-child{text-align:right;white-space:nowrap}tr{break-inside:avoid}.cash{display:flex;justify-content:space-between;gap:10px;border-top:2px solid #30261e;padding-top:11px;font:23px Georgia}.sign{border:1px solid #b8b1aa;padding:14px 16px;margin-top:18px;break-inside:avoid}.fields{display:grid;grid-template-columns:1fr 1fr;gap:22px;margin-top:13px}.fields span{display:block;border-top:1px solid #777;padding-top:8px;margin-top:16px;font-size:13px}footer{margin-top:18px;color:#4b433d;font-size:12px}
@media(max-width:575px){body{padding:10px}main{padding:18px}h1{font-size:25px}.cash{font-size:18px}.meta{gap:10px}}
@media print{@page{margin:13mm}body{background:white;padding:0}.toolbar{display:none}main{border:0;max-width:none;padding:0}thead{display:table-header-group}}
</style></head><body>
<nav class="toolbar" aria-label="Delivery slip">
<a href="{{ route('admin.orders.show', $order->reference) }}">{{ $t('Back to order', 'အော်ဒါသို့ ပြန်သွားရန်') }}</a>
<button type="button" data-print-cod-slip>{{ $t('Print delivery slip', 'ပို့ဆောင်စာရွက် ထုတ်ရန်') }}</button>
</nav>
<main>
<header><div><small>{{ $shop['name'] }}</small><h1>{{ $t('COD Delivery Slip', 'COD ပို့ဆောင်စာရွက်') }}</h1><p>{{ $t('Order','အော်ဒါ') }} {{ $reference }} · {{ $order->delivery_city }} {{ $t('local delivery','မြို့တွင်းပို့ဆောင်မှု') }}</p></div><span class="badge">{{ $t('UNPAID','ငွေမချေရသေး') }}</span></header>
<div class="meta"><div><small>{{ $t('DELIVER TO', 'ပို့ဆောင်ရမည့် လိပ်စာ') }}</small><b>{{ $customer }}</b><p>{{ $order->delivery_address }}, {{ $order->delivery_city }}<br>{{ $order->contact_phone }}</p></div>
<div><small>{{ $t('DELIVER BY · YANGON TIME', 'ပို့ဆောင်ရမည့်အချိန် · ရန်ကုန်စံတော်ချိန်') }}</small><b>{{ $due }}</b><p>{{ $t('Cash on delivery · Free local delivery', 'အိမ်အရောက် ငွေသားချေ · ပို့ခအခမဲ့') }}</p></div></div>
<table><thead><tr><th>{{ $t('Jewellery', 'အထည်') }}</th><th>{{ $t('Qty', 'အရေအတွက်') }}</th><th>{{ $t('Amount', 'တန်ဖိုး') }}</th></tr></thead><tbody>
@foreach ($quote['items'] as $line)<tr><td>{{ $line['name'] }}</td><td>1</td><td>{{ $money($line['total']) }}</td></tr>@endforeach
@if ((string) $quote['discount'] !== '0')<tr><td>{{ $t('Discount', 'လျှော့ဈေး') }}</td><td></td><td>-{{ $money($quote['discount']) }}</td></tr>@endif
<tr><td>{{ $t('Delivery fee', 'ပို့ခ') }}</td><td></td><td>0 MMK</td></tr></tbody></table>
<p class="cash"><span>{{ $t('Cash to collect', 'ကောက်ခံရမည့်ငွေ') }}</span><strong>{{ $money($quote['total']) }}</strong></p>
<section class="sign"><h2>{{ $t('At handover', 'လွှဲပြောင်းချိန်') }}</h2><p>□ {{ $t('Jewellery handed over', 'အထည်လွှဲပြီး') }} &nbsp;&nbsp; □ {{ $t('Full cash received', 'ငွေအပြည့်ရရှိပြီး') }}</p>
<div class="fields"><span>{{ $t('Received by / signature', 'လက်ခံသူ / လက်မှတ်') }}</span><span>{{ $t('Collected by / date and time', 'ငွေလက်ခံသူ / ရက်စွဲနှင့်အချိန်') }}</span></div></section>
<footer>{{ $t('Delivery slip only. The PAID receipt appears in My Orders after the shop confirms cash collection.', 'ဤစာရွက်သည် ပို့ဆောင်ရန်သာ ဖြစ်ပါသည်။ ငွေရရှိကြောင်း ဆိုင်မှ အတည်ပြုပြီးမှ ကျွန်ုပ်၏အော်ဒါများ တွင် ငွေချေပြေစာ ပေါ်လာပါမည်။') }}</footer>
</main></body></html>
