export function internalError(errors, language) {
    const [key, messages] = Object.entries(errors ?? {})[0] ?? [];
    const message = messages?.[0] ?? '';
    if (language !== 'my' || !message) return message;
    const known = {
        'You cannot change your own role.':'မိမိ၏ တာဝန်အဆင့်ကို ပြောင်းလဲ၍မရပါ။',
        'At least one active Admin is required.':'အနည်းဆုံး အသက်ဝင်နေသော အုပ်ချုပ်သူတစ်ဦး လိုအပ်ပါသည်။',
        'You cannot deactivate your own account or the last active Admin.':'မိမိအကောင့် သို့မဟုတ် နောက်ဆုံးအသက်ဝင်နေသော အုပ်ချုပ်သူအကောင့်ကို ပိတ်၍မရပါ။',
        'The current password is incorrect or the account changed.':'လက်ရှိစကားဝှက် မမှန်ပါ သို့မဟုတ် အကောင့်အခြေအနေ ပြောင်းလဲသွားပါသည်။',
    };
    const fields = {name:'အမည်ကို ပြန်စစ်ပါ။', email:'အီးမေးလ် မှန်ကန်ပြီး အသုံးပြုထားခြင်း မရှိကြောင်း ပြန်စစ်ပါ။',role:'တာဝန်အဆင့် ရွေးချယ်ပါ။',password:'စကားဝှက် အနည်းဆုံး ၈ လုံး၊ အများဆုံး ၇၂ လုံး ဖြစ်ရပြီး အတည်ပြုစကားဝှက်နှင့် ကိုက်ညီရပါမည်။',current_password:'လက်ရှိစကားဝှက်ကို ပြန်စစ်ပါ။'};
    return known[message] ?? fields[key] ?? 'အကောင့်အချက်အလက်ကို ပြန်စစ်ပေးပါ။';
}
