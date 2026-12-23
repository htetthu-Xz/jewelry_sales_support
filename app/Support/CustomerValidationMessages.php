<?php

namespace App\Support;

use Illuminate\Http\Request;

final class CustomerValidationMessages
{
    public static function myanmar(Request $request): bool
    {
        return $request->session()->get('customer.locale') === 'my';
    }

    public static function text(Request $request, string $english, string $myanmar): string
    {
        return self::myanmar($request) ? $myanmar : $english;
    }

    /** @return array<string, string> */
    public static function for(Request $request): array
    {
        if (! self::myanmar($request)) {
            return [];
        }

        return [
            'name.required' => 'အမည်အပြည့်အစုံ ထည့်ပါ။',
            'name.string' => 'အမည်ကို စာသားဖြင့် ထည့်ပါ။',
            'name.max' => 'အမည်ကို စာလုံး ၁၀၀ ထက် မပိုစေပါနှင့်။',
            'email.required' => 'အီးမေးလ်လိပ်စာ ထည့်ပါ။',
            'email.string' => 'အီးမေးလ်လိပ်စာ မှန်ကန်စွာ ထည့်ပါ။',
            'email.email' => 'မှန်ကန်သော အီးမေးလ်လိပ်စာ ထည့်ပါ။',
            'email.max' => 'အီးမေးလ်လိပ်စာကို စာလုံး ၂၅၅ ထက် မပိုစေပါနှင့်။',
            'email.unique' => 'ဤအီးမေးလ်လိပ်စာဖြင့် အကောင့်ဖွင့်ထားပြီးဖြစ်ပါသည်။',
            'password.required' => 'စကားဝှက် ထည့်ပါ။',
            'password.string' => 'စကားဝှက်ကို စာသားဖြင့် ထည့်ပါ။',
            'password.min' => 'စကားဝှက်ကို အနည်းဆုံး ၈ လုံး ထည့်ပါ။',
            'password.max' => 'စကားဝှက်ကို :max လုံးထက် မပိုစေပါနှင့်။',
            'password.confirmed' => 'စကားဝှက်အသစ်နှင့် အတည်ပြုစကားဝှက် မကိုက်ညီပါ။',
            'password.different' => 'စကားဝှက်အသစ်သည် လက်ရှိစကားဝှက်နှင့် မတူရပါ။',
            'current_password.required' => 'လက်ရှိစကားဝှက် ထည့်ပါ။',
            'current_password.string' => 'လက်ရှိစကားဝှက်ကို စာသားဖြင့် ထည့်ပါ။',
            'current_password.current_password' => 'လက်ရှိစကားဝှက် မမှန်ပါ။',
        ];
    }
}
