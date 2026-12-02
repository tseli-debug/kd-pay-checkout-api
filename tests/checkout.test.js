import assert from 'node:assert/strict';
import { readFile } from 'node:fs/promises';
import test from 'node:test';
import vm from 'node:vm';

class Element {
    constructor() {
        this.children = [];
        this.dataset = {};
        this.listeners = {};
        this.attributes = {};
        this.classList = { add() {}, remove() {}, toggle() {} };
        this.hidden = false;
        this.disabled = false;
        this.value = '';
    }

    addEventListener(name, listener) { this.listeners[name] = listener; }
    setAttribute(name, value) { this.attributes[name] = value; }
    append(...children) { this.children.push(...children); }
    add(child) { this.append(child); }
    replaceChildren(...children) { this.children = children; }
    dispatch(name) { this.listeners[name]?.({ preventDefault() {} }); }
}

async function loadCheckout() {
    const elements = Object.fromEntries([
        'notice', 'summary-title', 'merchant-name', 'item-title', 'item-description',
        'item-amount', 'total', 'amount-field', 'amount', 'country', 'country-field',
        'mobile-money-section', 'mobile-money-help', 'mobile-methods', 'other-methods',
        'other-methods-section', 'payment-form', 'phone-field', 'phone', 'pay-button', 'checkout',
    ].map((id) => [id, new Element()]));
    const document = {
        body: { dataset: { checkoutApi: '/checkout' } },
        getElementById: (id) => elements[id],
        createElement: () => new Element(),
        querySelectorAll: () => [...elements['mobile-methods'].children, ...elements['other-methods'].children],
    };
    const methods = [
        { code: 'mpesa', name: 'M-Pesa', type: 'mobile_money', country: { code: 'LS' }, available: true },
        { code: 'airtel_money', name: 'Airtel Money', type: 'mobile_money', country: { code: 'KE' }, available: false },
        { code: 'mtn_momo', name: 'MTN MoMo', type: 'mobile_money', country: { code: 'ZA' }, available: false },
        { code: 'orange_money', name: 'Orange Money', type: 'mobile_money', country: { code: 'BW' }, available: false },
        { code: 'paypal', name: 'PayPal', type: 'online', country: null, available: false },
    ];
    const context = {
        document,
        fetch: async () => ({ ok: true, json: async () => ({ data: {
            merchant: { name: 'Merchant' }, title: 'Order', description: '', amount: '10.00', currency: 'LSL',
            mobile_money_countries: [
                { code: 'LS', name: 'Lesotho' }, { code: 'KE', name: 'Kenya' },
                { code: 'ZA', name: 'South Africa' }, { code: 'BW', name: 'Botswana' },
            ],
            payment_methods: methods,
        } }) }),
        Option: class extends Element { constructor(name, value) { super(); this.textContent = name; this.value = value; } },
        URLSearchParams,
        location: { search: '' },
    };
    vm.runInNewContext(await readFile(new URL('../public/checkout.js', import.meta.url), 'utf8'), context);
    await new Promise((resolve) => setImmediate(resolve));

    return elements;
}

test('shows only the selected country’s methods, including unavailable ones', async () => {
    const elements = await loadCheckout();
    assert.equal(elements['mobile-methods'].children.length, 0);

    for (const [country, code] of [['KE', 'airtel_money'], ['ZA', 'mtn_momo'], ['BW', 'orange_money']]) {
        elements.country.value = country;
        elements.country.dispatch('change');
        const [method] = elements['mobile-methods'].children;
        assert.equal(elements['mobile-methods'].children.length, 1);
        assert.equal(method.dataset.code, code);
        assert.equal(method.disabled, true);
        assert.equal(method.children[2].textContent, 'Unavailable');
    }
    assert.equal(elements['other-methods'].children[0].disabled, true);
});

test('enables an available method and clears it when the country changes', async () => {
    const elements = await loadCheckout();
    elements.country.value = 'LS';
    elements.country.dispatch('change');
    const [method] = elements['mobile-methods'].children;
    assert.equal(method.disabled, false);
    method.dispatch('click');
    assert.equal(elements['pay-button'].disabled, false);

    elements.country.value = 'KE';
    elements.country.dispatch('change');
    assert.equal(elements['pay-button'].disabled, true);
    assert.equal(elements['phone-field'].hidden, true);
});
