<?php

namespace Tests\Feature\Sales;

use App\Models\Company;
use App\Models\DocumentSnapshot;
use App\Models\Invoice;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class LogoAndTemplateTest extends SalesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function png(int $w = 300, int $h = 120): UploadedFile
    {
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, 20, 20, 20));
        ob_start();
        imagepng($img);
        $bytes = ob_get_clean();

        return UploadedFile::fake()->createWithContent('logo.png', $bytes);
    }

    public function test_admin_uploads_logo_which_is_re_encoded_as_png(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/settings/company/logo', ['logo' => $this->png(1200, 400)])->assertRedirect()->assertSessionHasNoErrors();

        $path = $admin->company->fresh()->logo_path;
        $this->assertStringStartsWith("company-logos/{$admin->company_id}/logo-", $path);
        Storage::disk('local')->assertExists($path);
        [$w, $h, $type] = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame(IMAGETYPE_PNG, $type);
        $this->assertLessThanOrEqual(600, $w, 'Large logos are scaled down');
        $this->assertDatabaseHas('audit_logs', ['action' => 'company.logo_changed']);

        $this->actingAs($admin)->get('/settings/company/logo')->assertOk()->assertHeader('Content-Type', 'image/png');
    }

    public function test_dangerous_or_wrong_files_are_rejected(): void
    {
        $admin = $this->admin();
        $svg = UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $fakePng = UploadedFile::fake()->createWithContent('logo.png', '<?php echo "x"; ?>');
        $tooBig = UploadedFile::fake()->create('logo.png', 2048, 'image/png');

        foreach ([$svg, $fakePng, $tooBig] as $file) {
            $this->actingAs($admin)->post('/settings/company/logo', ['logo' => $file])->assertSessionHasErrors('logo');
        }

        $this->assertNull($admin->company->fresh()->logo_path);
    }

    public function test_staff_and_accounts_cannot_change_the_logo(): void
    {
        $staff = $this->staff();
        $accounts = $this->accounts(['company_id' => $staff->company_id]);

        $this->actingAs($staff)->post('/settings/company/logo', ['logo' => $this->png()])->assertForbidden();
        $this->actingAs($accounts)->post('/settings/company/logo', ['logo' => $this->png()])->assertForbidden();
        $this->assertNull(Company::find($staff->company_id)->logo_path);
    }

    public function test_issued_invoice_keeps_the_logo_it_was_issued_with(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/settings/company/logo', ['logo' => $this->png()]);
        $firstLogo = $admin->company->fresh()->logo_path;

        $this->actingAs($admin)->post('/invoices', $this->draftPayload($this->customerFor($admin)));
        $invoice = Invoice::sole();
        $this->actingAs($admin)->post("/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();

        $snapshot = DocumentSnapshot::sole();
        $this->assertSame('v2', $snapshot->template_version);
        $this->assertSame($firstLogo, $snapshot->payload['company']['logo_path']);

        // A new logo or removing it does not touch the issued invoice.
        $this->actingAs($admin)->post('/settings/company/logo', ['logo' => $this->png(200, 200)]);
        $this->actingAs($admin)->delete('/settings/company/logo');
        Storage::disk('local')->assertExists($firstLogo);

        $pdf = $this->actingAs($admin)->get("/invoices/{$invoice->id}/pdf")->getContent();
        $this->assertStringContainsString('/Subtype /Image', $pdf, 'The logo is embedded in the PDF');
    }

    public function test_new_documents_start_with_company_terms(): void
    {
        $admin = $this->admin();
        $admin->company->forceFill(['invoice_terms' => 'Deposit 50% tidak dikembalikan.', 'quotation_terms' => 'Sah 14 hari.'])->save();

        $this->actingAs($admin)->get('/invoices/create')->assertInertia(fn ($p) => $p->where('initial.terms', 'Deposit 50% tidak dikembalikan.'));
        $this->actingAs($admin)->get('/quotations/create')->assertInertia(fn ($p) => $p->where('initial.terms', 'Sah 14 hari.'));
    }

    public function test_custom_terms_on_one_document_are_printed_and_frozen(): void
    {
        $admin = $this->admin();
        $admin->company->forceFill(['invoice_terms' => 'Terma lalai.'])->save();

        $this->actingAs($admin)->post('/invoices', $this->draftPayload($this->customerFor($admin), ['terms' => "1. Terma khas untuk majlis ini.\n2. Bayaran penuh 3 hari sebelum acara."]));
        $invoice = Invoice::sole();
        $this->actingAs($admin)->post("/invoices/{$invoice->id}/issue");

        $this->assertStringContainsString('Terma khas untuk majlis ini', DocumentSnapshot::sole()->payload['terms']);

        $admin->company->forceFill(['invoice_terms' => 'Terma lalai baharu.'])->save();
        $this->assertStringContainsString('Terma khas', DocumentSnapshot::sole()->fresh()->payload['terms']);
    }
}
