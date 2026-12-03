<?php

namespace App\Services;

use App\Models\ApiClient;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class IssueApiClient
{
    /** @return array{client: ApiClient, secret: string} */
    public function issue(User $merchant): array
    {
        $secret = Str::random(64);
        $client = $merchant->apiClients()->create([
            'client_id' => 'kdp_'.Str::lower(Str::random(32)),
            'client_secret_hash' => Hash::make($secret),
            'is_active' => true,
        ]);

        return ['client' => $client, 'secret' => $secret];
    }
}
