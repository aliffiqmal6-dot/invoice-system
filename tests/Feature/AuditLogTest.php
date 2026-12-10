<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Company;
use App\Support\Audit\AuditLogger;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    private function makeLog(): AuditLog
    {
        $admin = $this->admin();

        return app(AuditLogger::class)->record('test.action', $admin, ['a' => 1], ['a' => 2], 'testing', $admin);
    }

    public function test_audit_records_cannot_be_updated(): void
    {
        $log = $this->makeLog();

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->where('id', $log->id)->update(['action' => 'tampered']);
    }

    public function test_audit_records_cannot_be_deleted(): void
    {
        $log = $this->makeLog();

        $this->expectException(QueryException::class);
        DB::table('audit_logs')->where('id', $log->id)->delete();
    }

    public function test_audit_table_cannot_be_truncated(): void
    {
        $this->makeLog();

        $this->expectException(QueryException::class);
        DB::statement('TRUNCATE audit_logs');
    }

    public function test_company_change_without_signed_in_user_is_logged_to_that_company(): void
    {
        $company = Company::factory()->create();

        $log = app(AuditLogger::class)->record('company.logo_changed', $company, null, ['logo_path' => 'x']);

        $this->assertSame($company->id, $log->company_id);
        $this->assertNull($log->actor_id);
    }

    public function test_sensitive_values_are_redacted(): void
    {
        $admin = $this->admin();

        $log = app(AuditLogger::class)->record('test.secret', $admin, null, ['password' => 'hunter2', 'two_factor_secret' => 'x', 'name' => 'ok'], actor: $admin);

        $this->assertSame('[redacted]', $log->new_values['password']);
        $this->assertSame('[redacted]', $log->new_values['two_factor_secret']);
        $this->assertSame('ok', $log->new_values['name']);
    }
}
