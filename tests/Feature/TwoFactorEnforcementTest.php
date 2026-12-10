<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Tests\TestCase;

class TwoFactorEnforcementTest extends TestCase
{
    public function test_admin_without_two_factor_is_sent_to_security_settings(): void
    {
        $admin = User::factory()->role(Role::Admin)->withoutTwoFactor()->create();

        $this->actingAs($admin)->get('/')->assertRedirect('/settings/security');
        $this->actingAs($admin)->get('/settings/company')->assertRedirect('/settings/security');
        $this->actingAs($admin)->get('/settings/security')->assertOk();
    }

    public function test_accounts_without_two_factor_is_sent_to_security_settings(): void
    {
        $accounts = User::factory()->role(Role::Accounts)->withoutTwoFactor()->create();

        $this->actingAs($accounts)->get('/')->assertRedirect('/settings/security');
    }

    public function test_staff_without_two_factor_can_use_the_app(): void
    {
        $this->actingAs($this->staff())->get('/')->assertOk();
    }

    public function test_requirement_can_be_switched_off_by_config(): void
    {
        config(['kotakflash.require_mfa_for_privileged' => false]);
        $admin = User::factory()->role(Role::Admin)->withoutTwoFactor()->create();

        $this->actingAs($admin)->get('/')->assertOk();
    }

    public function test_privileged_user_cannot_turn_two_factor_off(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->delete('/user/two-factor-authentication')
            ->assertForbidden();

        $this->assertTrue($admin->fresh()->hasTwoFactorEnabled());
    }

    public function test_staff_can_turn_two_factor_on_and_see_pending_state(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)
            ->withSession(['auth.password_confirmed_at' => time()])
            ->post('/user/two-factor-authentication')
            ->assertRedirect();

        $staff->refresh();
        $this->assertNotNull($staff->two_factor_secret);
        $this->assertNull($staff->two_factor_confirmed_at);

        $this->actingAs($staff)->get('/settings/security')
            ->assertInertia(fn ($page) => $page->where('twoFactor.pendingConfirmation', true)->where('twoFactor.enabled', false));
    }
}
