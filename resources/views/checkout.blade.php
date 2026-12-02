<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="same-origin">
    <title>Secure checkout | KD Pay</title>
    <link rel="stylesheet" href="{{ asset('checkout.css') }}">
    <script src="{{ asset('checkout.js') }}" defer></script>
</head>
<body data-checkout-api="{{ url('/api/v1/checkout/'.$publicId) }}"
    data-logo-mpesa="{{ asset('mpesa-logo.png') }}"
    data-logo-mtn-momo="{{ asset('mtn-momo-logo.png') }}"
    data-logo-orange-money="{{ asset('orange-money-logo.svg') }}">
    <div class="page">
        <header class="header">
            <div class="brand"><span class="brand-mark">KD</span><span><strong>KD Pay</strong><small>Fast. Safe. Local.</small></span></div>
            <div class="secure"><span aria-hidden="true">◇</span><span><strong>Secure checkout</strong><small>Your payment details stay protected</small></span></div>
        </header>

        <main class="checkout" id="checkout" aria-busy="true">
            <section class="summary" aria-labelledby="summary-title">
                <div class="eyebrow">ORDER SUMMARY</div>
                <div class="merchant"><span class="merchant-icon" aria-hidden="true">▱</span><div><h1 id="summary-title">Loading checkout…</h1><p>Payment to <strong id="merchant-name">your merchant</strong></p></div></div>
                <div class="order-item"><span class="item-icon" aria-hidden="true">◈</span><div><strong id="item-title">Payment details</strong><p id="item-description"></p></div><strong id="item-amount"></strong></div>
                <div class="total"><span>Total</span><strong id="total">—</strong></div>
                <p class="summary-note">Your payment is processed securely through your selected provider.</p>
            </section>

            <section class="payment" aria-labelledby="payment-title">
                <div class="eyebrow">PAYMENT OPTIONS</div>
                <h2 id="payment-title">Choose how to pay</h2>
                <p class="intro">Choose your country to see its mobile-money methods.</p>
                <div id="notice" class="notice" role="status" aria-live="polite" hidden></div>
                <div id="country-field" class="field" hidden>
                    <label for="country">Country</label>
                    <select id="country" disabled>
                        <option value="">Select your country</option>
                    </select>
                </div>
                <section id="mobile-money-section" class="method-section" aria-labelledby="mobile-money-title" hidden>
                    <h3 id="mobile-money-title">Mobile money</h3>
                    <p id="mobile-money-help" class="method-help">Select a country to see its mobile-money methods.</p>
                    <div id="mobile-methods" class="methods" aria-label="Mobile-money payment methods"></div>
                </section>
                <section id="other-methods-section" class="method-section" aria-labelledby="other-methods-title" hidden>
                    <h3 id="other-methods-title">Other payment methods</h3>
                    <div id="other-methods" class="methods" aria-label="Other payment methods"></div>
                </section>
                <form id="payment-form" hidden>
                    <div id="amount-field" class="field" hidden><label for="amount">Enter amount</label><input id="amount" name="amount" type="number" inputmode="decimal" min="0.01" max="9999999999.99" step="0.01" placeholder="0.00"></div>
                    <div id="phone-field" class="field" hidden><label for="phone">Mobile number</label><input id="phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="+266 58X XXX XXX"><small>Enter the number registered with your mobile money account.</small></div>
                    <button id="pay-button" class="pay-button" type="submit" disabled>Continue to payment</button>
                    <p class="payment-note">You’ll complete your payment securely with your provider.</p>
                </form>
            </section>
        </main>
        <footer><strong><span class="footer-mark">KD</span> KD Pay</strong><span>Connecting businesses to easier payments.</span><div>Secure <span>·</span> Simple <span>·</span> Multi-provider</div></footer>
    </div>
</body>
</html>
