<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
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
        $links = $request->user()->paymentLinks();

        if (! empty($filters['status'])) {
            $links->where('status', $filters['status']);
        }
        if (! empty($filters['search'])) {
            $links->where('title', 'like', '%'.$filters['search'].'%');
        }

        return view('merchant.links', [
            'links' => $links->latest()->orderByDesc('id')->paginate(10)->withQueryString(),
        ]);
    }

    public function storeLink(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'amount' => ['nullable', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'currency' => ['required', 'in:'.implode(',', config('kdpay.supported_currencies'))],
        ]);

        $request->user()->paymentLinks()->create([
            ...$validated,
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
