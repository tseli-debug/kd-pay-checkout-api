<?php

namespace App\Http\Controllers;

use App\Models\MerchantAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminMerchantAccountController extends Controller
{
    public function index(): View
    {
        return view('merchant.admin-merchant-accounts', [
            'accounts' => MerchantAccount::query()->with('merchant')->latest()->paginate(25),
            'providers' => config('kdpay.providers'),
            'countries' => config('kdpay.merchant_account_countries') ?: MerchantAccount::SUPPORTED_COUNTRIES,
        ]);
    }

    public function verify(Request $request, MerchantAccount $account): RedirectResponse
    {
        $request->validate(['confirmed' => ['required', 'accepted']]);
        $account->forceFill(['verified_at' => now(), 'verified_by' => $request->user()->id])->save();

        return redirect()->route('admin.merchant-accounts')->with('status', 'Merchant account verified.');
    }
}
