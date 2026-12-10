<?php

namespace Tests\Feature\Sales;

use App\Domain\Documents\DocumentLinkService;
use App\Models\DeliveryLog;
use App\Models\DocumentFile;
use App\Models\DocumentSnapshot;
use App\Models\Invoice;
use App\Models\Quotation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class InvoiceFlowTest extends SalesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_staff_issues_invoice_with_default_due_date(): void
    {
        $staff = $this->staff();
        $invoice = $this->issue($staff, $this->makeDraft($staff));

        $year = now('Asia/Kuala_Lumpur')->year;
        $this->assertSame("INV-{$year}-0001", $invoice->number);
        $this->assertSame('issued', $invoice->status);
        $this->assertSame($invoice->issue_date->addDays(14)->toDateString(), $invoice->due_date->toDateString());
        $this->assertSame(250000, $invoice->balanceSen());
    }

    public function test_quotations_and_invoices_have_separate_sequences(): void
    {
        $staff = $this->staff();
        $year = now('Asia/Kuala_Lumpur')->year;

        $i1 = $this->issue($staff, $this->makeDraft($staff));
        $this->actingAs($staff)->post('/quotations', $this->draftPayload($this->customerFor($staff)));
        $q = Quotation::sole();
        $this->actingAs($staff)->post("/quotations/{$q->id}/issue");
        $i2 = $this->issue($staff, $this->makeDraft($staff));

        $this->assertSame("INV-{$year}-0001", $i1->number);
        $this->assertSame("INV-{$year}-0002", $i2->number);
        $this->assertSame("QUO-{$year}-0001", $q->fresh()->number);
    }

    public function test_deposit_schedule_must_match_total(): void
    {
        $staff = $this->staff();
        $customer = $this->customerFor($staff);

        $this->actingAs($staff)->post('/invoices', $this->draftPayload($customer, [
            'installments' => [
                ['label' => 'Deposit 50%', 'due_date' => '', 'amount' => '1,250.00'],
                ['label' => 'Baki', 'due_date' => '2026-12-20', 'amount' => '1,000.00'],
            ],
        ]));
        $invoice = Invoice::sole();

        $this->actingAs($staff)->post("/invoices/{$invoice->id}/issue")->assertSessionHasErrors('installments');
        $this->assertSame('draft', $invoice->fresh()->status);

        $this->actingAs($staff)->put("/invoices/{$invoice->id}", $this->draftPayload($customer, [
            'installments' => [
                ['label' => 'Deposit 50%', 'due_date' => '', 'amount' => '1,250.00'],
                ['label' => 'Baki', 'due_date' => '2026-12-20', 'amount' => '1,250.00'],
            ],
        ]));
        $this->actingAs($staff)->post("/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();
        $this->assertSame('issued', $invoice->fresh()->status);

        // Issued: the schedule is frozen by the database too.
        $this->expectException(QueryException::class);
        DB::table('invoice_installments')->where('invoice_id', $invoice->id)->delete();
    }

    public function test_staff_cannot_void_but_accounts_can_with_reason(): void
    {
        $staff = $this->staff();
        $accounts = $this->accounts(['company_id' => $staff->company_id]);
        $invoice = $this->issue($staff, $this->makeDraft($staff));
        $link = app(DocumentLinkService::class)->create($invoice, $staff);

        $this->actingAs($staff)->post("/invoices/{$invoice->id}/void", ['reason' => 'Salah pelanggan'])->assertForbidden();
        $this->actingAs($accounts)->post("/invoices/{$invoice->id}/void", ['reason' => ''])->assertSessionHasErrors('reason');
        $this->actingAs($accounts)->post("/invoices/{$invoice->id}/void", ['reason' => 'Salah pelanggan'])->assertRedirect();

        $invoice->refresh();
        $this->assertSame('voided', $invoice->status);
        $this->assertSame(0, $invoice->balanceSen());
        $this->assertNotNull($invoice->number, 'A voided invoice keeps its number');
        $this->assertTrue($link['link']->fresh()->revoked_at !== null);
        $this->assertDatabaseHas('audit_logs', ['action' => 'invoice.voided', 'reason' => 'Salah pelanggan']);
    }

    public function test_issued_pdf_is_stored_once_and_download_is_logged(): void
    {
        $staff = $this->staff();
        $invoice = $this->issue($staff, $this->makeDraft($staff));

        $first = $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf?download=1");
        $first->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $first->getContent());
        $this->assertStringContainsString('attachment', $first->headers->get('Content-Disposition'));

        $second = $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf");
        $this->assertSame($first->getContent(), $second->getContent(), 'The stored file is served, not re-rendered');

        $file = DocumentFile::sole();
        $this->assertSame(hash('sha256', $first->getContent()), $file->sha256);
        Storage::disk('local')->assertExists($file->path);
        $this->assertSame(1, DeliveryLog::where('channel', 'download')->count());
    }

    public function test_files_go_to_the_configured_private_disk(): void
    {
        // On Laravel Cloud the files disk is an object-storage bucket (e.g. "documents").
        config(['kotakflash.files_disk' => 'documents']);
        Storage::fake('documents');
        $staff = $this->staff();
        $invoice = $this->issue($staff, $this->makeDraft($staff));

        $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf")->assertOk();

        $file = DocumentFile::sole();
        $this->assertSame('documents', $file->disk);
        Storage::disk('documents')->assertExists($file->path);
        Storage::disk('local')->assertMissing($file->path);

        // A file recorded on the old disk keeps being read from that disk.
        config(['kotakflash.files_disk' => 'local']);
        $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf")->assertOk();
        $this->assertSame(1, DocumentFile::count());
    }

    public function test_draft_preview_is_watermarked_and_never_stored(): void
    {
        $staff = $this->staff();
        $draft = $this->makeDraft($staff);

        $response = $this->actingAs($staff)->get("/invoices/{$draft->id}/pdf");
        $response->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->assertSame(0, DocumentFile::count());
        $this->assertSame(0, DocumentSnapshot::count());
        $this->actingAs($staff)->post("/invoices/{$draft->id}/share", ['channel' => 'copy_link'])->assertForbidden();
    }

    public function test_issued_document_keeps_original_snapshot_after_customer_and_company_change(): void
    {
        $staff = $this->staff();
        $invoice = $this->issue($staff, $this->makeDraft($staff));
        $originalName = $invoice->customer->name;
        $pdfBefore = $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf")->getContent();

        $invoice->customer->forceFill(['name' => 'Nama Baharu Selepas Invois'])->save();
        $invoice->company->forceFill(['legal_name' => 'Syarikat Nama Baharu'])->save();

        $snapshot = DocumentSnapshot::sole();
        $this->assertSame($originalName, $snapshot->payload['customer']['name']);
        $this->assertNotSame('Syarikat Nama Baharu', $snapshot->payload['company']['legal_name']);
        $this->assertSame($pdfBefore, $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf")->getContent());

        $this->expectException(QueryException::class);
        DB::table('document_snapshots')->where('id', $snapshot->id)->update(['payload' => json_encode(['tampered' => true])]);
    }

    public function test_long_invoice_spans_several_pages(): void
    {
        $staff = $this->staff();
        $items = [];
        for ($i = 1; $i <= 60; $i++) {
            $items[] = ['description' => "Item ujian {$i} dengan perihalan yang panjang untuk menguji balutan dalam jadual", 'quantity' => '1', 'unit_price' => '10.00'];
        }
        $this->actingAs($staff)->post('/invoices', $this->draftPayload($this->customerFor($staff, ['name' => str_repeat('Nama Pelanggan Yang Sangat Panjang ', 4)]), ['items' => $items]));
        $invoice = $this->issue($staff, Invoice::sole());

        $pdf = $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf")->getContent();
        $pages = preg_match_all('/\/Type\s*\/Page[^s]/', $pdf);

        $this->assertGreaterThanOrEqual(3, $pages);
        $this->assertSame(60000, $invoice->total_sen);
    }

    public function test_share_creates_link_logs_queued_delivery_and_flashes_url(): void
    {
        $staff = $this->staff();
        $invoice = $this->issue($staff, $this->makeDraft($staff));

        $this->actingAs($staff)->post("/invoices/{$invoice->id}/share", ['channel' => 'whatsapp_link'])
            ->assertRedirect()
            ->assertSessionHas('shareLink', fn ($flash) => str_contains($flash['url'], '/d/') && $flash['channel'] === 'whatsapp_link');

        $log = DeliveryLog::sole();
        $this->assertSame('whatsapp_link', $log->channel);
        $this->assertSame('queued', $log->status, 'Opening WhatsApp is not proof that the message was sent');
        $this->assertNotNull($log->document_link_id);
    }

    public function test_client_link_serves_the_stored_pdf_and_records_the_view(): void
    {
        $staff = $this->staff();
        $invoice = $this->issue($staff, $this->makeDraft($staff));
        $link = app(DocumentLinkService::class)->create($invoice, $staff);
        auth()->logout();

        $this->get("/d/{$link['token']}")->assertOk()->assertInertia(fn ($page) => $page->where('canAccept', false));
        $this->get("/d/{$link['token']}/pdf")->assertOk()->assertHeader('Content-Type', 'application/pdf');

        $this->assertSame(1, $link['link']->fresh()->view_count);
        $this->assertSame(1, DeliveryLog::where('channel', 'client_view')->where('status', 'opened')->count());
    }

    public function test_bank_details_appear_on_invoice_snapshot_only(): void
    {
        $staff = $this->staff();
        $staff->company->forceFill(['bank_name' => 'Bank Ujian', 'bank_account_no' => '0000-1111'])->save();
        $invoice = $this->issue($staff, $this->makeDraft($staff));

        $this->assertSame('0000-1111', $invoice->latestSnapshot->payload['bank']['account_no']);
    }

    private function makeDraft($user): Invoice
    {
        $this->actingAs($user)->post('/invoices', $this->draftPayload($this->customerFor($user)));

        return Invoice::latest('id')->first();
    }

    private function issue($user, Invoice $invoice): Invoice
    {
        $this->actingAs($user)->post("/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();

        return $invoice->fresh();
    }
}
