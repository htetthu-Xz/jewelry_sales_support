// Translate known domain failures without changing server validation or business rules.
const domainMessages = {
    "A customer request is required before sending a new quote. Refresh to review this order.": "ဈေးနှုန်းအသစ် မပို့မီ ဖောက်သည်က ပြန်တောင်းရန် လိုအပ်ပါသည်။ အော်ဒါစာမျက်နှာ ပြန်ဖွင့်ပါ။",
    "Stock, pricing or shop rates changed. Refresh the order before sending the quote.": "အထည်စာရင်း သို့မဟုတ် ဆိုင်ဈေးနှုန်း ပြောင်းလဲသွားပါသည်။ ဈေးနှုန်းမပို့မီ အော်ဒါကို ပြန်ဖွင့်ပါ။",
    "Confirm that the delivery address is eligible for local COD.": "မြို့တွင်း COD ပို့ဆောင်နိုင်သော လိပ်စာဖြစ်ကြောင်း အတည်ပြုပါ။",
    "The customer needs a verified email before you can send a quote.": "ဈေးနှုန်းမပို့မီ ဖောက်သည်၏ အီးမေးလ် အတည်ပြုပြီးဖြစ်ရန် လိုအပ်ပါသည်။",
    "Choose available pieces with complete pricing.": "ဈေးနှုန်းအချက်အလက် ပြည့်စုံပြီး ရနိုင်သော အထည်များကို ရွေးချယ်ပါ။",
    "Explain the removed pieces before sending a revised quote.": "ဈေးနှုန်းအသစ် မပို့မီ အထည်ဖယ်ရှားရသည့် အကြောင်းရင်း ရေးပါ။",
    "The quote total must be greater than zero.": "စုစုပေါင်း ဈေးနှုန်းသည် သုညထက် ကြီးရပါမည်။",
    "The quote queue must use the same database as the orders.": "ဈေးနှုန်းပေးပို့မှုစနစ် ပြင်ဆင်ချက် မမှန်ပါ။ စနစ်တာဝန်ရှိသူထံ အကြောင်းကြားပါ။",
    "This order does not have an accepted pickup quote.": "ဤအော်ဒါတွင် လက်ခံထားသည့် ဆိုင်လာယူမည့် ဈေးနှုန်းမရှိပါ။",
    "This order changed. Refresh before paying.": "အော်ဒါအခြေအနေ ပြောင်းလဲသွားပါသည်။ ငွေမချေမီ စာမျက်နှာ ပြန်ဖွင့်ပါ။",
    "Payment reference cannot be submitted for this order right now.": "ဤအော်ဒါအတွက် လောလောဆယ် ငွေလွှဲအမှတ်စဉ် တင်၍မရပါ။",
    "Payment account changed or is not configured. Check the current details.": "ငွေလက်ခံအကောင့် ပြောင်းလဲသွားသည် သို့မဟုတ် မသတ်မှတ်ရသေးပါ။ လက်ရှိအချက်အလက်ကို ပြန်စစ်ပါ။",
    "The 24-hour payment deadline expired.": "၂၄ နာရီ ငွေချေရမည့် သတ်မှတ်ချိန် ကျော်လွန်သွားပါသည်။",
    "This payment reference has already been submitted. Contact the shop if necessary.": "ဤငွေလွှဲအမှတ်စဉ်ကို တင်သွင်းထားပြီးဖြစ်ပါသည်။ လိုအပ်ပါက ဆိုင်ကို ဆက်သွယ်ပါ။",
    "This order changed. Refresh before reviewing.": "အော်ဒါအခြေအနေ ပြောင်းလဲသွားပါသည်။ ငွေချေမှု မစစ်ဆေးမီ စာမျက်နှာ ပြန်ဖွင့်ပါ။",
    "This payment review is no longer active.": "ဤငွေချေမှု စစ်ဆေးချက်သည် လက်ရှိအသုံးမဝင်တော့ပါ။ အော်ဒါကို ပြန်စစ်ပါ။",
    "Confirm that no funds were received before rejecting.": "ငွေမရရှိကြောင်း အတည်ပြုပြီးမှ ငွေလွှဲအမှတ်စဉ်ကို ငြင်းပယ်ပါ။",
    "This order changed. Reopen it before recording payment.": "အော်ဒါအခြေအနေ ပြောင်းလဲသွားပါသည်။ ငွေချေမှု မမှတ်တမ်းတင်မီ စာမျက်နှာ ပြန်ဖွင့်ပါ။",
    "Resolve the recorded payment issue before settlement.": "ငွေချေမှု မအတည်ပြုမီ မှတ်တမ်းတင်ထားသော ငွေချေမှုပြဿနာကို ဖြေရှင်းပါ။",
    "No timely payment reference is available for verification.": "သတ်မှတ်ချိန်အတွင်း တင်ထားသော ငွေလွှဲအမှတ်စဉ် မရှိပါ။",
    "The merchant payment must match the full order total exactly.": "ငွေလက်ခံအကောင့်တွင် ဝင်သည့် ငွေပမာဏသည် အော်ဒါစုစုပေါင်းနှင့် အတိအကျ တူရပါမည်။",
    "Cash settlement is not available while payment is overdue or under review.": "ငွေချေချိန် ကျော်လွန်နေခြင်း သို့မဟုတ် ငွေချေမှု စစ်ဆေးနေခြင်းကြောင့် ငွေသားဖြင့် အတည်ပြု၍မရပါ။",
    "Confirm full payment before collection.": "အထည်မလွှဲပေးမီ ငွေအပြည့်အဝ ရရှိကြောင်း အတည်ပြုပါ။",
    "Mark this order as dispatched before confirming delivery.": "အထည်လွှဲပေးပြီးကြောင်း မအတည်ပြုမီ ပို့ဆောင်ရန်ထွက်ခွာပြီးကြောင်း မှတ်တမ်းတင်ပါ။",
    "Confirm the full cash amount shown on the order.": "အော်ဒါတွင် ဖော်ပြထားသည့် ငွေသားပမာဏ အပြည့်အဝ ရရှိကြောင်း အတည်ပြုပါ။",
    "This order does not have an accepted COD quote.": "ဤအော်ဒါတွင် လက်ခံထားသည့် COD ဈေးနှုန်းမရှိပါ။",
    "The order changed. Refresh before continuing.": "အော်ဒါအခြေအနေ ပြောင်းလဲသွားပါသည်။ ဆက်မလုပ်မီ စာမျက်နှာ ပြန်ဖွင့်ပါ။",
    "The acceptance changed. Refresh the order before continuing.": "လက်ခံထားသည့် ဈေးနှုန်း ပြောင်းလဲသွားပါသည်။ ဆက်မလုပ်မီ အော်ဒါကို ပြန်ဖွင့်ပါ။",
    "No unpaid pickup order to reconcile.": "စစ်ဆေးဖြေရှင်းရန် ငွေမချေရသေးသော ဆိုင်လာယူမည့် အော်ဒါမရှိပါ။",
    "Confirm no outstanding funds or unresolved transfer before resolving.": "စစ်ဆေးရန်ကျန်သော ငွေလွှဲမှု သို့မဟုတ် ငွေပမာဏမရှိကြောင်း အတည်ပြုပါ။",
    "An unresolved payment issue is already recorded.": "မဖြေရှင်းရသေးသော ငွေချေမှုပြဿနာကို မှတ်တမ်းတင်ထားပြီးဖြစ်ပါသည်။",
    "The payment window expired; the order cannot be reopened.": "ငွေချေရမည့် သတ်မှတ်ချိန် ကျော်လွန်သဖြင့် အော်ဒါကို ပြန်ဖွင့်၍မရပါ။",
    "Resolve the recorded payment issue before releasing stock.": "ချန်ထားသော အထည်များကို ပြန်မရောင်းမီ ငွေချေမှုပြဿနာကို ဖြေရှင်းပါ။",
    "Paid orders cannot be cancelled, closed or revised.": "ငွေချေပြီးသော အော်ဒါကို ပယ်ဖျက်ခြင်း၊ ပိတ်ခြင်း သို့မဟုတ် ပြင်ဆင်ခြင်း မပြုနိုင်ပါ။",
    "Resolve the payment review before releasing stock.": "ချန်ထားသော အထည်များကို ပြန်မရောင်းမီ ငွေချေမှု စစ်ဆေးချက်ကို ဖြေရှင်းပါ။",
    "Confirm no funds are held and all pieces are safe at the shop.": "ငွေလက်ခံထားခြင်းမရှိကြောင်းနှင့် အထည်အားလုံး ဆိုင်တွင်ရှိကြောင်း အတည်ပြုပါ။",
    "Reserved stock does not match the accepted order. Resolve the inventory discrepancy before release.": "ချန်ထားသော အထည်များသည် လက်ခံထားသည့် အော်ဒါနှင့် မကိုက်ညီပါ။ စာရင်းကွာဟမှုကို ဖြေရှင်းပါ။",
    "This order is closed.": "ဤအော်ဒါ ပိတ်ပြီးပါပြီ။",
    "Paid orders cannot be cancelled.": "ငွေချေပြီးသော အော်ဒါကို ပယ်ဖျက်၍မရပါ။",
    "A cancellation request is already under review.": "ပယ်ဖျက်ရန် တောင်းဆိုမှုကို စစ်ဆေးနေဆဲဖြစ်ပါသည်။",
    "The cancellation request is no longer pending.": "ပယ်ဖျက်ရန် တောင်းဆိုမှုကို စစ်ဆေးရန် မကျန်တော့ပါ။",
    "This order is already closed.": "ဤအော်ဒါ ပိတ်ပြီးဖြစ်ပါသည်။",
    "Only a request without an active acceptance can be closed as unavailable.": "ဈေးနှုန်း မလက်ခံရသေးသော တောင်းဆိုမှုကိုသာ အထည်မရနိုင်ကြောင်း ပိတ်နိုင်ပါသည်။",
    "Available pieces remain. Send a revised quote or review a cancellation instead.": "ရနိုင်သော အထည်များ ကျန်ရှိနေသေးပါသည်။ ဈေးနှုန်းပြင်ဆင်ပို့ပါ သို့မဟုတ် ပယ်ဖျက်ရန် တောင်းဆိုမှုကို စစ်ဆေးပါ။",
    "This pickup payment is not expired.": "ဤဆိုင်လာယူမည့် အော်ဒါ၏ ငွေချေချိန် မကျော်လွန်သေးပါ။",
    "No active COD order to close.": "ပိတ်ရန် လက်ရှိ COD အော်ဒါ မရှိပါ။",
    "No active unpaid delivery.": "ငွေမချေရသေးသော လက်ရှိပို့ဆောင်မှု မရှိပါ။",
    "Only a verified local address can be changed before dispatch.": "မပို့ဆောင်မီသာ မြို့တွင်း ပို့ဆောင်နိုင်ကြောင်း စစ်ဆေးပြီးသော လိပ်စာကို ပြောင်းနိုင်ပါသည်။",
    "Enter a future delivery estimate.": "ခန့်မှန်းပို့ဆောင်ချိန်ကို လက်ရှိအချိန်ထက် နောက်ကျသောအချိန် သတ်မှတ်ပါ။",
    "No accepted quote to revise.": "ပြင်ဆင်ရန် လက်ခံထားသော ဈေးနှုန်း မရှိပါ။",
    "Expired pickup orders cannot be reopened.": "ငွေချေချိန် ကျော်လွန်သည့် ဆိုင်လာယူမည့် အော်ဒါကို ပြန်ဖွင့်၍မရပါ။",
    "Cannot revise a dispatched order.": "ပို့ဆောင်ရန် ထွက်ခွာပြီးသော အော်ဒါကို ဈေးနှုန်းပြင်ဆင်၍မရပါ။",
    "Review the cancellation request first.": "ပယ်ဖျက်ရန် တောင်းဆိုမှုကို အရင်စစ်ဆေးပါ။",
    "Confirm the eligible local delivery address.": "မြို့တွင်း ပို့ဆောင်နိုင်သော လိပ်စာကို အတည်ပြုပါ။",
    "Reserved stock does not match this order. No sale was recorded.": "ချန်ထားသော အထည်များသည် ဤအော်ဒါနှင့် မကိုက်ညီပါ။ အရောင်းစာရင်း မသွင်းရသေးပါ။",
    "A reserved piece no longer matches its quote. No sale was recorded.": "ချန်ထားသော အထည်တစ်ခုသည် ဈေးနှုန်းအချက်အလက်နှင့် မကိုက်ညီတော့ပါ။ အရောင်းစာရင်း မသွင်းရသေးပါ။",
    "These pieces are no longer available for payment. Do not transfer money.": "ဤအထည်များအတွက် ငွေချေနိုင်ခြင်း မရှိတော့ပါ။ ငွေမလွှဲပါနှင့်။",
    "Discount cannot exceed the subtotal.": "လျှော့ဈေးသည် အထည်များ၏ စုစုပေါင်းတန်ဖိုးထက် မပိုရပါ။",
    "Unsupported payment method.": "ငွေပေးချေမှုနည်းလမ်းကို အသုံးပြု၍မရပါ။",
    "Cash received must cover the total.": "လက်ခံရရှိသည့် ငွေသားပမာဏသည် အော်ဒါစုစုပေါင်းတန်ဖိုးထက် မနည်းရပါ။"
};

