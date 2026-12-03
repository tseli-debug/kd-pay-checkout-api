<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\IssueApiClient;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class MerchantRegistrationController extends Controller
{
    public function create(): View
    {
        return view('merchant.register');
    }

    public function store(Request $request, IssueApiClient $issuer): RedirectResponse
    {
        if (is_string($request->input('email'))) {
            $request->merge(['email' => Str::lower(trim($request->input('email')))]);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'business_name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'confirmed', Password::min(12)],
        ]);

        [$merchant, $issued] = DB::transaction(function () use ($validated, $issuer): array {
            $merchant = User::query()->create($validated);

            return [$merchant, $issuer->issue($merchant)];
        });
        event(new Registered($merchant));
        Auth::login($merchant->refresh());
        $request->session()->regenerate();

        return redirect()->route('developer.credentials')->with([
            'new_client_id' => $issued['client']->client_id,
            'new_client_secret' => $issued['secret'],
        ]);
    }
}
