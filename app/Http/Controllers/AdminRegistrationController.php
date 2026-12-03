<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AdminRegistrationController extends Controller
{
    public function create(): Response|RedirectResponse
    {
        if (User::query()->where('role', 'admin')->exists() || ! $this->hasSetupKey()) {
            return redirect()->route('admin.login')->with('status', 'Ask an administrator for a registration invitation.');
        }

        return response()->view('merchant.admin-register', ['invitation' => null])
            ->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)],
            'setup_key' => ['required', 'string'],
        ]);
        $setupKey = config('kdpay.admin_setup_key');

        if (! $this->hasSetupKey() || ! hash_equals($setupKey, $validated['setup_key'])) {
            throw ValidationException::withMessages(['setup_key' => 'The setup code is invalid.']);
        }

        $admin = DB::transaction(function () use ($validated, $setupKey): User {
            if (User::query()->where('role', 'admin')->exists()) {
                throw ValidationException::withMessages(['setup_key' => 'Administrator setup has already been completed.']);
            }

            $claimed = DB::table('admin_invitations')->insertOrIgnore([
                'email' => $validated['email'],
                'token_hash' => hash('sha256', 'bootstrap:'.$setupKey),
                'expires_at' => now(),
                'used_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($claimed !== 1) {
                throw ValidationException::withMessages(['setup_key' => 'Administrator setup has already been completed.']);
            }

            $admin = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => $validated['password'],
                'is_active' => true,
            ]);
            $admin->forceFill(['role' => 'admin'])->save();

            return $admin;
        });

        return $this->login($request, $admin);
    }

    public function createFromInvitation(string $token): Response
    {
        $invitation = $this->invitation($token);

        return response()->view('merchant.admin-register', ['invitation' => $invitation])
            ->header('Cache-Control', 'private, no-store');
    }

    public function storeFromInvitation(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'password' => ['required', 'confirmed', Password::min(12)],
        ]);

        $admin = DB::transaction(function () use ($token, $validated): User {
            $invitation = DB::table('admin_invitations')
                ->where('token_hash', hash('sha256', $token))
                ->lockForUpdate()->first();

            if ($invitation === null || $invitation->used_at !== null || $invitation->expires_at <= now()->toDateTimeString()) {
                abort(404);
            }
            if (User::query()->where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages(['email' => 'An account with this email already exists.']);
            }

            $admin = User::query()->create([
                'name' => $validated['name'],
                'email' => $invitation->email,
                'password' => $validated['password'],
                'is_active' => true,
            ]);
            $admin->forceFill(['role' => 'admin'])->save();
            DB::table('admin_invitations')->where('id', $invitation->id)->update(['used_at' => now(), 'updated_at' => now()]);

            return $admin;
        });

        return $this->login($request, $admin);
    }

    private function invitation(string $token): object
    {
        $invitation = DB::table('admin_invitations')->where('token_hash', hash('sha256', $token))->first();

        abort_if($invitation === null || $invitation->used_at !== null || $invitation->expires_at <= now()->toDateTimeString(), 404);

        return $invitation;
    }

    private function hasSetupKey(): bool
    {
        return is_string(config('kdpay.admin_setup_key')) && Str::length(config('kdpay.admin_setup_key')) >= 32;
    }

    private function login(Request $request, User $admin): RedirectResponse
    {
        Auth::login($admin);
        $request->session()->regenerate();

        return redirect()->route('admin.dashboard');
    }
}
