<?php

namespace Tests\Feature;

use App\Enums\Permission;
use App\Enums\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    public function test_staff_cannot_open_or_change_company_settings(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->get('/settings/company')->assertForbidden();
        $this->actingAs($staff)->put('/settings/company', ['legal_name' => 'Hijack'])->assertForbidden();
        $this->assertNotSame('Hijack', $staff->company->fresh()->legal_name);
    }

    public function test_accounts_cannot_change_company_settings_or_users(): void
    {
        $accounts = $this->accounts();

        $this->actingAs($accounts)->get('/settings/company')->assertForbidden();
        $this->actingAs($accounts)->get('/settings/users')->assertForbidden();
    }

    public function test_staff_cannot_manage_users(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->get('/settings/users')->assertForbidden();
        $this->actingAs($staff)->post('/settings/users', [
            'name' => 'X', 'email' => 'x@example.test', 'role' => 'admin',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@example.test']);
    }

    public function test_admin_cannot_touch_a_user_of_another_company(): void
    {
        $admin = $this->admin();
        $outsider = $this->staff(); // factory creates a separate company

        $this->assertNotSame($admin->company_id, $outsider->company_id);

        $this->actingAs($admin)
            ->put("/settings/users/{$outsider->id}", ['role' => 'admin', 'is_active' => true])
            ->assertNotFound();

        $this->assertFalse($outsider->fresh()->hasRole('admin'));
    }

    public function test_user_list_only_shows_own_company(): void
    {
        $admin = $this->admin();
        $colleague = $this->staff(['company_id' => $admin->company_id]);
        $outsider = $this->staff();

        $this->actingAs($admin)->get('/settings/users')
            ->assertOk()
            ->assertSee($colleague->email)
            ->assertDontSee($outsider->email);
    }

    public function test_role_permissions_match_the_matrix(): void
    {
        $staff = $this->staff();
        $accounts = $this->accounts();
        $admin = $this->admin();

        foreach ([Permission::PaymentsVerify, Permission::ReportsFinancial, Permission::BankDetailsView, Permission::DataExport, Permission::DocumentsReverse] as $p) {
            $this->assertFalse($staff->can($p->value), "Staff must not have {$p->value}");
            $this->assertTrue($accounts->can($p->value), "Accounts must have {$p->value}");
        }

        foreach ([Permission::SettingsManage, Permission::UsersManage, Permission::PeriodsReopen] as $p) {
            $this->assertFalse($accounts->can($p->value), "Accounts must not have {$p->value}");
            $this->assertTrue($admin->can($p->value), "Admin must have {$p->value}");
        }

        // Owner decision 2026-12-10: Staff issue quotations and invoices and share the PDF with clients.
        foreach ([Permission::PaymentsRecord, Permission::QuotationsIssue, Permission::InvoicesIssue, Permission::DocumentsSend] as $p) {
            $this->assertTrue($staff->can($p->value), "Staff must have {$p->value}");
        }
        $this->assertSame(count(Permission::cases()), $admin->getAllPermissions()->count());
    }

    public function test_seeder_is_idempotent(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame(count(Role::cases()), \Spatie\Permission\Models\Role::count());
        $this->assertSame(count(Permission::cases()), \Spatie\Permission\Models\Permission::count());
    }

    public function test_shared_props_hide_settings_links_from_staff(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->get('/')
            ->assertInertia(fn ($page) => $page
                ->where('can.manageSettings', false)
                ->where('can.manageUsers', false)
                ->where('auth.user.role', 'staff'));
    }

    public function test_user_without_role_has_no_privileges(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get('/settings/company')->assertForbidden();
    }
}
