<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    public function test_admin_adds_user_who_receives_password_link(): void
    {
        Notification::fake();
        $admin = $this->admin();

        $this->actingAs($admin)->post('/settings/users', [
            'name' => 'Krew Ujian',
            'email' => 'Krew@Example.test',
            'role' => 'staff',
        ])->assertRedirect()->assertSessionHas('success');

        $user = User::where('email', 'krew@example.test')->sole();
        $this->assertSame($admin->company_id, $user->company_id);
        $this->assertTrue($user->hasRole('staff'));
        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertTrue(AuditLog::where('action', 'user.created')->where('subject_id', $user->id)->exists());
    }

    public function test_admin_changes_role_and_deactivates_colleague_with_audit(): void
    {
        $admin = $this->admin();
        $colleague = $this->staff(['company_id' => $admin->company_id]);

        $this->actingAs($admin)->put("/settings/users/{$colleague->id}", [
            'role' => 'accounts',
            'is_active' => false,
            'reason' => 'Berhenti kerja',
        ])->assertRedirect();

        $colleague->refresh();
        $this->assertTrue($colleague->hasRole('accounts'));
        $this->assertFalse($colleague->hasRole('staff'));
        $this->assertFalse($colleague->is_active);

        $log = AuditLog::where('action', 'user.updated')->sole();
        $this->assertSame(['role' => 'staff', 'is_active' => true], $log->old_values);
        $this->assertSame('Berhenti kerja', $log->reason);
    }

    public function test_admin_cannot_change_own_role_or_deactivate_self(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put("/settings/users/{$admin->id}", ['role' => 'staff', 'is_active' => false])
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->hasRole('admin'));
        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_duplicate_email_and_unknown_role_are_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/settings/users', ['name' => 'A', 'email' => $admin->email, 'role' => 'staff'])
            ->assertSessionHasErrors('email');
        $this->actingAs($admin)->post('/settings/users', ['name' => 'B', 'email' => 'b@example.test', 'role' => 'superuser'])
            ->assertSessionHasErrors('role');
    }

    public function test_user_can_switch_language(): void
    {
        $staff = $this->staff(['locale' => 'ms']);

        $this->actingAs($staff)->put('/settings/locale', ['locale' => 'en'])->assertRedirect();
        $this->assertSame('en', $staff->fresh()->locale);

        $this->actingAs($staff)->put('/settings/locale', ['locale' => 'xx'])->assertSessionHasErrors('locale');
    }
}
