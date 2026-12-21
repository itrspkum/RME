<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserManagementAndRbacTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_authenticated_user_can_access_dashboard_and_stats_json(): void
    {
        $dokter = User::query()->where('username', 'dr.hendra')->firstOrFail();

        $this->actingAs($dokter)
            ->withSession(['last_activity_ts' => time()])
            ->get('/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Utama SIMRS EMR');

        $this->actingAs($dokter)
            ->withSession(['last_activity_ts' => time()])
            ->getJson('/dashboard/stats')
            ->assertOk()
            ->assertJsonStructure([
                'kpis' => ['today_visits', 'outpatient_count', 'inpatient_count', 'igd_count', 'medical_records_count', 'satusehat_success_rate'],
                'systemStats',
                'visitTrend',
                'topDiagnoses',
                'doctorStats',
            ]);
    }

    public function test_non_admin_cannot_access_user_management_or_roles_or_audit(): void
    {
        $dokter = User::query()->where('username', 'dr.hendra')->firstOrFail();

        $this->actingAs($dokter)
            ->withSession(['last_activity_ts' => time()])
            ->get('/admin/users')
            ->assertForbidden();

        $this->actingAs($dokter)
            ->withSession(['last_activity_ts' => time()])
            ->get('/admin/roles')
            ->assertForbidden();

        $this->actingAs($dokter)
            ->withSession(['last_activity_ts' => time()])
            ->get('/admin/audit-logs')
            ->assertForbidden();
    }

    public function test_admin_can_create_update_toggle_and_reset_password_user(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $perawatRole = Role::query()->where('code', 'perawat')->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['last_activity_ts' => time()])
            ->post('/admin/users', [
                'name' => 'Ns. Budi Baru',
                'username' => 'ns.budi',
                'email' => 'ns.budi@simrs.local',
                'role_id' => $perawatRole->id,
                'nip' => '199901012025011009',
                'unit_name' => 'IGD',
                'is_active' => 1,
                'password' => 'Password123!',
                'password_confirmation' => 'Password123!',
            ])
            ->assertRedirect(route('admin.users.index'));

        $created = User::query()->where('username', 'ns.budi')->firstOrFail();
        $this->assertTrue($created->is_active);
        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditAction::CREATE->value,
            'module' => 'users',
            'auditable_id' => $created->id,
        ]);

        // Update user
        $this->actingAs($admin)
            ->withSession(['last_activity_ts' => time()])
            ->put("/admin/users/{$created->id}", [
                'name' => 'Ns. Budi Updated',
                'username' => 'ns.budi',
                'email' => 'ns.budi@simrs.local',
                'role_id' => $perawatRole->id,
                'unit_name' => 'Rawat Inap Mawar',
                'is_active' => 1,
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertSame('Ns. Budi Updated', $created->fresh()->name);

        // Toggle status
        $this->actingAs($admin)
            ->withSession(['last_activity_ts' => time()])
            ->patch("/admin/users/{$created->id}/toggle-status")
            ->assertRedirect(route('admin.users.index'));

        $this->assertFalse($created->fresh()->is_active);

        // Reset password
        $this->actingAs($admin)
            ->withSession(['last_activity_ts' => time()])
            ->patch("/admin/users/{$created->id}/reset-password", [
                'password' => 'NewPassword99!',
                'password_confirmation' => 'NewPassword99!',
            ])
            ->assertRedirect(route('admin.users.index'));

        $this->assertDatabaseHas('audit_logs', [
            'action' => AuditAction::RESET_PASSWORD->value,
            'auditable_id' => $created->id,
        ]);
    }

    public function test_admin_can_update_role_permissions(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $casemix = Role::query()->where('code', 'casemix')->firstOrFail();
        $dashboardPerm = Permission::query()->where('code', 'dashboard.view')->firstOrFail();
        $documentsPerm = Permission::query()->where('code', 'documents.view')->firstOrFail();

        $this->actingAs($admin)
            ->withSession(['last_activity_ts' => time()])
            ->put("/admin/roles/{$casemix->id}/permissions", [
                'permissions' => [$dashboardPerm->id, $documentsPerm->id],
            ])
            ->assertRedirect(route('admin.roles.index'));

        $this->assertCount(2, $casemix->fresh()->permissions);
    }
}
