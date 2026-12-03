@extends('merchant.layout')
@section('title', 'API activity')
@section('content')
<div class="dashboard-heading"><div><h1>API activity</h1><p>Authenticated API requests across developer accounts.</p></div></div>
<section class="all-transactions-card"><div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Developer</th><th>Method</th><th>Path</th><th>Result</th><th>Date</th></tr></thead><tbody>
@forelse ($requests as $apiRequest)
<tr><td>{{ $apiRequest->business_name ?: $apiRequest->name }}</td><td>{{ $apiRequest->method }}</td><td>{{ $apiRequest->path }}</td><td>{{ $apiRequest->status_code ?? 'Error' }}</td><td>{{ $apiRequest->created_at }}</td></tr>
@empty
<tr><td colspan="5">No authenticated API requests yet.</td></tr>
@endforelse
</tbody></table></div>{{ $requests->links() }}</section>
@endsection
