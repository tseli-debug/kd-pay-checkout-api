(() => {
    const api = document.body.dataset.checkoutApi;
    const $ = (id) => document.getElementById(id);
    const rules = {
        mpesa: { currency: 'LSL', phone: true, initials: 'M', label: 'Mobile money', logo: document.body.dataset.logoMpesa },
        airtel_money: { currency: null, phone: true, initials: 'A', label: 'Mobile money' },
        mtn_momo: { currency: null, phone: true, initials: 'M', label: 'Mobile money', logo: document.body.dataset.logoMtnMomo },
        orange_money: { currency: null, phone: true, initials: 'O', label: 'Mobile money', logo: document.body.dataset.logoOrangeMoney },
        ecocash: { currency: null, phone: true, initials: 'E', label: 'Mobile money' },
        paypal: { currency: 'USD', phone: false, initials: 'P', label: 'PayPal' },
    };
    let checkout;
    let selected;
    let submitting = false;
    let requestFinished = false;

    function notice(message, type = 'error') {
        $('notice').textContent = message;
        $('notice').className = `notice ${type}`;
        $('notice').hidden = !message;
    }

    function formatMoney(amount, currency) {
        return `${currency} ${Number(amount).toLocaleString('en', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}`;
    }

    function clearSelectedMethod() {
        selected = null;
        $('pay-button').disabled = true;
        $('phone-field').hidden = true;
        $('phone').required = false;
        document.querySelectorAll('.method').forEach((button) => {
            button.classList.remove('selected');
            button.setAttribute('aria-pressed', 'false');
        });
    }

    function selectMethod(method) {
        if (!method.available || submitting || requestFinished) return;
        const rule = rules[method.code];

        clearSelectedMethod();

        if (!rule) {
            notice('This payment method is not supported by this checkout yet.');
            return;
        }
        if (rule.currency !== null && rule.currency !== checkout.currency) {
            notice(`${method.name} requires ${rule.currency}. Please ask the merchant to change the order currency to ${rule.currency}.`);
            return;
        }
        selected = method.code;
        document.querySelectorAll('.method').forEach((button) => {
            const active = button.dataset.code === selected;
            button.classList.toggle('selected', active);
            button.setAttribute('aria-pressed', String(active));
        });
        $('phone-field').hidden = !rule.phone;
        $('phone').required = rule.phone;
        $('pay-button').disabled = false;
        $('pay-button').textContent = selected === 'paypal' ? 'Continue to PayPal' : 'Continue to payment';
        notice('');
    }

    function createMethodButton(method) {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'method';
        button.dataset.code = method.code;
        button.disabled = !method.available;
        button.setAttribute('aria-pressed', 'false');

        const icon = document.createElement('span');
        icon.className = `method-icon ${method.code === 'mpesa' ? 'mpesa' : method.code === 'paypal' ? 'paypal' : ''}`;
        if (rules[method.code]?.logo) {
            icon.classList.add('has-logo');
            const logo = document.createElement('img');
            logo.src = rules[method.code].logo;
            logo.alt = '';
            icon.append(logo);
        } else {
            icon.textContent = rules[method.code]?.initials || method.name.charAt(0);
        }

        const name = document.createElement('strong');
        name.textContent = method.name;

        const detail = document.createElement('small');
        detail.textContent = method.available ? (rules[method.code]?.label || 'Payment method') : 'Unavailable';

        button.append(icon, name, detail);
        button.addEventListener('click', () => selectMethod(method));

        return button;
    }

    function renderMethods(container, methods) {
        container.replaceChildren(...methods.map(createMethodButton));
    }

    function renderMobileMoneyMethods(countryCode) {
        clearSelectedMethod();
        notice('');

        const methods = checkout.payment_methods.filter((method) => method.type === 'mobile_money'
            && method.country?.code === countryCode);

        renderMethods($('mobile-methods'), methods);
        $('mobile-money-help').hidden = methods.length > 0;

        if (methods.length === 0) {
            $('mobile-money-help').textContent = 'No mobile-money methods are listed for this country.';
            $('mobile-money-help').hidden = false;
        }
    }

    function renderCountries(countries) {
        const country = $('country');
        country.replaceChildren(new Option('Select your country', ''));

        countries.forEach((availableCountry) => {
            country.add(new Option(availableCountry.name, availableCountry.code));
        });

        const hasMobileMoneyCountries = countries.length > 0;
        $('country-field').hidden = !hasMobileMoneyCountries;
        $('mobile-money-section').hidden = !hasMobileMoneyCountries;
        country.disabled = !hasMobileMoneyCountries;

        if (hasMobileMoneyCountries) {
            country.addEventListener('change', () => {
                if (country.value === '') {
                    clearSelectedMethod();
                    $('mobile-methods').replaceChildren();
                    $('mobile-money-help').textContent = 'Select a country to see its mobile-money methods.';
                    $('mobile-money-help').hidden = false;
                    return;
                }

                renderMobileMoneyMethods(country.value);
            });
        }
    }

    async function loadCheckout() {
        try {
            const response = await fetch(api, { headers: { Accept: 'application/json' }, cache: 'no-store' });
            const payload = await response.json();
            if (!response.ok) throw new Error(payload.message || 'Could not load this checkout.');
            checkout = payload.data;
            $('summary-title').textContent = checkout.merchant.name;
            $('merchant-name').textContent = checkout.merchant.name;
            $('item-title').textContent = checkout.title;
            $('item-description').textContent = checkout.description || 'Secure payment';
            const fixedAmount = checkout.amount !== null;
            $('item-amount').textContent = fixedAmount ? formatMoney(checkout.amount, checkout.currency) : '';
            $('total').textContent = fixedAmount ? formatMoney(checkout.amount, checkout.currency) : 'Enter an amount';
            $('amount-field').hidden = fixedAmount;
            $('amount').required = !fixedAmount;
            const mobileMoneyCountries = checkout.mobile_money_countries || [];
            const otherMethods = checkout.payment_methods.filter((method) => method.type !== 'mobile_money');

            renderCountries(mobileMoneyCountries);
            renderMethods($('other-methods'), otherMethods);
            $('other-methods-section').hidden = otherMethods.length === 0;

            if (mobileMoneyCountries.length === 0 && otherMethods.length === 0) {
                notice('No payment methods are currently enabled. Please contact the merchant.');
            } else {
                $('payment-form').hidden = false;
            }
            if (new URLSearchParams(location.search).has('payment_status')) notice('You have returned from your payment provider. Contact the merchant if you need confirmation.', 'info');
        } catch (error) {
            $('summary-title').textContent = 'Checkout unavailable';
            notice(error.message || 'Could not load this checkout. Please try again.');
        } finally {
            $('checkout').setAttribute('aria-busy', 'false');
        }
    }

    $('amount').addEventListener('input', () => {
        const value = Number($('amount').value);
        $('total').textContent = value > 0 ? formatMoney(value, checkout.currency) : 'Enter an amount';
    });

    $('payment-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!selected || submitting) return;
        const data = { provider: selected };
        if (rules[selected].phone) data.phone = $('phone').value.replace(/[\s()-]/g, '');
        if (checkout.amount === null) data.amount = $('amount').value;
        submitting = true;
        $('pay-button').disabled = true;
        $('pay-button').textContent = 'Please wait…';
        notice('');
        let requestSent = false;
        let finished = false;
        try {
            requestSent = true;
            const response = await fetch(`${api}/transactions`, { method: 'POST', headers: { Accept: 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify(data) });
            const payload = await response.json();
            if (!response.ok) {
                requestSent = false;
                throw new Error(payload.message || 'Unable to start payment. Please try again.');
            }
            if (selected === 'paypal') {
                const redirect = new URL(payload.data.approval_url);
                if (redirect.protocol !== 'https:' || !(redirect.hostname === 'paypal.com' || redirect.hostname.endsWith('.paypal.com'))) throw new Error('The PayPal checkout link is invalid. Please contact the merchant.');
                location.assign(redirect.href);
                return;
            }
            finished = true;
            notice(payload.message || 'Your payment request was sent. Check your phone and contact the merchant for confirmation.', 'info');
        } catch (error) {
            if (requestSent) {
                finished = true;
                notice('We could not confirm the payment request. Check with the merchant before trying again.');
            } else notice(error.message || 'Unable to start payment. Please try again.');
        } finally {
            submitting = false;
            requestFinished = finished;
            $('pay-button').disabled = finished;
            $('pay-button').textContent = finished ? 'Payment request submitted' : (selected === 'paypal' ? 'Continue to PayPal' : 'Continue to payment');
        }
    });

    loadCheckout();
})();
