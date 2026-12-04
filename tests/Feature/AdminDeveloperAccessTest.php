<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\MerchantAccount;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

class AdminDeveloperAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
    }

    public function test_registration_issues_a_one_time_client_secret(): void
    {
        $response = $this->post('/register', [
            'name' => 'Jane Doe', 'business_name' => 'Jane Store', 'email' => 'jane@example.test',
            'password' => 'a-strong-password', 'password_confirmation' => 'a-strong-password',
            'role' => 'admin',
        ]);

        $response->assertRedirect(route('developer.credentials'));
        $merchant = User::query()->where('email', 'jane@example.test')->firstOrFail();
        $client = $merchant->apiClients()->firstOrFail();
        $secret = session('new_client_secret');
        $this->assertSame('developer', $merchant->role);
        $this->assertTrue(Hash::check($secret, $client->client_secret_hash));
        $this->get('/developers/credentials')->assertOk()->assertSee($secret);
        $this->get('/developers/credentials')->assertOk()->assertDontSee($secret);
    }

    public function test_each_private_area_sends_guests_to_its_own_login(): void
    {
        $this->get('/admin')->assertRedirect(route('admin.login'));
        $this->get('/developers/credentials')->assertRedirect(route('developer.login'));
    }

    public function test_developer_can_create_and_revoke_only_their_own_client(): void
    {
        $merchant = User::factory()->create(['password' => Hash::make('a-strong-password')]);
        $other = User::factory()->create();
        $otherClient = $other->apiClients()->create([
            'client_id' => 'kdp_'.Str::lower(Str::random(32)),
            'client_secret_hash' => Hash::make(Str::random(64)),
        ]);

        $this->actingAs($merchant)->post('/developers/credentials', ['password' => 'wrong-password'])
            ->assertSessionHasErrors('password');
        $this->assertSame(0, $merchant->apiClients()->count());
        $this->post('/developers/credentials', ['password' => 'a-strong-password'])
            ->assertRedirect(route('developer.credentials'));
        $client = $merchant->apiClients()->firstOrFail();
        $this->delete('/developers/credentials/'.$otherClient->id, ['password' => 'a-strong-password'])
            ->assertNotFound();
        $this->delete('/developers/credentials/'.$client->id, ['password' => 'a-strong-password'])
            ->assertRedirect(route('developer.credentials'));
        $this->assertFalse($client->fresh()->is_active);
        $this->assertTrue($otherClient->fresh()->is_active);
    }

    public function test_admin_sees_all_merchants_and_developer_cannot_open_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $first = User::factory()->create(['business_name' => 'First Store']);
        $second = User::factory()->create(['business_name' => 'Second Store']);
        $first->transactions()->create([
            'reference' => 'FIRST-PAID', 'provider' => 'paypal', 'amount' => '12.50', 'currency' => 'LSL', 'status' => 'paid',
        ]);
        $second->transactions()->create([
            'reference' => 'SECOND-PAID', 'provider' => 'mpesa', 'amount' => '20.00', 'currency' => 'LSL', 'status' => 'completed',
        ]);
        $second->transactions()->create([
            'reference' => 'USD-PAID', 'provider' => 'paypal', 'amount' => '5.00', 'currency' => 'USD', 'status' => 'paid',
        ]);

        $this->actingAs($admin)->get('/admin')->assertOk()
            ->assertSee('FIRST-PAID')->assertSee('SECOND-PAID')->assertSee('LSL 32.50')->assertSee('USD 5.00');
        $this->get('/dashboard')->assertOk()->assertSee('Admin dashboard');
        $this->get('/admin?merchant_id='.$first->id)->assertOk()
            ->assertSee('FIRST-PAID')->assertDontSee('SECOND-PAID');
        $this->actingAs($first)->get('/admin')->assertForbidden();
        $this->get('/admin/payment-links')->assertForbidden();
        $this->get('/admin/activity')->assertForbidden();
        $this->get('/developers/dashboard')->assertOk()->assertSee('FIRST-PAID')->assertDontSee('SECOND-PAID');
        $this->actingAs($admin)->get('/developers/credentials')->assertForbidden();
    }

    public function test_staff_and_developer_login_forms_reject_the_other_role(): void
    {
        $admin = User::factory()->create(['role' => 'admin', 'password' => Hash::make('a-strong-password')]);
        $merchant = User::factory()->create(['password' => Hash::make('a-strong-password')]);

        $this->post('/admin/login', ['email' => $merchant->email, 'password' => 'a-strong-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/developers/login', ['email' => $admin->email, 'password' => 'a-strong-password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/login', ['email' => $admin->email, 'password' => 'a-strong-password'])
            ->assertRedirect(route('admin.dashboard'));
    }

    public function test_admin_credentials_cannot_access_merchant_api(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $secret = Str::random(64);
        $client = $admin->apiClients()->create([
            'client_id' => 'kdp_'.Str::lower(Str::random(32)),
            'client_secret_hash' => Hash::make($secret),
        ]);

        $this->postJson('/api/v1/oauth/token', [
            'grant_type' => 'client_credentials', 'client_id' => $client->client_id, 'client_secret' => $secret,
        ])->assertUnauthorized();
    }

    public function test_admin_can_see_authenticated_api_activity_without_secrets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $merchant = User::factory()->create(['business_name' => 'API Store']);
        $secret = Str::random(64);
        $client = $merchant->apiClients()->create([
            'client_id' => 'kdp_'.Str::lower(Str::random(32)),
            'client_secret_hash' => Hash::make($secret),
        ]);
        $token = $this->postJson('/api/v1/oauth/token', [
            'grant_type' => 'client_credentials', 'client_id' => $client->client_id, 'client_secret' => $secret,
        ])->json('access_token');
        $account = MerchantAccount::factory()->for($merchant, 'merchant')->create();

        $this->withToken($token)->postJson('/api/v1/payment-links', ['title' => 'API sale', 'amount' => '10.00', 'merchant_account_id' => $account->id])
            ->assertCreated();

        $this->assertDatabaseHas('api_request_logs', [
            'merchant_id' => $merchant->id, 'api_client_id' => $client->id,
            'method' => 'POST', 'path' => 'api/v1/payment-links', 'status_code' => 201,
        ]);
        $this->actingAs($admin)->get('/admin')->assertOk()->assertSee('API Store')->assertSee('api/v1/payment-links')->assertDontSee($secret);
        $this->get('/admin/activity')->assertOk()->assertSee('api/v1/oauth/token')->assertSee('api/v1/payment-links')->assertDontSee($secret);
        $this->get('/admin/payment-links')->assertOk()->assertSee('API sale');
    }

    public function test_promoting_an_account_to_admin_revokes_its_api_access(): void
    {
        $merchant = User::factory()->create();
        $client = $merchant->apiClients()->create([
            'client_id' => 'kdp_'.Str::lower(Str::random(32)),
            'client_secret_hash' => Hash::make(Str::random(64)),
        ]);
        $token = $client->tokens()->create([
            'token_hash' => hash('sha256', Str::random(80)), 'expires_at' => now()->addHour(),
        ]);

        $this->artisan('kd-pay:admin', ['email' => $merchant->email])->assertSuccessful();

        $this->assertTrue($merchant->fresh()->isAdmin());
        $this->assertFalse($client->fresh()->is_active);
        $this->assertNotNull(ApiToken::query()->findOrFail($token->id)->revoked_at);
    }
}