const fieldMessages = {
    "quote": "ဈေးနှုန်းမပို့နိုင်ပါ။ အော်ဒါအခြေအနေနှင့် ဈေးနှုန်းအချက်အလက်ကို ပြန်စစ်ပါ။",
    "payment": "ငွေချေမှု အတည်ပြု၍မရပါ။ ငွေချေမှုအခြေအနေကို ပြန်စစ်ပါ။",
    "cod": "COD ပို့ဆောင်မှုကို အတည်ပြု၍မရပါ။ ပို့ဆောင်မှုအခြေအနေကို ပြန်စစ်ပါ။",
    "exception": "အော်ဒါပြောင်းလဲမှုကို သိမ်း၍မရပါ။ အော်ဒါအခြေအနေကို ပြန်စစ်ပါ။",
    "payment.received": "လက်ခံရရှိသည့် ငွေသားပမာဏသည် အော်ဒါစုစုပေါင်းတန်ဖိုးထက် မနည်းရပါ။",
    "payment.method": "ငွေပေးချေမှုနည်းလမ်းကို အသုံးပြု၍မရပါ။",
    "amount": "မှန်ကန်သော ငွေပမာဏကို ကျပ်ငွေ ကိန်းပြည့်ဖြင့် ထည့်ပါ။",
    "discount": "မှန်ကန်သော လျှော့ဈေးပမာဏကို ကျပ်ငွေ ကိန်းပြည့်ဖြင့် ထည့်ပါ။",
    "version": "ဈေးနှုန်းအချက်အလက် ပြောင်းလဲနိုင်ပါသည်။ အော်ဒါကို ပြန်ဖွင့်ပါ။",
    "pricing_key": "လက်ရှိဈေးနှုန်းအချက်အလက်ရရှိရန် အော်ဒါကို ပြန်ဖွင့်ပါ။",
    "revision_reason": "ပြင်ဆင်ရသည့် အကြောင်းရင်းကို စာလုံး ၃၅၀ အတွင်း ရေးပါ။",
    "cod_confirmed": "မြို့တွင်း COD ပို့ဆောင်နိုင်ကြောင်း အတည်ပြုပါ။",
    "lines": "ဈေးနှုန်းတွင် ထည့်မည့် အထည်များကို ပြန်ရွေးပါ။",
    "lines.*": "အထည်၏ ဈေးနှုန်းအချက်အလက်ကို ပြန်စစ်ပါ။",
    "lines.*.code": "အထည်ကုဒ်ကို ပြန်စစ်ပါ။ အထည်တစ်ခုကို တစ်ကြိမ်သာ ရွေးပါ။",
    "lines.*.wastage": "အလျော့တွက် ပဲနှင့် ရွေးတန်ဖိုးများကို ပြန်စစ်ပါ။",
    "lines.*.workmanship": "မှန်ကန်သော လက်ခပမာဏကို ကျပ်ငွေ ကိန်းပြည့်ဖြင့် ထည့်ပါ။",
    "acceptance_id": "လက်ခံထားသည့် ဈေးနှုန်းအချက်အလက်ကို ပြန်ဖွင့်၍ စစ်ဆေးပါ။",
    "attempt_id": "လက်ရှိငွေလွှဲမှု စစ်ဆေးချက်ကို ပြန်ဖွင့်ပါ။",
    "cancellation_id": "ပယ်ဖျက်ရန် တောင်းဆိုမှုကို ပြန်ဖွင့်ပါ။",
    "decision": "မှန်ကန်သော စစ်ဆေးဆုံးဖြတ်ချက်ကို ရွေးချယ်ပါ။",
    "reason": "အကြောင်းပြချက်ကို စာလုံး ၃၅၀ အတွင်း ရေးပါ။",
    "no_funds": "ငွေလက်ခံထားခြင်းမရှိကြောင်း အတည်ပြုပါ။",
    "stock_safe": "အထည်များ ဆိုင်တွင် လုံခြုံစွာ ရှိကြောင်း အတည်ပြုပါ။",
    "kind": "လုပ်ဆောင်မည့် အော်ဒါပြောင်းလဲမှု အမျိုးအစားကို ရွေးပါ။",
    "eligible": "လိပ်စာသည် မြို့တွင်း ပို့ဆောင်နိုင်ကြောင်း အတည်ပြုပါ။",
    "address": "လိပ်စာအပြည့်အစုံကို စာလုံး ၅၀၀ အတွင်း ရေးပါ။",
    "eta": "မှန်ကန်သော ခန့်မှန်းပို့ဆောင်မည့် ရက်နှင့်အချိန် သတ်မှတ်ပါ။",
    "fulfilment": "အထည်လက်ခံယူမည့် နည်းလမ်းကို ရွေးပါ။"
};

export function adminOrderErrors(errors, language) {
    const messages = [];
    for (const [field, values] of Object.entries(errors ?? {})) {
        for (const value of Array.isArray(values) ? values : [values]) {
            if (typeof value !== 'string' || !value) continue;
            if (language !== 'my') {
                messages.push(value);
                continue;
            }
            const key = field.replace(/\.\d+(?=\.|$)/g, '.*');
            messages.push(
                (Object.hasOwn(domainMessages, value) ? domainMessages[value] : null)
                ?? (Object.hasOwn(fieldMessages, key) ? fieldMessages[key] : null)
                ?? 'လုပ်ဆောင်ချက် မပြီးမြောက်ပါ။ အော်ဒါအခြေအနေနှင့် ထည့်သွင်းထားသော အချက်အလက်ကို ပြန်စစ်ပါ။'
            );
        }
    }
    return [...new Set(messages)];
}
