@extends('merchant.layout')
@section('title', 'All payment links')
@section('content')
<div class="dashboard-heading"><div><h1>All payment links</h1><p>Checkout links across developer accounts.</p></div></div>
<section class="all-transactions-card"><div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Title</th><th>Developer</th><th>Merchant account</th><th>Amount</th><th>Status</th><th>Date</th></tr></thead><tbody>
@forelse ($links as $link)
<tr><td>{{ $link->title }}</td><td>{{ $link->merchant?->business_name ?: $link->merchant?->name }}</td><td>{{ $link->merchantAccount?->name ?? 'Legacy link' }}</td><td>{{ $link->amount === null ? 'Customer enters amount' : $link->currency.' '.$link->amount }}</td><td>{{ $link->status }}</td><td>{{ $link->created_at->format('Y-m-d') }}</td></tr>
@empty
<tr><td colspan="6">No payment links yet.</td></tr>
@endforelse
</tbody></table></div>{{ $links->links() }}</section>
@endsection
