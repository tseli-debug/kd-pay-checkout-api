<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\View\View;

class MerchantSessionController extends Controller
{
    public function create(): View
    {
        return view('merchant.login', [
            'showAdminRegistration' => request()->routeIs('admin.login')
                && is_string(config('kdpay.admin_setup_key'))
                && Str::length(config('kdpay.admin_setup_key')) >= 32
                && ! User::query()->where('role', 'admin')->exists(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = Str::lower($credentials['email']);
        $requiredRole = match (true) {
            $request->routeIs('admin.login.store') => 'admin',
            $request->routeIs('developer.login.store') => 'developer',
            default => null,
        };

        if (! Auth::attempt([...$credentials, 'is_active' => true, ...($requiredRole ? ['role' => $requiredRole] : [])])) {
            return back()->withErrors(['email' => 'These credentials do not match an active account.'])->onlyInput('email');
        }

        $request->session()->regenerate();

        return redirect()->intended(Auth::user()->isAdmin() ? route('admin.dashboard') : route('developer.dashboard'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
