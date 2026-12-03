@extends('merchant.layout')
@section('title', 'Dashboard')
@section('content')
<div class="dashboard-heading"><div><h1>Merchant Dashboard</h1><p>Overview of your payment links and recent activity.</p></div></div>
<section class="dashboard-stat-grid" aria-label="Payment summary">
    <article class="stat-card"><span class="card-label">Payment links created</span><strong>{{ $linkCount }}</strong></article>
    <article class="stat-card"><span class="card-label">Transactions</span><strong>{{ $transactionCount }}</strong></article>
    <article class="stat-card"><span class="card-label">Available balance</span><strong>Unavailable</strong><small>Settlement is not configured.</small></article>
</section>
<section class="all-transactions-card"><div class="dashboard-heading"><h2>Recent transactions</h2><a href="{{ route('developer.transactions') }}">View all</a></div>
<div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Reference</th><th>Provider</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead><tbody>
@forelse ($transactions as $transaction)
<tr><td>{{ $transaction->reference }}</td><td>{{ $transaction->provider }}</td><td>{{ $transaction->currency }} {{ $transaction->amount }}</td><td>{{ $transaction->created_at->format('Y-m-d') }}</td><td>{{ $transaction->status }}</td></tr>
@empty <tr><td colspan="5">No transactions yet.</td></tr> @endforelse
</tbody></table></div></section>
@endsection
