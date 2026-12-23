import { createApp, h, ref } from 'vue';
import CustomerSalePrint from './components/CustomerSalePrint.vue';
import receiptEnglish from './i18n/en';
import receiptMyanmar from './i18n/my';
import App from './App.vue';
import '../css/customer-access.css';
import '../css/customer-order.css';
import '../css/customer-inbox.css';
import '../css/storefront-navigation.css';
import '../css/myanmar-qa.css';
import '../css/customer-profile.css';

document.addEventListener('click', (event) => {
    document.querySelectorAll('[data-customer-bell][open]').forEach(bell => {
        if (!bell.contains(event.target)) bell.open = false;
    });
});
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    document.querySelectorAll('[data-customer-bell][open]').forEach(bell => {
        bell.open = false;
        if (bell.contains(document.activeElement)) bell.querySelector('summary').focus();
    });
});

const storefront = document.querySelector('#storefront-app');
if (!storefront && document.querySelector('.storefront-nav-dock--page')) {
    try { sessionStorage.setItem('storefront.language', document.documentElement.lang === 'my' ? 'my' : 'en'); } catch {}
}

if (storefront) {
    import('./storefront/Storefront.vue').then(({ default: Storefront }) => {
        createApp(Storefront, {
            shopName: storefront.dataset.shopName,
            isCollections: storefront.dataset.collections === 'yes',
            nawarat: JSON.parse(storefront.dataset.nawarat || 'null'),
            customerSignedIn: storefront.dataset.customerSignedIn === 'yes',
            inboxHtml: Object.fromEntries(['en', 'my'].map(lang => [lang, document.querySelector('#customer-inbox-' + lang)?.innerHTML || ''])),
            orderCodes: JSON.parse(storefront.dataset.orderCodes || '[]'),
            csrfToken: storefront.dataset.csrfToken || '',
            collectionBanner: storefront.dataset.collectionBanner || '',
            productDetail: JSON.parse(storefront.dataset.productDetail || 'null'),
            collectionItems: JSON.parse(storefront.dataset.collectionItems || '[]'),
            shopContact: JSON.parse(storefront.dataset.shopContact || '{}'),
            featuredJewellery: JSON.parse(storefront.dataset.featuredJewellery || '[]'),
        }).mount(storefront);
    });
} else if (document.querySelector('#app')) {
    createApp(App).mount('#app');
}

for (const mount of document.querySelectorAll('[data-storefront-paid-receipt]')) {
    const language = ref(mount.dataset.lang === 'my' ? 'my' : 'en');
    const dictionary = language.value === 'my' ? receiptMyanmar : receiptEnglish;
    const receipt = JSON.parse(mount.dataset.receipt);
    const date = new Intl.DateTimeFormat(language.value === 'my' ? 'my-MM' : 'en-GB', {
        timeZone: 'Asia/Yangon', dateStyle: 'medium', timeStyle: 'short',
    }).format(new Date(receipt.soldAt));

    createApp({ render: () => h(CustomerSalePrint, { receipt, date }) })
        .provide('locale', { language, tr: key => dictionary[key] ?? receiptEnglish[key] }).mount(mount);
    const button = mount.closest('.mo-paid-document')?.querySelector('[data-print-paid-receipt]');
    if (button) button.hidden = false;
}

for (const button of document.querySelectorAll('[data-print-cod-slip], [data-print-paid-receipt]')) {
    button.addEventListener('click', () => window.print());
}

for (const form of document.querySelectorAll('[data-order-review]')) {
    const fields = form.querySelector('[data-delivery-fields]');
    const update = () => {
        const cod = form.elements.fulfilment.value === 'cod';
        fields.hidden = !cod;
        fields.querySelectorAll('select, textarea').forEach(input => {
            input.disabled = !cod;
            input.required = cod;
        });
    };
    form.addEventListener('change', update);
    update();
}

for (const form of document.querySelectorAll('[data-pickup-payment]')) {
    const update = () => {
        const method = form.elements.method.value;
        form.querySelector('[data-cash-copy]').hidden = method !== 'cash';
        for (const field of form.querySelectorAll('[data-wallet]')) {
            const active = field.dataset.wallet === method;
            field.hidden = !active;
            field.querySelectorAll('input, button').forEach(control => {
                control.disabled = !active;
                if (control.type === 'text') control.required = active;
            });
        }
    };
    form.addEventListener('change', update);
    update();
}

for (const toast of document.querySelectorAll('[data-customer-toast]')) {
    const close = toast.querySelector('button');
    close.hidden = false;
    let timer;
    const dismiss = () => { clearTimeout(timer); toast.remove(); };
    const start = () => { clearTimeout(timer); timer = setTimeout(dismiss, 6500); };
    close.addEventListener('click', dismiss);
    toast.addEventListener('pointerenter', () => clearTimeout(timer));
    toast.addEventListener('pointerleave', () => { if (!toast.contains(document.activeElement)) start(); });
    toast.addEventListener('focusin', () => clearTimeout(timer));
    toast.addEventListener('focusout', () => { if (!toast.matches(':hover')) start(); });
    start();
}

for (const button of document.querySelectorAll('[data-password-toggle]')) {
    const input = document.getElementById(button.getAttribute('aria-controls'));
    if (!input) continue;
    const showLabel = button.textContent;
    button.hidden = false;
    button.addEventListener('click', () => {
        const visible = input.type === 'password';
        input.type = visible ? 'text' : 'password';
        button.textContent = visible ? button.dataset.hideLabel : showLabel;
        button.setAttribute('aria-pressed', String(visible));
    });
}
