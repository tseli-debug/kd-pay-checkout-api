@extends('merchant.layout')
@section('title', 'Admin dashboard')
@section('content')
<div class="dashboard-heading"><div><h1>Admin dashboard</h1><p>Activity across all developer accounts.</p></div></div>
@if (session('invitation_url'))
<section class="settings-card" aria-label="New staff invitation"><h2>Copy this invitation link now</h2><p>It expires in seven days and is shown only once. Share it with the staff member you invited.</p><p><code>{{ session('invitation_url') }}</code></p></section>
@endif
<section class="settings-card"><h2>Invite another administrator</h2><form method="post" action="{{ route('admin.invitations.store') }}">@csrf<label for="admin-email">Staff email</label><input id="admin-email" name="email" type="email" value="{{ old('email') }}" required><button class="button" type="submit">Create invitation link</button></form></section>
<section class="dashboard-stat-grid" aria-label="Platform summary">
    <article class="stat-card"><span class="card-label">Developers</span><strong>{{ $merchantCount }}</strong></article>
    <article class="stat-card"><span class="card-label">Payment links</span><strong>{{ $linkCount }}</strong></article>
    <article class="stat-card"><span class="card-label">Transactions</span><strong>{{ $transactionCount }}</strong></article>
    <article class="stat-card"><span class="card-label">Confirmed payment volume</span>@foreach ($confirmedVolumes as $currency => $total)<strong>{{ $currency }} {{ number_format((float) $total, 2) }}</strong>@endforeach<small>This is not an available balance. Settlement and payouts are not configured.</small></article>
</section>
<section class="all-transactions-card"><div class="dashboard-heading"><h2>Transactions</h2></div>
<form class="transaction-filters" method="get" action="{{ route('admin.dashboard') }}"><label class="filter-field"><span>Developer</span><select name="merchant_id"><option value="">All developers</option>@foreach ($merchants as $merchant)<option value="{{ $merchant->id }}" @selected((string) request('merchant_id') === (string) $merchant->id)>{{ $merchant->business_name ?: $merchant->name }}</option>@endforeach</select></label><label class="filter-field"><span>Status</span><select name="status"><option value="">All statuses</option>@foreach (['initiated', 'completed', 'paid', 'failed', 'cancelled', 'refunded', 'reversed'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label><button class="apply-filters" type="submit">Apply</button></form>
<div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Reference</th><th>Developer</th><th>Merchant account</th><th>Provider</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
@forelse ($transactions as $transaction)
<tr><td>{{ $transaction->reference }}</td><td>{{ $transaction->merchant?->business_name ?: $transaction->merchant?->name }}</td><td>{{ $transaction->merchantAccount?->name ?? 'Legacy link' }}</td><td>{{ $transaction->provider }}</td><td>{{ $transaction->currency }} {{ $transaction->amount }}</td><td>{{ $transaction->status }}</td><td>{{ $transaction->created_at->format('Y-m-d') }}</td></tr>
@empty
<tr><td colspan="7">No transactions found.</td></tr>
@endforelse
</tbody></table></div>{{ $transactions->links() }}</section>
<section class="all-transactions-card"><div class="dashboard-heading"><h2>Developers</h2></div><div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Business</th><th>Email</th><th>Payment links</th><th>Transactions</th><th>State</th></tr></thead><tbody>
@forelse ($merchants as $merchant)
<tr><td>{{ $merchant->business_name ?: $merchant->name }}</td><td>{{ $merchant->email }}</td><td>{{ $merchant->payment_links_count }}</td><td>{{ $merchant->transactions_count }}</td><td>{{ $merchant->is_active ? 'Active' : 'Inactive' }}</td></tr>
@empty
<tr><td colspan="5">No developer accounts yet.</td></tr>
@endforelse
</tbody></table></div></section>
<section class="all-transactions-card"><div class="dashboard-heading"><h2>Recent payment links</h2><a href="{{ route('admin.links') }}">View all</a></div><div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Title</th><th>Developer</th><th>Merchant account</th><th>Amount</th><th>Status</th></tr></thead><tbody>
@forelse ($recentLinks as $link)
<tr><td>{{ $link->title }}</td><td>{{ $link->merchant?->business_name ?: $link->merchant?->name }}</td><td>{{ $link->merchantAccount?->name ?? 'Legacy link' }}</td><td>{{ $link->currency }} {{ $link->amount ?: 'Flexible' }}</td><td>{{ $link->status }}</td></tr>
@empty
<tr><td colspan="5">No payment links yet.</td></tr>
@endforelse
</tbody></table></div></section>
<section class="all-transactions-card"><div class="dashboard-heading"><h2>Recent API requests</h2><a href="{{ route('admin.activity') }}">View all</a></div><div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Developer</th><th>Method</th><th>Path</th><th>Result</th><th>Date</th></tr></thead><tbody>
@forelse ($apiRequests as $apiRequest)
<tr><td>{{ $apiRequest->business_name ?: $apiRequest->name }}</td><td>{{ $apiRequest->method }}</td><td>{{ $apiRequest->path }}</td><td>{{ $apiRequest->status_code ?? 'Error' }}</td><td>{{ $apiRequest->created_at }}</td></tr>
@empty
<tr><td colspan="5">No authenticated API requests yet.</td></tr>
@endforelse
</tbody></table></div></section>
@endsection
