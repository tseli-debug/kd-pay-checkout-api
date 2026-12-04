@extends('merchant.layout')
@section('title', 'Merchant accounts')
@section('content')
<div class="merchant-accounts-page">
    <div class="credentials-heading"><div><span class="credentials-eyebrow">PROVIDER REVIEW</span><h1>Merchant accounts</h1><p>Confirm a registered short code with its provider before enabling payments.</p></div></div>
    <section class="credential-panel" aria-labelledby="merchant-review-title">
        <div class="credential-panel-heading"><div><span class="credential-panel-kicker">REGISTERED ACCOUNTS</span><h2 id="merchant-review-title">Provider review</h2><p>Verification is a manual approval. Confirm the provider setup before approving an account.</p></div></div>
        <div class="merchant-account-list">
            @forelse ($accounts as $account)
            <article class="merchant-account-card">
                <div class="merchant-account-top"><div><h3>{{ $account->name }}</h3><p>{{ $account->merchant?->business_name ?: $account->merchant?->name }} · {{ $account->merchant?->email }}</p></div><span class="merchant-account-status {{ $account->verified_at ? 'is-verified' : 'is-pending' }}">{{ $account->verified_at ? 'Verified' : 'Pending verification' }}</span></div>
                <div class="merchant-account-details"><div><span>COUNTRY</span><strong>{{ $countries[$account->country_code]['name'] ?? $account->country_code }}</strong></div><div><span>PROVIDER</span><strong>{{ $providers[$account->provider]['name'] ?? $account->provider }}</strong></div><div><span>SHORT CODE</span><strong>{{ $account->short_code }}</strong></div><div><span>CURRENCY</span><strong>{{ $account->currency }}</strong></div></div>
                @if (! $account->verified_at)
                <form method="post" action="{{ route('admin.merchant-accounts.verify', $account) }}" class="merchant-account-verify">@csrf<label><input type="checkbox" name="confirmed" value="1" required> I confirmed this short code and its provider setup.</label><button class="button button-small" type="submit">Mark verified</button></form>
                @endif
                @if (! ($providers[$account->provider]['enabled'] ?? false))<p class="merchant-account-note">The {{ $providers[$account->provider]['name'] ?? $account->provider }} payment connector is unavailable. Verification will not make payments available.</p>@endif
            </article>
            @empty
            <div class="credential-empty"><h3>No accounts to review</h3><p>Developer registrations will appear here.</p></div>
            @endforelse
        </div>
        {{ $accounts->links() }}
    </section>
</div>
@endsection
