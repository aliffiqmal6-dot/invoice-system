<?php

namespace Tests\Feature\Sales;

use App\Domain\Documents\DocumentLinkService;
use App\Models\Customer;
use App\Models\DocumentSnapshot;
use App\Models\Invoice;
use App\Models\Quotation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class RevisionTest extends SalesTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    private function issuedInvoice($user): Invoice
    {
        $this->actingAs($user)->post('/invoices', $this->draftPayload($this->customerFor($user)));
        $invoice = Invoice::latest('id')->first();
        $this->actingAs($user)->post("/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();

        return $invoice->fresh();
    }

    private function packageChange(Customer $customer, array $extra = []): array
    {
        return $this->draftPayload($customer, [
            'items' => [
                ['description' => 'AI Booth 3 hours', 'quantity' => '1', 'unit' => 'package', 'unit_price' => '1,800.00'],
                ['description' => 'Transport', 'quantity' => '1', 'unit_price' => '200'],
            ],
            'revision_reason' => 'Client changed from 360 Booth to AI Booth',
            ...$extra,
        ]);
    }

    public function test_staff_revises_issued_invoice_keeping_the_number(): void
    {
        $staff = $this->staff();
        $invoice = $this->issuedInvoice($staff);
        $number = $invoice->number;
        $pdfV1 = $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf")->getContent();

        $this->actingAs($staff)->put("/invoices/{$invoice->id}/revise", $this->packageChange($invoice->customer))
            ->assertRedirect()->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertSame($number, $invoice->number);
        $this->assertSame('issued', $invoice->status);
        $this->assertSame(2, $invoice->revision);
        $this->assertFalse($invoice->revising);
        $this->assertSame(200000, $invoice->total_sen);
        $this->assertSame(['AI Booth 3 hours', 'Transport'], $invoice->items->pluck('description')->all());
        $this->assertSame(1, Invoice::count(), 'No new invoice is created');

        // Both versions are kept; the first PDF is unchanged and still downloadable.
        $this->assertSame([1, 2], DocumentSnapshot::orderBy('version')->pluck('version')->all());
        $this->assertSame(250000, DocumentSnapshot::where('version', 1)->sole()->payload['totals']['total_sen']);
        $this->assertSame($pdfV1, $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf?version=1")->getContent());
        $this->assertNotSame($pdfV1, $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf")->getContent());

        $this->assertDatabaseHas('audit_logs', ['action' => 'invoice.revised', 'reason' => 'Client changed from 360 Booth to AI Booth']);
    }

    public function test_edit_works_without_a_reason_and_keeps_the_venue(): void
    {
        $staff = $this->staff();
        $invoice = $this->issuedInvoice($staff);

        $this->actingAs($staff)->put("/invoices/{$invoice->id}/revise", $this->packageChange($invoice->customer, [
            'revision_reason' => null,
            'venue' => 'Dewan Contoh, Kuantan',
        ]))->assertSessionHasNoErrors();

        $invoice->refresh();
        $this->assertSame(2, $invoice->revision);
        $this->assertNull($invoice->revision_reason);
        $this->assertSame('Dewan Contoh, Kuantan', DocumentSnapshot::where('version', 2)->sole()->payload['event']['venue']);
    }

    public function test_client_link_shows_the_latest_revision(): void
    {
        $staff = $this->staff();
        $invoice = $this->issuedInvoice($staff);
        $link = app(DocumentLinkService::class)->create($invoice, $staff);

        $this->actingAs($staff)->put("/invoices/{$invoice->id}/revise", $this->packageChange($invoice->customer));
        auth()->logout();

        $this->get("/d/{$link['token']}")->assertOk()->assertInertia(fn ($p) => $p->where('document.total', 'RM 2,000.00'));
    }

    public function test_revised_deposit_schedule_must_match_new_total(): void
    {
        $staff = $this->staff();
        $invoice = $this->issuedInvoice($staff);

        $this->actingAs($staff)->put("/invoices/{$invoice->id}/revise", $this->packageChange($invoice->customer, [
            'installments' => [['label' => 'Deposit 50%', 'due_date' => '', 'amount' => '1250']],
        ]))->assertSessionHasErrors('installments');

        // The failed revision rolled back completely.
        $invoice->refresh();
        $this->assertSame(1, $invoice->revision);
        $this->assertFalse($invoice->revising);
        $this->assertSame(250000, $invoice->total_sen);
    }

    public function test_accepted_quotation_goes_back_to_issued_after_revision(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff)->post('/quotations', $this->draftPayload($this->customerFor($staff)));
        $q = Quotation::sole();
        $this->actingAs($staff)->post("/quotations/{$q->id}/issue");
        $this->actingAs($staff)->post("/quotations/{$q->id}/accept", ['note' => 'OK via WhatsApp']);

        $this->actingAs($staff)->put("/quotations/{$q->id}/revise", $this->packageChange($q->customer))->assertSessionHasNoErrors();

        $q->refresh();
        $this->assertSame('issued', $q->status, 'The client must accept the new version');
        $this->assertNull($q->accepted_at);
        $this->assertSame(2, $q->revision);
    }

    public function test_converted_quotation_and_voided_invoice_cannot_be_revised(): void
    {
        $staff = $this->staff();
        $accounts = $this->accounts(['company_id' => $staff->company_id]);
        $this->actingAs($staff)->post('/quotations', $this->draftPayload($this->customerFor($staff)));
        $q = Quotation::sole();
        $this->actingAs($staff)->post("/quotations/{$q->id}/issue");
        $this->actingAs($staff)->post("/quotations/{$q->id}/convert");

        $this->actingAs($staff)->get("/quotations/{$q->id}/revise")->assertForbidden();

        $invoice = $this->issuedInvoice($staff);
        $this->actingAs($accounts)->post("/invoices/{$invoice->id}/void", ['reason' => 'Wrong customer']);
        $this->actingAs($staff)->put("/invoices/{$invoice->id}/revise", $this->packageChange($invoice->customer))->assertForbidden();
    }

    public function test_drafts_use_edit_not_revise_and_outsiders_get_404(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff)->post('/invoices', $this->draftPayload($this->customerFor($staff)));
        $draft = Invoice::sole();

        $this->actingAs($staff)->get("/invoices/{$draft->id}/revise")->assertForbidden();
        $this->actingAs($this->admin())->get("/invoices/{$draft->id}/revise")->assertNotFound();
    }

    public function test_database_only_allows_changes_through_the_revision_protocol(): void
    {
        $staff = $this->staff();
        $invoice = $this->issuedInvoice($staff);

        // Opening a revision while also changing content in the same statement is refused.
        try {
            DB::transaction(fn () => DB::table('invoices')->where('id', $invoice->id)->update(['revising' => true, 'revision' => 2, 'total_sen' => 1, 'subtotal_sen' => 1]));
            $this->fail('Expected the trigger to refuse');
        } catch (QueryException) {
            // expected
        }

        // Skipping a revision number is refused.
        try {
            DB::transaction(fn () => DB::table('invoices')->where('id', $invoice->id)->update(['revising' => true, 'revision' => 5]));
            $this->fail('Expected the trigger to refuse');
        } catch (QueryException) {
            // expected
        }

        // The number can never change, even during a revision.
        DB::table('invoices')->where('id', $invoice->id)->update(['revising' => true, 'revision' => 2]);
        $this->expectException(QueryException::class);
        DB::table('invoices')->where('id', $invoice->id)->update(['number' => 'INV-HACK-0001']);
    }

    public function test_new_customer_with_optional_address_is_printed(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->post('/invoices', $this->draftPayload($this->customerFor($staff), [
            'customer_id' => null,
            'new_customer' => [
                'type' => 'company', 'name' => 'Jabatan Contoh Negeri', 'contact_person' => 'Encik Rekaan', 'phone' => '03-0000 1111', 'email' => '',
                'address_line1' => 'Aras 3, Wisma Contoh', 'address_line2' => '', 'postcode' => '25000', 'city' => 'Kuantan', 'state' => 'Pahang',
            ],
        ]))->assertSessionHasNoErrors();

        $invoice = Invoice::sole();
        $customer = $invoice->customer;
        $this->assertSame('company', $customer->type);
        $this->assertSame('Encik Rekaan', $customer->contact_person);
        $this->actingAs($staff)->post("/invoices/{$invoice->id}/issue");

        $snapshot = DocumentSnapshot::sole()->payload['customer'];
        $this->assertSame(['Aras 3, Wisma Contoh', '25000 Kuantan', 'Pahang'], $snapshot['address']);
    }

    public function test_document_without_any_address_can_still_be_issued(): void
    {
        $staff = $this->staff();
        $customer = $this->customerFor($staff, ['email' => null, 'phone' => null]);

        $this->actingAs($staff)->post('/invoices', $this->draftPayload($customer));
        $invoice = Invoice::sole();
        $this->actingAs($staff)->post("/invoices/{$invoice->id}/issue")->assertSessionHasNoErrors();

        $this->assertSame([], DocumentSnapshot::sole()->payload['customer']['address']);
        $this->actingAs($staff)->get("/invoices/{$invoice->id}/pdf")->assertOk();
    }
}
