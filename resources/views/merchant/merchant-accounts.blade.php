@extends('merchant.layout')
@section('title', 'Merchant accounts')
@section('content')
<div class="merchant-accounts-page">
    <div class="credentials-heading">
        <div><span class="credentials-eyebrow">PAYMENT SETUP</span><h1>Merchant accounts</h1><p>Register each provider short code you use to receive payments.</p></div>
        <span class="credential-count">{{ $accounts->count() }}</span>
    </div>

    <div class="merchant-accounts-layout">
        <section class="credential-panel" aria-labelledby="registered-accounts-title">
            <div class="credential-panel-heading"><div><span class="credential-panel-kicker">YOUR ACCOUNTS</span><h2 id="registered-accounts-title">Registered short codes</h2><p>You can add more than one account, including multiple accounts in the same country.</p></div></div>
            <div class="merchant-account-list">
                @forelse ($accounts as $account)
                <article class="merchant-account-card">
                    <div class="merchant-account-top"><div><h3>{{ $account->name }}</h3><p>{{ $countries[$account->country_code]['name'] ?? $account->country_code }} · {{ $providers[$account->provider]['name'] ?? $account->provider }}</p></div><span class="merchant-account-status {{ $account->verified_at ? 'is-verified' : 'is-pending' }}">{{ $account->verified_at ? 'Verified' : 'Pending verification' }}</span></div>
                    <div class="merchant-account-details"><div><span>SHORT CODE</span><strong>{{ $account->short_code }}</strong></div><div><span>CURRENCY</span><strong>{{ $account->currency }}</strong></div><div><span>PAYMENTS</span><strong>{{ ($providers[$account->provider]['enabled'] ?? false) && $account->verified_at && $account->is_active ? 'Available' : 'Unavailable' }}</strong></div></div>
                    @if (! ($providers[$account->provider]['enabled'] ?? false))
                    <p class="merchant-account-note">{{ $providers[$account->provider]['name'] ?? $account->provider }} payments are not connected yet.</p>
                    @elseif (! $account->verified_at)
                    <p class="merchant-account-note">An administrator will review this short code before it can receive payments.</p>
                    @endif
                </article>
                @empty
                <div class="credential-empty"><h3>No merchant accounts yet</h3><p>Add your first short code to create a mobile money payment link.</p></div>
                @endforelse
            </div>
        </section>

        <section class="credential-panel merchant-account-create" aria-labelledby="add-account-title">
            <span class="credential-panel-kicker">ADD AN ACCOUNT</span><h2 id="add-account-title">Register a short code</h2><p>Choose the country and provider for this account. Currency is set automatically.</p>
            <form method="post" action="{{ route('developer.merchant-accounts.store') }}" class="merchant-account-form">@csrf
                <label for="account-name">Account name</label><input id="account-name" name="name" type="text" maxlength="120" value="{{ old('name') }}" placeholder="e.g. Main store" required>
                <label for="account-country">Country</label><select id="account-country" name="country_code" required><option value="">Choose a country</option>@foreach ($countries as $code => $country)<option value="{{ $code }}" data-currency="{{ $country['currency'] }}" @selected(old('country_code') === $code)>{{ $country['name'] }}</option>@endforeach</select>
                <label for="account-provider">Provider</label><select id="account-provider" name="provider" required><option value="">Choose a provider</option>@foreach ($countries as $code => $country)@foreach ($country['providers'] as $provider)<option value="{{ $provider }}" data-country="{{ $code }}" @selected(old('provider') === $provider)>{{ $providers[$provider]['name'] ?? $provider }}</option>@endforeach @endforeach</select>
                <label for="account-currency">Currency</label><input id="account-currency" type="text" value="{{ $countries[old('country_code')]['currency'] ?? '' }}" placeholder="Select a country" readonly>
                <label for="account-short-code">Merchant short code</label><input id="account-short-code" name="short_code" type="text" maxlength="80" value="{{ old('short_code') }}" autocomplete="off" placeholder="Your provider issued code" required>
                <button type="submit" class="button">Add merchant account</button>
            </form>
            <p class="merchant-account-create-note">New accounts stay pending until an administrator confirms the provider setup.</p>
        </section>
    </div>
</div>
<script>
const accountCountry = document.getElementById('account-country');
const accountProvider = document.getElementById('account-provider');
const accountCurrency = document.getElementById('account-currency');
function updateAccountOptions() {
    accountCurrency.value = accountCountry.selectedOptions[0]?.dataset.currency || '';
    for (const option of accountProvider.options) {
        if (!option.value) continue;
        option.hidden = option.dataset.country !== accountCountry.value;
        option.disabled = option.hidden;
    }
    if (accountProvider.selectedOptions[0]?.disabled) accountProvider.value = '';
}
accountCountry.addEventListener('change', updateAccountOptions);
updateAccountOptions();
</script>
@endsection
