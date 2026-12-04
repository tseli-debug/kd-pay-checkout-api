@extends('merchant.layout')
@section('title', 'API credentials')
@section('content')
<div class="credentials-page">
    <div class="credentials-heading">
        <div><span class="credentials-eyebrow">DEVELOPER SETTINGS</span><h1>API credentials</h1><p>Manage the keys your server uses to connect to KD Pay.</p></div>
        <span class="credentials-heading-mark" aria-hidden="true">{ }</span>
    </div>

    @if (session('new_client_secret'))
    <section class="credential-secret-panel" aria-labelledby="new-credentials-title">
        <div class="credential-secret-heading"><span class="credential-secret-icon" aria-hidden="true">✦</span><div><span class="credential-panel-kicker">NEW CLIENT CREATED</span><h2 id="new-credentials-title">Save these credentials now</h2><p>Your secret is shown only once. Keep it on your server, where only your team can access it.</p></div></div>
        <div class="credential-secret-fields">
            <div class="credential-copy-field"><span>Client ID</span><div><code id="new-client-id">{{ session('new_client_id') }}</code><button type="button" class="credential-copy-button" data-copy-target="new-client-id" aria-label="Copy Client ID">Copy</button></div></div>
            <div class="credential-copy-field"><span>Client Secret</span><div><code id="new-client-secret">{{ session('new_client_secret') }}</code><button type="button" class="credential-copy-button" data-copy-target="new-client-secret" aria-label="Copy Client Secret">Copy</button></div></div>
        </div>
        <p class="credential-secret-note">After you leave this page, the secret cannot be viewed again. You can create a new client if you lose it.</p>
    </section>
    @endif

    <div class="credentials-layout">
        <section class="credential-panel credential-clients" aria-labelledby="your-clients-title">
            <div class="credential-panel-heading"><div><span class="credential-panel-kicker">YOUR ACCESS</span><h2 id="your-clients-title">API clients</h2><p>Each client has its own ID and secret.</p></div><span class="credential-count">{{ $clients->count() }}</span></div>
            <div class="credential-client-list">
                @forelse ($clients as $client)
                <article class="credential-client">
                    <div class="credential-client-top"><div><span class="credential-client-label">CLIENT ID</span><div class="credential-client-id"><code id="client-id-{{ $client->id }}">{{ $client->client_id }}</code><button type="button" class="credential-copy-button" data-copy-target="client-id-{{ $client->id }}" aria-label="Copy Client ID">Copy</button></div></div><span class="credential-state {{ $client->is_active ? 'is-active' : 'is-revoked' }}">{{ $client->is_active ? 'Active' : 'Revoked' }}</span></div>
                    <div class="credential-client-footer"><span>Created {{ $client->created_at->format('d M Y') }}</span>
                        @if ($client->is_active)
                        <details class="credential-revoke"><summary>Revoke client</summary><form method="post" action="{{ route('developer.credentials.destroy', $client) }}">@csrf @method('DELETE')<p>Any access tokens for this client will stop working. Confirm with your password.</p><label for="revoke-password-{{ $client->id }}">Your password</label><div class="credential-revoke-actions"><input id="revoke-password-{{ $client->id }}" name="password" type="password" autocomplete="current-password" required><button type="submit">Revoke access</button></div></form></details>
                        @endif
                    </div>
                </article>
                @empty
                <div class="credential-empty"><span aria-hidden="true">◇</span><h3>No API clients yet</h3><p>Create one to start connecting your server to KD Pay.</p></div>
                @endforelse
            </div>
        </section>

        <div class="credentials-side">
            <section class="credential-panel credential-create" aria-labelledby="create-client-title"><span class="credential-panel-kicker">ADD ACCESS</span><h2 id="create-client-title">Create a client</h2><p>You'll receive a new Client ID and a secret you can copy once.</p><form method="post" action="{{ route('developer.credentials.store') }}">@csrf<label for="create-password">Confirm your password</label><input id="create-password" name="password" type="password" autocomplete="current-password" required><button type="submit" class="button">Create API client <span aria-hidden="true">↗</span></button></form></section>
            <section class="credential-panel credential-quickstart" aria-labelledby="quickstart-title"><span class="credential-panel-kicker">QUICK START</span><h2 id="quickstart-title">Connect your server</h2><ol><li><span>01</span><div><strong>Get an access token</strong><code>POST /api/v1/oauth/token</code><p>Send your Client ID and Secret with <code>grant_type=client_credentials</code>.</p></div></li><li><span>02</span><div><strong>Register a merchant account</strong><a href="{{ route('developer.merchant-accounts') }}">Add a short code</a><p>Each country and provider account gets its own ID and currency.</p></div></li><li><span>03</span><div><strong>Create a payment link</strong><code>POST /api/v1/payment-links</code><p>Send <code>merchant_account_id</code> from <code>GET /api/v1/merchant-accounts</code>.</p></div></li><li><span>04</span><div><strong>Review payments</strong><code>GET /api/v1/transactions</code></div></li></ol><p class="credential-quickstart-note">Use the access token in the <code>Authorization: Bearer</code> header. Keep your Client Secret out of browser code.</p></section>
        </div>
    </div>
    <span class="visually-hidden" id="credential-copy-status" role="status" aria-live="polite"></span>
</div>
<script>
document.querySelectorAll('[data-copy-target]').forEach((button) => {
    button.addEventListener('click', async () => {
        const value = document.getElementById(button.dataset.copyTarget)?.textContent?.trim();
        if (!value) return;
        try {
            await navigator.clipboard.writeText(value);
            button.textContent = 'Copied';
            document.getElementById('credential-copy-status').textContent = 'Copied to clipboard';
            window.setTimeout(() => { button.textContent = 'Copy'; }, 2000);
        } catch {
            document.getElementById('credential-copy-status').textContent = 'Clipboard unavailable. Select and copy the text manually.';
        }
    });
});
</script>
@endsection
