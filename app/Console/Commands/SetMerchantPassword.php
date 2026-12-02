<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class SetMerchantPassword extends Command
{
    protected $signature = 'kd-pay:set-password {email : The merchant account email}';

    protected $description = 'Set a merchant portal password interactively';

    public function handle(): int
    {
        $merchant = User::query()->where('email', Str::lower(trim($this->argument('email'))))->first();

        if ($merchant === null) {
            $this->error('Merchant account not found.');

            return self::FAILURE;
        }

        if (! $this->input->isInteractive()) {
            $this->error('This command requires an interactive terminal.');

            return self::FAILURE;
        }

        $password = $this->secret('New password (at least 12 characters)');
        $confirmation = $this->secret('Confirm password');

        if (! is_string($password) || mb_strlen($password) < 12 || $password !== $confirmation) {
            $this->error('Passwords must match and contain at least 12 characters.');

            return self::FAILURE;
        }

        $merchant->update(['password' => $password]);
        $this->info('Merchant portal password updated.');

        return self::SUCCESS;
    }
}
