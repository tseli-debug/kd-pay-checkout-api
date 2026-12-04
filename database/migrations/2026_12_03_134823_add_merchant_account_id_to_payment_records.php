<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('payment_links', function (Blueprint $table) {
            $table->foreignId('merchant_account_id')->nullable()->constrained()->nullOnDelete();
        });
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->foreignId('merchant_account_id')->nullable()->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merchant_account_id');
        });
        Schema::table('payment_links', function (Blueprint $table) {
            $table->dropConstrainedForeignId('merchant_account_id');
        });
    }
};
