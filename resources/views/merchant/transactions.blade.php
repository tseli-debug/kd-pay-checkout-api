@extends('merchant.layout')
@section('title', 'Transactions')
@section('content')
<div class="dashboard-heading"><div><h1>Transactions</h1><p>Review payment activity and transaction details.</p></div></div>
<form class="transaction-filters" method="get" action="{{ route('developer.transactions') }}"><label class="filter-field"><span class="visually-hidden">Status</span><select name="status"><option value="">All statuses</option>@foreach (['initiated', 'completed', 'paid', 'failed', 'cancelled', 'refunded', 'reversed'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label><label class="filter-field filter-search"><span class="visually-hidden">Search by reference</span><input type="search" name="search" placeholder="Search by reference" value="{{ request('search') }}" maxlength="100"></label><button class="apply-filters" type="submit">Apply</button><a class="clear-filters" href="{{ route('developer.transactions') }}">Reset</a></form>
<section class="all-transactions-card"><div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Reference</th><th>Provider</th><th>Amount</th><th>Date</th><th>Status</th></tr></thead><tbody>
@forelse ($transactions as $transaction)
<tr><td>{{ $transaction->reference }}</td><td>{{ $transaction->provider }}</td><td>{{ $transaction->currency }} {{ $transaction->amount }}</td><td>{{ $transaction->created_at->format('Y-m-d') }}</td><td>{{ $transaction->status }}</td></tr>
@empty <tr><td colspan="5">No transactions yet.</td></tr> @endforelse
</tbody></table></div><footer class="transaction-pagination">{{ $transactions->links('pagination::simple-bootstrap-5') }}</footer></section>
@endsection
