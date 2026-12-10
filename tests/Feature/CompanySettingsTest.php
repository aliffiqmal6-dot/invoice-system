<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class CompanySettingsTest extends TestCase
{
    private function validPayload(array $overrides = []): array
    {
        return array_merge([
            'legal_name' => 'Ujian Enterprise',
            'trading_name' => 'Ujian Booth',
            'ssm_registration_no' => '',
            'tin' => '',
            'sst_registration_no' => '',
            'address_line1' => 'No. 1, Jalan Ujian',
            'address_line2' => '',
            'postcode' => '40000',
            'city' => 'Shah Alam',
            'state' => 'Selangor',
            'phone' => '+60 3-0000 0000',
            'email' => 'hello@example.test',
            'website' => '',
            'bank_name' => 'Bank Ujian',
            'bank_account_name' => 'Ujian Enterprise',
            'bank_account_no' => '0000-0000-0000',
            'default_locale' => 'ms',
            'fiscal_year_start_month' => 1,
            'default_payment_terms_days' => 14,
            'quotation_terms' => '',
            'invoice_terms' => '',
        ], $overrides);
    }

    public function test_admin_sees_company_settings(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get('/settings/company')
            ->assertOk()
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('settings/company')
                ->where('company.legal_name', $admin->company->legal_name));
    }

    public function test_admin_updates_company_and_change_is_audited_with_request_id(): void
    {
        $admin = $this->admin();
        $before = $admin->company->legal_name;

        $this->actingAs($admin)
            ->withHeader('X-Request-Id', 'test-request-0001')
            ->put('/settings/company', $this->validPayload())
            ->assertRedirect()
            ->assertSessionHas('success');

        $company = $admin->company->fresh();
        $this->assertSame('Ujian Enterprise', $company->legal_name);
        $this->assertNull($company->ssm_registration_no, 'Empty identifiers must stay null, never invented');

        $log = AuditLog::where('action', 'company.updated')->sole();
        $this->assertSame($admin->id, $log->actor_id);
        $this->assertSame($company->id, $log->company_id);
        $this->assertSame('test-request-0001', $log->request_id);
        $this->assertSame($before, $log->old_values['legal_name']);
        $this->assertSame('Ujian Enterprise', $log->new_values['legal_name']);
    }

    public function test_saving_without_changes_writes_no_audit_record(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put('/settings/company', $this->validPayload());
        $this->actingAs($admin)->put('/settings/company', $this->validPayload());

        $this->assertSame(1, AuditLog::where('action', 'company.updated')->count());
    }

    public function test_invalid_values_are_rejected(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->put('/settings/company', $this->validPayload([
            'legal_name' => '',
            'tin' => '<script>alert(1)</script>',
            'postcode' => 'ABC',
            'fiscal_year_start_month' => 13,
            'default_payment_terms_days' => -1,
            'default_locale' => 'fr',
            'email' => 'not-an-email',
        ]))->assertSessionHasErrors([
            'legal_name', 'tin', 'postcode', 'fiscal_year_start_month', 'default_payment_terms_days', 'default_locale', 'email',
        ]);
    }

    public function test_database_rejects_impossible_fiscal_month(): void
    {
        $admin = $this->admin();

        $this->expectException(QueryException::class);
        $admin->company->forceFill(['fiscal_year_start_month' => 0])->save();
    }

    public function test_validation_messages_are_in_malay_for_malay_users(): void
    {
        $admin = $this->admin(['locale' => 'ms']);

        $this->actingAs($admin)->put('/settings/company', $this->validPayload(['legal_name' => '']))
            ->assertSessionHasErrors(['legal_name' => 'nama perniagaan berdaftar diperlukan.']);
    }
}
