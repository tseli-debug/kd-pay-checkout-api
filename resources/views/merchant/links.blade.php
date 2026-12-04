@extends('merchant.layout')
@section('title', 'Payment Links')
@section('content')
<div class="dashboard-heading"><div><h1>Payment Links</h1><p>Manage payment links and review their status.</p></div></div>
<section class="settings-card"><h2>Create payment link</h2><p>Select the merchant account that will receive payments. Its country and currency will be used automatically.</p><form method="post" action="{{ route('developer.links.store') }}" class="settings-grid">@csrf
<label><span>Title</span><input name="title" required maxlength="120" value="{{ old('title') }}"></label>
<label><span>Amount (optional)</span><input name="amount" type="number" min="0.01" step="0.01" max="9999999999.99" value="{{ old('amount') }}"></label>
<label><span>Payment destination</span><select name="payment_destination" required><option value="">Choose a payment destination</option>@foreach ($merchantAccounts as $account)<option value="account-{{ $account->id }}" @selected(old('payment_destination') === 'account-'.$account->id)>{{ $account->name }} · {{ $account->country_code }} · {{ $account->provider }} · {{ $account->currency }}{{ $account->verified_at ? '' : ' (pending)' }}</option>@endforeach<option value="paypal" @selected(old('payment_destination') === 'paypal')>PayPal · USD · no short code</option></select></label>
<div class="payment-link-submit"><button class="button" type="submit">Create payment link</button>@if ($merchantAccounts->isEmpty())<a href="{{ route('developer.merchant-accounts') }}">Add a merchant account</a>@endif</div></form></section>
<form class="transaction-filters" method="get" action="{{ route('developer.links') }}"><label class="filter-field"><span class="visually-hidden">Status</span><select name="status"><option value="">All statuses</option>@foreach (['active', 'deactivated'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></label><label class="filter-field filter-search"><span class="visually-hidden">Search by title</span><input type="search" name="search" placeholder="Search by title" value="{{ request('search') }}" maxlength="120"></label><button class="apply-filters" type="submit">Apply</button><a class="clear-filters" href="{{ route('developer.links') }}">Reset</a></form>
<section class="all-transactions-card"><div class="transaction-table-wrap"><table class="transaction-table"><thead><tr><th>Title</th><th>Merchant account</th><th>Checkout link</th><th>Date</th><th>Amount</th><th>Status</th></tr></thead><tbody>
@forelse ($links as $link)
<tr><td>{{ $link->title }}</td><td>{{ $link->merchantAccount?->name ?? 'Legacy link' }}</td><td><a href="{{ rtrim(config('kdpay.checkout_url'), '/').'/'.$link->public_id }}">Open checkout</a></td><td>{{ $link->created_at->format('Y-m-d') }}</td><td>{{ $link->amount === null ? 'Customer enters amount' : $link->currency.' '.$link->amount }}</td><td>{{ $link->status }}</td></tr>
@empty <tr><td colspan="6">No payment links yet.</td></tr> @endforelse
</tbody></table></div><footer class="transaction-pagination">{{ $links->links('pagination::simple-bootstrap-5') }}</footer></section>
@endsection
