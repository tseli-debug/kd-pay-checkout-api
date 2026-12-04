<?php

namespace App\Http\Controllers;

use App\Models\MerchantAccount;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MerchantAccountController extends Controller
{
    public function index(Request $request): View
    {
        return view('merchant.merchant-accounts', [
            'accounts' => $request->user()->merchantAccounts()->latest()->get(),
            'countries' => config('kdpay.merchant_account_countries') ?: MerchantAccount::SUPPORTED_COUNTRIES,
            'providers' => config('kdpay.providers'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        if (is_string($request->input('short_code'))) {
            $request->merge(['short_code' => trim($request->input('short_code'))]);
        }

        $countries = config('kdpay.merchant_account_countries') ?: MerchantAccount::SUPPORTED_COUNTRIES;
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'country_code' => ['required', Rule::in(array_keys($countries))],
            'provider' => ['required', 'string', 'max:24'],
            'short_code' => ['required', 'string', 'max:80'],
        ]);

        $country = $countries[$validated['country_code']];
        if (! in_array($validated['provider'], $country['providers'], true)) {
            throw ValidationException::withMessages(['provider' => 'Select a provider available for the chosen country.']);
        }

        if (DB::table('merchant_accounts')
            ->where('country_code', $validated['country_code'])
            ->where('provider', $validated['provider'])
            ->where('short_code', $validated['short_code'])->exists()) {
            throw ValidationException::withMessages(['short_code' => 'This merchant short code is already registered.']);
        }

        $request->user()->merchantAccounts()->create([
            'name' => $validated['name'],
            'country_code' => $validated['country_code'],
            'provider' => $validated['provider'],
            'short_code' => $validated['short_code'],
            'currency' => $country['currency'],
        ]);

        return redirect()->route('developer.merchant-accounts')->with('status', 'Merchant account added. An administrator must verify it before it can receive payments.');
    }
}
