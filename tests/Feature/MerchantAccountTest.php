<?php

namespace Tests\Feature;

use App\Models\MerchantAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class MerchantAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_merchant_account_pages_and_registration_work_with_an_old_config_cache(): void
    {
        config()->set('kdpay.merchant_account_countries', null);
        $developer = User::factory()->create();
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($developer)->get(route('developer.merchant-accounts'))
            ->assertOk()->assertSee('Lesotho')->assertSee('Kenya')
            ->assertSee('South Africa')->assertSee('Botswana');

        $this->post(route('developer.merchant-accounts.store'), [
            'name' => 'Kenya store',
            'country_code' => 'KE',
            'provider' => 'airtel_money',
            'short_code' => '654321',
        ])->assertRedirect(route('developer.merchant-accounts'));

        $this->assertDatabaseHas('merchant_accounts', [
            'merchant_id' => $developer->id, 'name' => 'Kenya store', 'currency' => 'KES',
        ]);
        $this->actingAs($admin)->get(route('admin.merchant-accounts'))
            ->assertOk()->assertSee('Kenya store');
    }

    public function test_developer_registers_multiple_accounts_with_country_currency_and_pending_status(): void
    {
        $developer = User::factory()->create();

        $this->actingAs($developer)->post(route('developer.merchant-accounts.store'), [
            'name' => 'Lesotho store',
            'country_code' => 'LS',
            'provider' => 'mpesa',
            'short_code' => '123456',
            'currency' => 'USD',
            'verified_at' => now()->toISOString(),
        ])->assertRedirect(route('developer.merchant-accounts'));

        $this->post(route('developer.merchant-accounts.store'), [
            'name' => 'Kenya store',
            'country_code' => 'KE',
            'provider' => 'airtel_money',
            'short_code' => '654321',
        ])->assertRedirect(route('developer.merchant-accounts'));

        $this->post(route('developer.merchant-accounts.store'), [
            'name' => 'Second Lesotho store',
            'country_code' => 'LS',
            'provider' => 'mpesa',
            'short_code' => '222333',
        ])->assertRedirect(route('developer.merchant-accounts'));

        $this->assertDatabaseHas('merchant_accounts', [
            'merchant_id' => $developer->id,
            'name' => 'Lesotho store',
            'currency' => 'LSL',
            'verified_at' => null,
        ]);
        $this->assertDatabaseHas('merchant_accounts', [
            'merchant_id' => $developer->id,
            'name' => 'Kenya store',
            'currency' => 'KES',
        ]);
        $this->assertSame(3, $developer->merchantAccounts()->count());
        $this->get(route('developer.merchant-accounts'))->assertOk()
            ->assertSee('Lesotho store')->assertSee('Kenya store')
            ->assertSee('Pending verification');
    }

    public function test_registration_rejects_wrong_provider_and_duplicate_short_code(): void
    {
        $developer = User::factory()->create();
        MerchantAccount::factory()->create(['short_code' => '123456']);

        $this->actingAs($developer)->post(route('developer.merchant-accounts.store'), [
            'name' => 'Wrong provider', 'country_code' => 'KE',
            'provider' => 'mpesa', 'short_code' => '777777',
        ])->assertSessionHasErrors('provider');

        $this->post(route('developer.merchant-accounts.store'), [
            'name' => 'Duplicate', 'country_code' => 'LS',
            'provider' => 'mpesa', 'short_code' => '123456',
        ])->assertSessionHasErrors('short_code');

        $this->assertSame(0, $developer->merchantAccounts()->count());
    }

    public function test_payment_links_use_selected_account_and_reject_another_developers_account(): void
    {
        $developer = User::factory()->create();
        $ownAccount = MerchantAccount::factory()->for($developer, 'merchant')->create([
            'country_code' => 'BW', 'provider' => 'orange_money', 'currency' => 'BWP',
        ]);
        $otherAccount = MerchantAccount::factory()->create();

        $this->actingAs($developer)->post(route('developer.links.store'), [
            'title' => 'My payment', 'payment_destination' => 'account-'.$ownAccount->id,
            'currency' => 'USD',
        ])->assertRedirect(route('developer.links'));

        $this->assertDatabaseHas('payment_links', [
            'merchant_id' => $developer->id,
            'merchant_account_id' => $ownAccount->id,
            'currency' => 'BWP',
        ]);

        $this->post(route('developer.links.store'), [
            'title' => 'Other payment', 'payment_destination' => 'account-'.$otherAccount->id,
        ])->assertNotFound();
        $this->assertDatabaseCount('payment_links', 1);
    }

    public function test_pending_account_blocks_checkout_until_admin_verifies_it(): void
    {
        $developer = User::factory()->create();
        $account = MerchantAccount::factory()->for($developer, 'merchant')->create(['name' => 'Main store']);
        $link = $developer->paymentLinks()->create([
            'public_id' => (string) Str::uuid(), 'title' => 'Purchase',
            'amount' => '10.00', 'merchant_account_id' => $account->id, 'currency' => 'LSL', 'status' => 'active',
        ]);
        config()->set('kdpay.providers.mpesa.enabled', true);

        $this->getJson('/api/v1/checkout/'.$link->public_id)->assertOk()
            ->assertJsonPath('data.merchant.name', 'Main store')
            ->assertJsonPath('data.payment_methods.0.code', 'mpesa')
            ->assertJsonPath('data.payment_methods.0.available', false)
            ->assertJsonCount(1, 'data.payment_methods')
            ->assertJsonCount(1, 'data.mobile_money_countries');

        $this->postJson('/api/v1/checkout/'.$link->public_id.'/transactions', [
            'provider' => 'paypal',
        ])->assertUnprocessable()->assertJsonPath('code', 'payment_provider_not_allowed');
        $this->postJson('/api/v1/checkout/'.$link->public_id.'/transactions', [
            'provider' => 'mpesa', 'phone' => '+26658123456',
        ])->assertStatus(503)->assertJsonPath('code', 'merchant_account_pending_verification');
        $this->assertDatabaseCount('payment_transactions', 0);

        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($developer)->post(route('admin.merchant-accounts.verify', $account), ['confirmed' => '1'])->assertForbidden();
        $this->actingAs($admin)->get(route('admin.merchant-accounts'))->assertOk()
            ->assertSee('Main store')->assertSee($account->short_code);
        $this->actingAs($admin)->post(route('admin.merchant-accounts.verify', $account), [])->assertSessionHasErrors('confirmed');
        $this->post(route('admin.merchant-accounts.verify', $account), ['confirmed' => '1'])
            ->assertRedirect(route('admin.merchant-accounts'));

        $this->assertDatabaseHas('merchant_accounts', ['id' => $account->id, 'verified_by' => $admin->id]);
        $this->getJson('/api/v1/checkout/'.$link->public_id)
            ->assertJsonPath('data.payment_methods.0.available', true);
    }

    public function test_authenticated_api_lists_only_own_accounts_and_derives_link_currency(): void
    {
        $developer = User::factory()->create();
        $ownAccount = MerchantAccount::factory()->for($developer, 'merchant')->create([
            'country_code' => 'ZA', 'provider' => 'mtn_momo', 'currency' => 'ZAR',
        ]);
        $otherAccount = MerchantAccount::factory()->create();
        $token = $this->apiTokenFor($developer);

        $this->withToken($token)->getJson('/api/v1/merchant-accounts')->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $ownAccount->id);

        $this->postJson('/api/v1/payment-links', [
            'title' => 'Cross account', 'merchant_account_id' => $otherAccount->id,
        ])->assertNotFound();

        $this->postJson('/api/v1/payment-links', [
            'title' => 'Wrong currency', 'merchant_account_id' => $ownAccount->id, 'currency' => 'LSL',
        ])->assertUnprocessable()->assertJsonValidationErrors('currency');

        $linkResponse = $this->postJson('/api/v1/payment-links', [
            'title' => 'Valid link', 'merchant_account_id' => $ownAccount->id,
        ]);
        $linkResponse->assertCreated()->assertJsonPath('data.currency', 'ZAR')
            ->assertJsonPath('data.merchant_account_id', $ownAccount->id);

        $this->getJson('/api/v1/checkout/'.$linkResponse->json('data.id'))
            ->assertJsonPath('data.payment_methods.0.code', 'mtn_momo')
            ->assertJsonPath('data.payment_methods.0.available', false)
            ->assertJsonPath('data.mobile_money_countries.0.code', 'ZA');
    }

    public function test_mpesa_uses_verified_short_code_and_attributes_transaction_to_account(): void
    {
        $developer = User::factory()->create();
        $account = MerchantAccount::factory()->verified()->for($developer, 'merchant')->create(['short_code' => '998877']);
        $link = $developer->paymentLinks()->create([
            'public_id' => (string) Str::uuid(), 'title' => 'Purchase', 'amount' => '10.00',
            'merchant_account_id' => $account->id, 'currency' => 'LSL', 'status' => 'active',
        ]);
        $privateKey = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $publicKey = openssl_pkey_get_details($privateKey)['key'];
        config()->set([
            'kdpay.mpesa.enabled' => true,
            'kdpay.mpesa.api_key' => 'test-api-key',
            'kdpay.mpesa.public_key' => $publicKey,
            'kdpay.mpesa.service_provider_code' => '111111',
            'kdpay.mpesa.callback_url' => 'https://example.test/api/v1/webhooks/mpesa',
            'kdpay.mpesa.callback_token' => 'test-callback-token',
        ]);
        Http::fake([
            'https://openapi.m-pesa.com/sandbox/ipg/v2/vodacomLES/getSession/' => Http::response([
                'output_ResponseCode' => 'INS-0', 'output_SessionID' => 'session-key',
            ]),
            'https://openapi.m-pesa.com/sandbox/ipg/v2/vodacomLES/c2bPayment/singleStage/' => Http::response([
                'output_ResponseCode' => 'INS-0', 'output_ConversationID' => 'conversation-id',
            ]),
        ]);

        $this->postJson('/api/v1/checkout/'.$link->public_id.'/transactions', [
            'provider' => 'mpesa', 'phone' => '+26658123456',
        ])->assertCreated()->assertJsonPath('data.provider', 'mpesa');

        $this->assertDatabaseHas('payment_transactions', [
            'merchant_id' => $developer->id, 'merchant_account_id' => $account->id,
            'payment_link_id' => $link->id, 'currency' => 'LSL',
        ]);
        Http::assertSent(fn (HttpRequest $request): bool => str_contains($request->url(), 'c2bPayment/singleStage')
            && $request->data()['input_ServiceProviderCode'] === '998877');
    }

    private function apiTokenFor(User $developer): string
    {
        $plainToken = Str::random(80);
        $client = $developer->apiClients()->create([
            'client_id' => 'kdp_'.Str::lower(Str::random(32)),
            'client_secret_hash' => bcrypt(Str::random(64)),
            'is_active' => true,
        ]);
        $client->tokens()->create(['token_hash' => hash('sha256', $plainToken), 'expires_at' => now()->addHour()]);

        return $plainToken;
    }
}
