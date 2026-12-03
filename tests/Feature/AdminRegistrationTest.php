<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AdminRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config()->set('app.key', 'base64:AAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAAA=');
        config()->set('kdpay.admin_setup_key', 'qa-setup-code-with-adequate-length');
    }

    public function test_first_admin_self_registers_with_setup_code_once(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee(route('admin.register'));
        $this->get('/admin/register')->assertOk()->assertSee('Admin setup code');
        $payload = [
            'name' => 'QA Admin', 'email' => 'ADMIN@example.test',
            'password' => 'a-strong-password', 'password_confirmation' => 'a-strong-password',
            'setup_key' => 'qa-setup-code-with-adequate-length', 'role' => 'developer',
        ];

        $this->post('/admin/register', [...$payload, 'setup_key' => 'wrong-code'])
            ->assertSessionHasErrors('setup_key');
        $this->assertDatabaseCount('users', 0);
        $this->post('/admin/register', $payload)->assertRedirect(route('admin.dashboard'));

        $admin = User::query()->where('email', 'admin@example.test')->firstOrFail();
        $this->assertAuthenticatedAs($admin);
        $this->assertTrue($admin->isAdmin());
        $this->assertSame(0, $admin->apiClients()->count());
        $this->post('/logout');
        $this->get('/admin/register')->assertRedirect(route('admin.login'));
        $this->post('/admin/register', [...$payload, 'email' => 'second@example.test'])
            ->assertSessionHasErrors('setup_key');
        $this->assertDatabaseCount('users', 1);
    }

    public function test_admin_bootstrap_is_disabled_without_a_setup_code(): void
    {
        config()->set('kdpay.admin_setup_key', null);

        $this->get('/admin/register')->assertRedirect(route('admin.login'));
        $this->post('/admin/register', [
            'name' => 'Unknown', 'email' => 'unknown@example.test',
            'password' => 'a-strong-password', 'password_confirmation' => 'a-strong-password',
            'setup_key' => 'guessed-code',
        ])->assertSessionHasErrors('setup_key');
        $this->assertDatabaseCount('users', 0);
    }

    public function test_admin_invites_staff_who_self_register_once(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $developer = User::factory()->create();

        $this->actingAs($developer)->post('/admin/invitations', ['email' => 'staff@example.test'])
            ->assertForbidden();
        $this->assertDatabaseCount('admin_invitations', 0);
        $this->actingAs($admin)->post('/admin/invitations', ['email' => 'STAFF@example.test'])
            ->assertRedirect(route('admin.dashboard'));

        $invitationUrl = session('invitation_url');
        $invitationPath = parse_url($invitationUrl, PHP_URL_PATH);
        $token = basename($invitationPath);
        $this->assertDatabaseHas('admin_invitations', [
            'email' => 'staff@example.test',
            'token_hash' => hash('sha256', $token),
            'invited_by' => $admin->id,
        ]);
        $this->assertSame(0, DB::table('admin_invitations')->where('token_hash', $token)->count());
        $this->get('/admin')->assertOk()->assertSee($invitationUrl);
        $this->get('/admin')->assertOk()->assertDontSee($invitationUrl);

        $this->post('/logout');
        $this->get($invitationPath)->assertOk()->assertSee('staff@example.test');
        $this->post($invitationPath, [
            'name' => 'New Staff', 'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password', 'role' => 'developer',
            'email' => 'attacker@example.test',
        ])->assertRedirect(route('admin.dashboard'));

        $staff = User::query()->where('email', 'staff@example.test')->firstOrFail();
        $this->assertTrue($staff->isAdmin());
        $this->assertDatabaseMissing('users', ['email' => 'attacker@example.test']);
        $this->assertSame(0, $staff->apiClients()->count());
        $this->post('/logout');
        $this->get($invitationPath)->assertNotFound();
        $this->post($invitationPath, [
            'name' => 'Another Staff', 'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertNotFound();
        $this->assertDatabaseCount('users', 3);
    }

    public function test_expired_invitation_cannot_create_an_admin(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/admin/invitations', ['email' => 'staff@example.test']);
        $invitationPath = parse_url(session('invitation_url'), PHP_URL_PATH);
        DB::table('admin_invitations')->update(['expires_at' => now()->subMinute()]);

        $this->post('/logout');
        $this->get($invitationPath)->assertNotFound();
        $this->post($invitationPath, [
            'name' => 'Staff', 'password' => 'a-strong-password',
            'password_confirmation' => 'a-strong-password',
        ])->assertNotFound();
        $this->assertDatabaseCount('users', 1);
    }
}
