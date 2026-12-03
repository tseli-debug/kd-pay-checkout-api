<?php

namespace App\Http\Controllers;

use App\Models\ApiClient;
use App\Services\IssueApiClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class DeveloperCredentialController extends Controller
{
    public function index(Request $request): Response
    {
        return response()->view('merchant.credentials', [
            'clients' => $request->user()->apiClients()->latest()->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, IssueApiClient $issuer): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        $issued = $issuer->issue($request->user());

        return redirect()->route('developer.credentials')->with([
            'new_client_id' => $issued['client']->client_id,
            'new_client_secret' => $issued['secret'],
        ]);
    }

    public function destroy(Request $request, ApiClient $client): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']]);
        abort_unless($client->merchant_id === $request->user()->id, 404);

        $client->update(['is_active' => false]);
        $client->tokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);

        return redirect()->route('developer.credentials')->with('status', 'API client revoked.');
    }
}
