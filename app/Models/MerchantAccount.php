<?php

namespace App\Models;

use Database\Factories\MerchantAccountFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MerchantAccount extends Model
{
    /** @use HasFactory<MerchantAccountFactory> */
    use HasFactory;

    public const SUPPORTED_COUNTRIES = [
        'LS' => ['name' => 'Lesotho', 'currency' => 'LSL', 'providers' => ['mpesa']],
        'KE' => ['name' => 'Kenya', 'currency' => 'KES', 'providers' => ['airtel_money']],
        'ZA' => ['name' => 'South Africa', 'currency' => 'ZAR', 'providers' => ['mtn_momo']],
        'BW' => ['name' => 'Botswana', 'currency' => 'BWP', 'providers' => ['orange_money']],
    ];

    protected $attributes = ['is_active' => true];

    protected $fillable = ['name', 'country_code', 'provider', 'short_code', 'currency'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'verified_at' => 'datetime'];
    }

    public function merchant(): BelongsTo
    {
        return $this->belongsTo(User::class, 'merchant_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function paymentLinks(): HasMany
    {
        return $this->hasMany(PaymentLink::class);
    }

    public function transactions(): HasMany
    {
        return $this->hasMany(PaymentTransaction::class);
    }
}
