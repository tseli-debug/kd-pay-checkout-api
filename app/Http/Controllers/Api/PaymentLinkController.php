<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PaymentLink;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PaymentLinkController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $links = PaymentLink::query()->with('merchantAccount')
            ->where('merchant_id', $request->user()->id)
            ->latest()
            ->paginate(25);

        return response()->json([
            'data' => collect($links->items())->map(fn (PaymentLink $link) => $this->present($link)),
            'meta' => [
                'current_page' => $links->currentPage(),
                'last_page' => $links->lastPage(),
                'per_page' => $links->perPage(),
                'total' => $links->total(),
            ],
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'amount' => ['nullable', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'currency' => ['sometimes', 'in:'.implode(',', config('kdpay.supported_currencies'))],
            'merchant_account_id' => ['nullable', 'integer'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'success_url' => ['nullable', 'url', 'max:2048'],
            'cancel_url' => ['nullable', 'url', 'max:2048'],
        ]);

        /** @var User $merchant */
        $merchant = $request->user();
        $account = isset($validated['merchant_account_id'])
            ? $merchant->merchantAccounts()->whereKey($validated['merchant_account_id'])->firstOrFail()
            : null;

        if ($account !== null && ! $account->is_active) {
            throw ValidationException::withMessages(['merchant_account_id' => 'This merchant account is inactive.']);
        }
        if ($account === null && ($validated['currency'] ?? null) !== 'USD') {
            throw ValidationException::withMessages(['merchant_account_id' => 'Choose a registered merchant account for mobile-money payment links.']);
        }
        if ($account !== null && isset($validated['currency']) && $validated['currency'] !== $account->currency) {
            throw ValidationException::withMessages(['currency' => 'The currency must match the selected merchant account.']);
        }

        $link = $merchant->paymentLinks()->create([
            ...$validated,
            'public_id' => (string) Str::uuid(),
            'currency' => $account?->currency ?? 'USD',
            'status' => 'active',
        ]);

        $link->setRelation('merchantAccount', $account);

        return response()->json(['data' => $this->present($link)], 201);
    }

    public function show(Request $request, string $publicId): JsonResponse
    {
        $link = PaymentLink::query()->with('merchantAccount')
            ->where('merchant_id', $request->user()->id)
            ->where('public_id', $publicId)
            ->firstOrFail();

        return response()->json(['data' => $this->present($link)]);
    }

    public function deactivate(Request $request, string $publicId): JsonResponse
    {
        $link = PaymentLink::query()->with('merchantAccount')
            ->where('merchant_id', $request->user()->id)
            ->where('public_id', $publicId)
            ->firstOrFail();

        $link->update(['status' => 'deactivated']);

        return response()->json(['data' => $this->present($link->refresh())]);
    }

    private function present(PaymentLink $link): array
    {
        return [
            'id' => $link->public_id,
            'title' => $link->title,
            'description' => $link->description,
            'amount' => $link->amount,
            'currency' => $link->currency,
            'merchant_account_id' => $link->merchant_account_id,
            'provider' => $link->merchantAccount?->provider,
            'status' => $link->status,
            'expires_at' => $link->expires_at?->toISOString(),
            'checkout_url' => rtrim(config('kdpay.checkout_url'), '/').'/'.$link->public_id,
            'created_at' => $link->created_at->toISOString(),
        ];
    }
}
