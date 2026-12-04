<?php

namespace Database\Seeders;

use App\Models\MerchantAccount;
use App\Models\User;
use Illuminate\Database\Seeder;

class MerchantAccountSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! app()->environment('local')) {
            return;
        }

        $developer = User::query()->where('email', 'demo-developer@example.test')->first()
            ?? User::factory()->create([
                'name' => 'Demo Developer',
                'business_name' => 'Demo Store',
                'email' => 'demo-developer@example.test',
            ]);

        if (! $developer->merchantAccounts()->where('short_code', '000000')->exists()) {
            MerchantAccount::factory()->for($developer, 'merchant')->create([
                'name' => 'Demo Store M-Pesa',
                'short_code' => '000000',
            ]);
        }
    }
}
