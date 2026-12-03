<?php

namespace App\Http\Middleware;

use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class AuthenticateApiClient
{
    public function handle(Request $request, Closure $next): Response
    {
        $plainTextToken = $request->bearerToken();

        if ($plainTextToken === null) {
            return response()->json(['message' => 'A bearer token is required.'], 401);
        }

        $token = ApiToken::query()
            ->with('apiClient.merchant')
            ->where('token_hash', hash('sha256', $plainTextToken))
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        $client = $token?->apiClient;
        $merchant = $client?->merchant;

        if ($token === null || $client === null || $merchant === null || ! $client->is_active || ! $merchant->is_active || $merchant->isAdmin()) {
            return response()->json(['message' => 'The bearer token is invalid or expired.'], 401);
        }

        $token->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('api_token', $token);
        $request->attributes->set('api_client', $client);
        $request->setUserResolver(fn () => $merchant);

        $response = null;

        try {
            $response = $next($request);

            return $response;
        } finally {
            DB::table('api_request_logs')->insert([
                'merchant_id' => $merchant->id,
                'api_client_id' => $client->id,
                'method' => $request->method(),
                'path' => $request->path(),
                'status_code' => $response?->getStatusCode(),
                'created_at' => now(),
            ]);
        }
    }
}
