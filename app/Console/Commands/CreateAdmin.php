<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Signature('kd-pay:admin {email : Existing account email to grant administrator access}')]
#[Description('Grant administrator access to an existing account')]
class CreateAdmin extends Command
{
    public function handle(): int
    {
        $user = User::query()->where('email', Str::lower(trim($this->argument('email'))))->first();

        if ($user === null) {
            $this->error('Account not found.');

            return self::FAILURE;
        }

        DB::transaction(function () use ($user): void {
            $user->forceFill(['role' => 'admin'])->save();
            $user->apiClients()->where('is_active', true)->update(['is_active' => false]);
            $user->apiClients()->get()->each(function ($client): void {
                $client->tokens()->whereNull('revoked_at')->update(['revoked_at' => now()]);
            });
        });
        $this->info('Administrator access granted. Existing API clients were revoked.');

        return self::SUCCESS;
    }
}
