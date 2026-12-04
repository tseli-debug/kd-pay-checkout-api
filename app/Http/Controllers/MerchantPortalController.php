<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MerchantPortalController extends Controller
{
    public function dashboard(Request $request, AdminDashboardController $adminDashboard): View|Response
    {
        if ($request->user()->isAdmin()) {
            return $adminDashboard->index($request);
        }

        $merchant = $request->user();

        return view('merchant.dashboard', [
            'linkCount' => $merchant->paymentLinks()->count(),
            'transactionCount' => $merchant->transactions()->count(),
            'transactions' => $merchant->transactions()->latest()->limit(5)->get(),
        ]);
    }

    public function transactions(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:initiated,completed,paid,failed,cancelled,refunded,reversed'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $transactions = $request->user()->transactions();

        if (! empty($filters['status'])) {
            $transactions->where('status', $filters['status']);
        }
        if (! empty($filters['search'])) {
            $transactions->where('reference', 'like', '%'.$filters['search'].'%');
        }

        return view('merchant.transactions', [
            'transactions' => $transactions->latest()->orderByDesc('id')->paginate(10)->withQueryString(),
        ]);
    }

    public function links(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', 'in:active,deactivated'],
            'search' => ['nullable', 'string', 'max:120'],
        ]);
        $links = $request->user()->paymentLinks()->with('merchantAccount');

        if (! empty($filters['status'])) {
            $links->where('status', $filters['status']);
        }
        if (! empty($filters['search'])) {
            $links->where('title', 'like', '%'.$filters['search'].'%');
        }

        return view('merchant.links', [
            'links' => $links->latest()->orderByDesc('id')->paginate(10)->withQueryString(),
            'merchantAccounts' => $request->user()->merchantAccounts()->where('is_active', true)->latest()->get(),
        ]);
    }

    public function storeLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'amount' => ['nullable', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'payment_destination' => ['required', 'string', 'max:40'],
        ]);

        $account = null;
        if ($validated['payment_destination'] !== 'paypal') {
            if (preg_match('/^account-([1-9][0-9]*)$/', $validated['payment_destination'], $matches) !== 1) {
                throw ValidationException::withMessages(['payment_destination' => 'Choose a merchant account or PayPal.']);
            }

            $account = $request->user()->merchantAccounts()->whereKey($matches[1])->firstOrFail();
            if (! $account->is_active) {
                throw ValidationException::withMessages(['payment_destination' => 'This merchant account is inactive.']);
            }
        }

        $request->user()->paymentLinks()->create([
            'title' => $validated['title'],
            'amount' => $validated['amount'] ?? null,
            'merchant_account_id' => $account?->id,
            'currency' => $account?->currency ?? 'USD',
            'public_id' => (string) Str::uuid(),
            'status' => 'active',
        ]);

        return redirect()->route('developer.links')->with('status', 'Payment link created.');
    }

    public function settings(): View
    {
        return view('merchant.settings');
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'business_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
        ]);

        $request->user()->update($validated);

        return redirect()->route('developer.settings')->with('status', 'Account details updated.');
    }

    public function withdrawals(): View
    {
        return view('merchant.withdrawals');
    }
}
