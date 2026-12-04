<?php

namespace Tests\Feature;

use App\Models\MerchantAccount;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class MerchantPortalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
    }

    public function test_merchant_pages_require_authentication(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/transactions')->assertRedirect('/login');
        $this->get('/payment-links')->assertRedirect('/login');
    }

    public function test_registration_and_password_reset_are_accessible_from_login(): void
    {
        $this->get('/login')->assertOk()->assertSee(route('developer.register'))->assertSee(route('password.request'));
        $this->get('/register')->assertOk()->assertSee('Create account');
        $this->get('/forgot-password')->assertOk()->assertSee('Send reset link');
    }

    public function test_password_reset_does_not_reveal_whether_an_email_exists(): void
    {
        $this->post('/forgot-password', ['email' => 'missing@example.test'])
            ->assertSessionHas('status', 'If an account exists for that email, a password reset link has been sent.');
    }

    public function test_a_merchant_can_register_and_choose_their_password(): void
    {
        $this->post('/register', [
            'name' => 'Jane Doe',
            'business_name' => 'Jane Store',
            'phone' => '+26658123456',
            'email' => 'JANE@example.test',
            'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
            'is_active' => false,
        ])->assertRedirect(route('developer.credentials'));

        $merchant = User::query()->where('email', 'jane@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($merchant);
        $this->assertTrue($merchant->is_active);
        $this->assertSame('Jane Store', $merchant->business_name);
        $this->assertTrue(Hash::check('a-strong-password', $merchant->password));
        $this->assertSame(1, $merchant->apiClients()->count());
        $this->get('/dashboard')->assertOk();
    }

    public function test_registration_rejects_duplicate_emails_and_invalid_passwords(): void
    {
        User::factory()->create(['email' => 'jane@example.test']);

        $this->post('/register', [
            'name' => 'Jane Doe', 'business_name' => 'Jane Store', 'email' => 'JANE@example.test',
            'password' => 'short', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['email', 'password']);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }

    public function test_existing_merchant_receives_a_password_reset_link(): void
    {
        $merchant = User::factory()->create();
        Notification::fake();

        $this->post('/forgot-password', ['email' => $merchant->email])
            ->assertSessionHas('status');

        Notification::assertSentTo($merchant, ResetPassword::class);
    }

    public function test_a_merchant_can_reset_their_password_with_a_valid_token(): void
    {
        $merchant = User::factory()->create();
        $token = Password::createToken($merchant);

        $this->post('/reset-password', [
            'token' => $token, 'email' => $merchant->email,
            'password' => 'a-new-secure-password', 'password_confirmation' => 'a-new-secure-password',
        ])->assertRedirect(route('login'));

        $this->assertTrue(Hash::check('a-new-secure-password', $merchant->fresh()->password));
        $this->post('/reset-password', [
            'token' => $token, 'email' => $merchant->email,
            'password' => 'another-secure-password', 'password_confirmation' => 'another-secure-password',
        ])->assertSessionHasErrors('email');
        $this->assertTrue(Hash::check('a-new-secure-password', $merchant->fresh()->password));
    }

    public function test_active_merchant_can_log_in_with_their_password(): void
    {
        $merchant = User::factory()->create(['password' => Hash::make('secret-password'), 'is_active' => true]);

        $this->post('/login', ['email' => strtoupper($merchant->email), 'password' => 'secret-password'])
            ->assertRedirect(route('developer.dashboard'));

        $this->assertAuthenticatedAs($merchant);
    }

    public function test_inactive_merchant_cannot_log_in(): void
    {
        $merchant = User::factory()->create(['password' => Hash::make('secret-password'), 'is_active' => false]);

        $this->post('/login', ['email' => $merchant->email, 'password' => 'secret-password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_a_deactivated_merchant_cannot_use_an_existing_session(): void
    {
        $merchant = User::factory()->create(['is_active' => false]);

        $this->actingAs($merchant)->get('/dashboard')->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_an_administrator_can_set_a_merchant_portal_password(): void
    {
        $merchant = User::factory()->create();

        $this->artisan('kd-pay:set-password', ['email' => $merchant->email])
            ->expectsQuestion('New password (at least 12 characters)', 'a-secure-password')
            ->expectsQuestion('Confirm password', 'a-secure-password')
            ->assertSuccessful();

        $this->assertTrue(Hash::check('a-secure-password', $merchant->fresh()->password));
    }

    public function test_merchant_can_create_a_payment_link(): void
    {
        $merchant = User::factory()->create(['is_active' => true]);
        $account = MerchantAccount::factory()->for($merchant, 'merchant')->create();

        $this->actingAs($merchant)->post('/payment-links', [
            'title' => 'Example payment', 'amount' => '12.50', 'payment_destination' => 'account-'.$account->id,
        ])->assertRedirect(route('developer.links'));

        $this->assertDatabaseHas('payment_links', [
            'merchant_id' => $merchant->id, 'merchant_account_id' => $account->id, 'title' => 'Example payment', 'amount' => '12.50', 'currency' => 'LSL', 'status' => 'active',
        ]);
    }

    public function test_merchant_can_still_create_a_paypal_usd_link_without_a_short_code(): void
    {
        $merchant = User::factory()->create();

        $this->actingAs($merchant)->post('/payment-links', [
            'title' => 'PayPal payment', 'amount' => '12.50', 'payment_destination' => 'paypal',
        ])->assertRedirect(route('developer.links'));

        $this->assertDatabaseHas('payment_links', [
            'merchant_id' => $merchant->id, 'merchant_account_id' => null,
            'title' => 'PayPal payment', 'currency' => 'USD',
        ]);
    }

    public function test_a_merchant_can_update_their_account_details(): void
    {
        $merchant = User::factory()->create(['is_active' => true]);

        $this->actingAs($merchant)->patch('/settings', [
            'name' => 'Updated Name', 'business_name' => 'Updated Business', 'phone' => '+26658123456',
        ])->assertRedirect(route('developer.settings'));

        $this->assertDatabaseHas('users', [
            'id' => $merchant->id, 'name' => 'Updated Name', 'business_name' => 'Updated Business', 'phone' => '+26658123456',
        ]);
    }

    public function test_merchants_only_see_their_own_records(): void
    {
        $merchant = User::factory()->create(['is_active' => true]);
        $other = User::factory()->create();
        $merchant->paymentLinks()->create(['public_id' => (string) Str::uuid(), 'title' => 'Own link', 'currency' => 'LSL', 'status' => 'active']);
        $other->paymentLinks()->create(['public_id' => (string) Str::uuid(), 'title' => 'Other link', 'currency' => 'LSL', 'status' => 'active']);
        $merchant->transactions()->create(['reference' => 'OWN-REFERENCE', 'provider' => 'mpesa', 'amount' => '10.00', 'currency' => 'LSL', 'status' => 'initiated']);
        $other->transactions()->create(['reference' => 'OTHER-REFERENCE', 'provider' => 'mpesa', 'amount' => '10.00', 'currency' => 'LSL', 'status' => 'initiated']);

        $this->actingAs($merchant)->get('/payment-links')->assertOk()->assertSee('Own link')->assertDontSee('Other link');
        $this->get('/transactions')->assertOk()->assertSee('OWN-REFERENCE')->assertDontSee('OTHER-REFERENCE');
        $this->get('/dashboard')->assertOk()->assertSee('OWN-REFERENCE')->assertDontSee('OTHER-REFERENCE');
        $this->get('/transactions?search=OTHER')->assertOk()->assertDontSee('OTHER-REFERENCE')->assertDontSee('OWN-REFERENCE');
        $this->get('/payment-links?search=Other')->assertOk()->assertDontSee('Other link')->assertDontSee('Own link');
    }
}
