<?php

namespace App\Http\Controllers;

use App\Models\PaymentLink;
use App\Models\PaymentTransaction;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminDashboardController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'merchant_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', 'in:initiated,completed,paid,failed,cancelled,refunded,reversed'],
        ]);
        $transactions = PaymentTransaction::query()->with(['merchant', 'merchantAccount']);

        if (! empty($filters['merchant_id'])) {
            $transactions->where('merchant_id', $filters['merchant_id']);
        }
        if (! empty($filters['status'])) {
            $transactions->where('status', $filters['status']);
        }

        return response()->view('merchant.admin-dashboard', [
            'merchantCount' => User::query()->where('role', 'developer')->count(),
            'linkCount' => PaymentLink::query()->count(),
            'transactionCount' => PaymentTransaction::query()->count(),
            'confirmedVolumes' => collect(config('kdpay.supported_currencies'))
                ->mapWithKeys(fn (string $currency): array => [
                    $currency => PaymentTransaction::query()
                        ->whereIn('status', ['paid', 'completed'])
                        ->where('currency', $currency)
                        ->sum('amount'),
                ]),
            'transactions' => $transactions->latest()->paginate(20)->withQueryString(),
            'merchants' => User::query()->where('role', 'developer')
                ->withCount(['paymentLinks', 'transactions'])
                ->orderBy('business_name')->get(),
            'recentLinks' => PaymentLink::query()->with(['merchant', 'merchantAccount'])->latest()->limit(10)->get(),
            'apiRequests' => DB::table('api_request_logs')
                ->join('users', 'users.id', '=', 'api_request_logs.merchant_id')
                ->select('api_request_logs.*', 'users.business_name', 'users.name')
                ->latest('api_request_logs.created_at')->limit(20)->get(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function activity(Request $request): View
    {
        $filters = $request->validate(['merchant_id' => ['nullable', 'integer', 'exists:users,id']]);
        $requests = DB::table('api_request_logs')
            ->join('users', 'users.id', '=', 'api_request_logs.merchant_id')
            ->select('api_request_logs.*', 'users.business_name', 'users.name');

        if (! empty($filters['merchant_id'])) {
            $requests->where('api_request_logs.merchant_id', $filters['merchant_id']);
        }

        return view('merchant.admin-activity', [
            'requests' => $requests->orderByDesc('api_request_logs.id')->paginate(25)->withQueryString(),
        ]);
    }

    public function links(): View
    {
        return view('merchant.admin-links', [
            'links' => PaymentLink::query()->with(['merchant', 'merchantAccount'])->latest()->paginate(25),
        ]);
    }
}
