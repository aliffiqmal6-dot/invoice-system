<?php

namespace Tests\Feature;

use App\Models\Company;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlatformTest extends TestCase
{
    public function test_tests_run_on_postgresql(): void
    {
        $this->assertSame('pgsql', DB::connection()->getDriverName());
    }

    public function test_security_headers_and_request_id_are_set(): void
    {
        $response = $this->get('/login');

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9\-]{8,64}$/', $response->headers->get('X-Request-Id'));
    }

    public function test_signed_in_pages_are_not_cached(): void
    {
        $response = $this->actingAs($this->staff())->get('/');

        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_dashboard_shows_real_setup_checklist_and_no_figures(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->get('/')
            ->assertInertia(fn ($page) => $page
                ->component('dashboard')
                ->where('setup.canEdit', false)
                ->has('setup.missing', 6));
    }

    public function test_install_command_creates_company_and_admin_once(): void
    {
        $this->artisan('kotakflash:install', [
            '--company' => 'Ujian Enterprise',
            '--name' => 'Pemilik Ujian',
            '--email' => 'owner@example.test',
            '--password' => 'Ujian12345678',
        ])->assertSuccessful();

        $owner = User::where('email', 'owner@example.test')->sole();
        $this->assertTrue($owner->hasRole('admin'));
        $this->assertSame('Ujian Enterprise', $owner->company->legal_name);
        $this->assertSame(1, Company::count());

        $this->artisan('kotakflash:install', [
            '--company' => 'Second', '--name' => 'X', '--email' => 'x@example.test', '--password' => 'Ujian12345678',
        ])->assertFailed();
        $this->assertSame(1, Company::count());
    }

    public function test_english_is_the_default_language(): void
    {
        $this->artisan('kotakflash:install', [
            '--company' => 'Test Enterprise', '--name' => 'Owner', '--email' => 'owner@example.test', '--password' => 'Ujian12345678',
        ])->assertSuccessful();

        $owner = User::where('email', 'owner@example.test')->sole();
        $this->assertSame('en', $owner->locale);
        $this->assertSame('en', $owner->company->default_locale);

        $this->get('/login')->assertInertia(fn ($page) => $page->where('locale', 'en'));
    }

    public function test_install_command_rejects_weak_password(): void
    {
        $this->artisan('kotakflash:install', [
            '--company' => 'Ujian', '--name' => 'X', '--email' => 'x@example.test', '--password' => 'short',
        ])->assertFailed();

        $this->assertSame(0, Company::count());
    }
}
