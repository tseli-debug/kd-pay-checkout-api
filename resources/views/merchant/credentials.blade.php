@extends('merchant.layout')
@section('title', 'API credentials')
@section('content')
<div class="dashboard-heading"><div><h1>API credentials</h1><p>Use these credentials on your server to request API access tokens.</p></div></div>
@if (session('new_client_secret'))
<section class="settings-card" aria-label="New API credentials"><h2>Copy your new secret now</h2><p>It will not be shown again. Store it securely on your server.</p><p><strong>Client ID:</strong> <code>{{ session('new_client_id') }}</code></p><p><strong>Client Secret:</strong> <code>{{ session('new_client_secret') }}</code></p></section>
@endif
<section class="settings-card"><h2>Connect to the API</h2><p>Send your Client ID and Secret from your server to <code>POST /api/v1/oauth/token</code> with <code>grant_type=client_credentials</code>. Use the returned access token in the <code>Authorization: Bearer</code> header for merchant API requests.</p><p>Start with <code>POST /api/v1/payment-links</code> to create a checkout link and <code>GET /api/v1/transactions</code> to review its payments. Never put your Client Secret in browser code.</p></section>
<section class="settings-card"><h2>Create another client</h2><p>Confirm your password to generate a new Client ID and Secret.</p><form method="post" action="{{ route('developer.credentials.store') }}">@csrf<label for="create-password">Password</label><input id="create-password" name="password" type="password" autocomplete="current-password" required><button class="button" type="submit">Create API client</button></form></section>
<section class="settings-card"><h2>Your API clients</h2><div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Client ID</th><th>Status</th><th>Created</th><th>Action</th></tr></thead><tbody>
@forelse ($clients as $client)
<tr><td><code>{{ $client->client_id }}</code></td><td>{{ $client->is_active ? 'Active' : 'Revoked' }}</td><td>{{ $client->created_at->format('Y-m-d') }}</td><td>@if ($client->is_active)<form method="post" action="{{ route('developer.credentials.destroy', $client) }}">@csrf @method('DELETE')<label for="revoke-password-{{ $client->id }}">Password</label><input id="revoke-password-{{ $client->id }}" name="password" type="password" autocomplete="current-password" required><button type="submit">Revoke</button></form>@endif</td></tr>
@empty
<tr><td colspan="4">No API clients yet.</td></tr>
@endforelse
</tbody></table></div></section>
@endsection
