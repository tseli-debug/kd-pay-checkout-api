<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MerchantAccount;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MerchantAccountController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => $request->user()->merchantAccounts()->latest()->get()
            ->map(fn (MerchantAccount $account): array => [
                'id' => $account->id,
                'name' => $account->name,
                'country_code' => $account->country_code,
                'provider' => $account->provider,
                'short_code' => $account->short_code,
                'currency' => $account->currency,
                'is_active' => $account->is_active,
                'is_verified' => $account->verified_at !== null,
            ])]);
    }
}
