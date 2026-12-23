import test from 'node:test';
import assert from 'node:assert/strict';
import {readFileSync} from 'node:fs';
import {adminOrderErrors} from '../../resources/js/i18n/adminOrderErrors.js';

test('insufficient cash is not mislabeled as a quote error', () => {
    const errors = {'payment.received': ['Cash received must cover the total.']};
    assert.deepEqual(adminOrderErrors(errors, 'en'), ['Cash received must cover the total.']);
    assert.deepEqual(adminOrderErrors(errors, 'my'), ['လက်ခံရရှိသည့် ငွေသားပမာဏသည် အော်ဒါစုစုပေါင်းတန်ဖိုးထက် မနည်းရပါ။']);
});

test('all literal order domain rejection messages have specific Myanmar translations', () => {
    for (const file of ['AdminOrderQuote','CompletePickupPayment','CompleteCodDelivery','OrderExceptions','PostAcceptedOrderSale','PickupOrderPolicy','PostSale','SalePayments']) {
        const php = readFileSync(new URL('../../app/Services/'+file+'.php', import.meta.url), 'utf8');
        const messages = [...php.matchAll(/\$this->reject\('([^']+)'\)|ValidationException::withMessages\(\['[^']+'\s*=>\s*'([^']+)'\]/g)].map(m => m[1] ?? m[2]);
        assert.ok(messages.length, file);
        for (const message of messages) {
            const [translated] = adminOrderErrors({unmapped: [message]}, 'my');
            assert.match(translated, /[\u1000-\u109f]/, message);
            assert.doesNotMatch(translated, /^လုပ်ဆောင်ချက် မပြီးမြောက်ပါ/, message);
        }
    }
});

test('field errors identify the relevant inputs, deduplicate and preserve English', () => {
    const errors = {'lines.0.workmanship':['invalid'], 'lines.1.workmanship':['invalid'], address:['required'], eta:['invalid'], amount:['required']};
    const my = adminOrderErrors(errors,'my');
    assert.equal(my.length,4);
    assert.match(my[0],/လက်ခ/);
    assert.match(my[1],/လိပ်စာ/);
    assert.match(my[2],/ပို့ဆောင်/);
    assert.match(my[3],/ငွေပမာဏ/);
    assert.deepEqual(adminOrderErrors({quote:['first'],payment:['second']},'en'),['first','second']);
    assert.deepEqual(adminOrderErrors({},'my'),[]);
});

test('unknown failures have a neutral action-specific fallback', () => {
    assert.match(adminOrderErrors({payment:['unknown']},'my')[0],/^ငွေချေမှု/);
    assert.match(adminOrderErrors({cod:['unknown']},'my')[0],/^COD/);
    assert.match(adminOrderErrors({exception:['unknown']},'my')[0],/^အော်ဒါပြောင်းလဲမှု/);
    assert.match(adminOrderErrors({other:['unknown']},'my')[0],/^လုပ်ဆောင်ချက်/);
});
