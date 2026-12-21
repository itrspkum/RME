<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthAndAuditTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_user_can_login_with_username_and_creates_audit_log(): void
    {
        $response = $this->post('/login', [
            'identity' => 'admin',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();

        $this->assertDatabaseHas('audit_logs', [
            'username' => 'admin',
            'action' => AuditAction::LOGIN->value,
            'module' => 'auth',
        ]);
    }

    public function test_user_can_login_with_email(): void
    {
        $response = $this->post('/login', [
            'identity' => 'dokter@simrs.local',
            'password' => 'Password123!',
        ]);

        $response->assertRedirect(route('dashboard'));
        $this->assertAuthenticated();
    }

    public function test_inactive_user_cannot_login(): void
    {
        $user = User::query()->where('username', 'dr.hendra')->firstOrFail();
        $user->update(['is_active' => false]);

        $response = $this->post('/login', [
            'identity' => 'dr.hendra',
            'password' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('identity');
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'username' => 'dr.hendra',
            'action' => AuditAction::LOGIN_FAILED->value,
        ]);
    }

    public function test_logout_logs_audit_and_invalidates_session(): void
    {
        $user = User::query()->where('username', 'admin')->firstOrFail();

        $this->actingAs($user)
            ->withSession(['last_activity_ts' => time()])
            ->post('/logout')
            ->assertRedirect(route('login'));

        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'username' => 'admin',
            'action' => AuditAction::LOGOUT->value,
        ]);
    }

    public function test_idle_session_timeout_logs_out_user(): void
    {
        $user = User::query()->where('username', 'admin')->firstOrFail();
        $expiredTimestamp = time() - (((int) config('session.lifetime', 30)) * 60) - 60;

        $response = $this->actingAs($user)
            ->withSession(['last_activity_ts' => $expiredTimestamp])
            ->get('/dashboard');

        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $this->assertDatabaseHas('audit_logs', [
            'username' => 'admin',
            'action' => AuditAction::SESSION_TIMEOUT->value,
        ]);
    }

    public function test_hospital_setting_supports_encrypted_values(): void
    {
        \App\Models\HospitalSetting::setValue('satusehat_client_secret_test', 'super-secret-token', 'satusehat', true);

        $raw = \App\Models\HospitalSetting::query()->where('key', 'satusehat_client_secret_test')->value('value');
        $this->assertNotSame('super-secret-token', $raw);
        $this->assertSame('super-secret-token', \App\Models\HospitalSetting::getValue('satusehat_client_secret_test'));
    }
}
