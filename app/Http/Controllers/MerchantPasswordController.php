<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class MerchantPasswordController extends Controller
{
    public function request(): View
    {
        return view('merchant.forgot-password');
    }

    public function email(Request $request): RedirectResponse
    {
        $validated = $request->validate(['email' => ['required', 'string', 'email', 'max:255']]);
        Password::sendResetLink(['email' => Str::lower($validated['email'])]);

        return back()->with('status', 'If an account exists for that email, a password reset link has been sent.');
    }

    public function edit(Request $request, string $token): View
    {
        return view('merchant.reset-password', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'confirmed', PasswordRule::min(12)],
        ]);
        $validated['email'] = Str::lower($validated['email']);

        $status = Password::reset($validated, function (User $merchant, string $password): void {
            $merchant->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            event(new PasswordReset($merchant));
        });

        if ($status !== Password::PASSWORD_RESET) {
            return back()->withErrors(['email' => 'This password reset link is invalid or has expired.'])->onlyInput('email');
        }

        return redirect()->route('login')->with('status', 'Your password has been reset. You can now log in.');
    }
}
