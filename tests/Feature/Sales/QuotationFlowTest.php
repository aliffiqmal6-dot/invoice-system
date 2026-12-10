<?php

namespace Tests\Feature\Sales;

use App\Domain\Documents\DocumentLinkService;
use App\Domain\Documents\SnapshotBuilder;
use App\Domain\Sales\SalesDocumentService;
use App\Models\AuditLog;
use App\Models\DocumentSnapshot;
use App\Models\Invoice;
use App\Models\Quotation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class QuotationFlowTest extends SalesTestCase
{
    public function test_staff_creates_draft_and_server_calculates_totals(): void
    {
        $staff = $this->staff();
        $customer = $this->customerFor($staff);

        $this->actingAs($staff)->post('/quotations', $this->draftPayload($customer, [
            'total_sen' => 1, 'subtotal_sen' => 1, // tampered values must be ignored
            'discount_type' => 'percent', 'discount_value' => '10',
        ]))->assertRedirect();

        $q = Quotation::sole();
        $this->assertSame('draft', $q->status);
        $this->assertNull($q->number);
        $this->assertSame(250000, $q->subtotal_sen);
        $this->assertSame(25000, $q->discount_sen);
        $this->assertSame(225000, $q->total_sen);
        $this->assertSame([220000, 30000], $q->items->pluck('amount_sen')->all());
        $this->assertTrue(AuditLog::where('action', 'quotation.draft_created')->exists());
    }

    public function test_issue_assigns_number_snapshot_and_default_validity(): void
    {
        $staff = $this->staff();
        $q = $this->makeDraft($staff);

        $this->actingAs($staff)->post("/quotations/{$q->id}/issue")->assertRedirect();

        $q->refresh();
        $year = now('Asia/Kuala_Lumpur')->year;
        $this->assertSame("QUO-{$year}-0001", $q->number);
        $this->assertSame('issued', $q->status);
        $this->assertSame($q->issue_date->addDays(14)->toDateString(), $q->valid_until->toDateString());

        $snapshot = DocumentSnapshot::sole();
        $this->assertSame($q->number, $snapshot->payload['number']);
        $this->assertSame(250000, $snapshot->payload['totals']['total_sen']);
        $this->assertSame(SnapshotBuilder::hash($snapshot->payload), $snapshot->payload_sha256, 'Hash re-checks from the stored payload');
    }

    public function test_issued_quotation_cannot_be_edited_by_app_or_database(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));
        $customer = $q->customer;

        $this->actingAs($staff)->put("/quotations/{$q->id}", $this->draftPayload($customer))->assertForbidden();
        $this->actingAs($staff)->post("/quotations/{$q->id}/issue")->assertForbidden();

        $this->expectException(QueryException::class);
        DB::table('quotation_items')->where('quotation_id', $q->id)->update(['unit_price_sen' => 1]);
    }

    public function test_database_refuses_to_change_total_of_issued_document(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));

        $this->expectException(QueryException::class);
        DB::table('quotations')->where('id', $q->id)->update(['total_sen' => 1, 'subtotal_sen' => 1]);
    }

    public function test_convert_once_returns_the_same_invoice(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));

        $this->actingAs($staff)->post("/quotations/{$q->id}/convert")->assertRedirect();
        $this->actingAs($staff)->post("/quotations/{$q->id}/convert")->assertRedirect();

        $this->assertSame(1, Invoice::count());
        $invoice = Invoice::sole();
        $this->assertSame($q->id, $invoice->quotation_id);
        $this->assertSame(250000, $invoice->total_sen);
        $this->assertSame(2, $invoice->items()->count());
        $this->assertSame('draft', $invoice->status);
    }

    public function test_database_unique_key_blocks_a_second_invoice_for_the_same_quotation(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));
        app(SalesDocumentService::class)->convertToInvoice($q, $staff);

        $this->expectException(QueryException::class);
        DB::table('invoices')->insert([
            'company_id' => $q->company_id, 'customer_id' => $q->customer_id, 'quotation_id' => $q->id,
            'status' => 'draft', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_draft_cannot_be_converted(): void
    {
        $staff = $this->staff();
        $q = $this->makeDraft($staff);

        $this->actingAs($staff)->post("/quotations/{$q->id}/convert")->assertSessionHasErrors('status');
        $this->assertSame(0, Invoice::count());
    }

    public function test_manual_acceptance_and_rejection(): void
    {
        $staff = $this->staff();
        $q1 = $this->issue($staff, $this->makeDraft($staff));
        $q2 = $this->issue($staff, $this->makeDraft($staff));

        $this->actingAs($staff)->post("/quotations/{$q1->id}/accept", ['note' => 'Disahkan melalui WhatsApp'])->assertRedirect();
        $this->actingAs($staff)->post("/quotations/{$q2->id}/reject", ['reason' => 'Tarikh tidak sesuai'])->assertRedirect();

        $this->assertSame('accepted', $q1->fresh()->status);
        $this->assertSame('manual', $q1->fresh()->acceptance_method);
        $this->assertSame('Disahkan melalui WhatsApp', $q1->fresh()->acceptance_evidence['note']);
        $this->assertSame('rejected', $q2->fresh()->status);

        // An accepted quotation cannot be rejected afterwards.
        $this->actingAs($staff)->post("/quotations/{$q1->id}/reject", ['reason' => 'x'])->assertSessionHasErrors('status');
        $this->assertSame('accepted', $q1->fresh()->status);
    }

    public function test_client_accepts_through_link_with_evidence(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));
        $link = app(DocumentLinkService::class)->create($q, $staff);

        $this->get("/d/{$link['token']}")->assertOk()->assertInertia(fn ($page) => $page
            ->component('public/document')
            ->where('document.number', $q->number)
            ->where('canAccept', true));

        $this->withHeader('User-Agent', 'TestBrowser/1.0')
            ->post("/d/{$link['token']}/accept", ['name' => 'Faiz Ujian', 'agree' => '1'])
            ->assertRedirect();

        $q->refresh();
        $this->assertSame('accepted', $q->status);
        $this->assertSame('client_link', $q->acceptance_method);
        $this->assertSame('Faiz Ujian', $q->acceptance_evidence['name']);
        $this->assertSame('TestBrowser/1.0', $q->acceptance_evidence['user_agent']);
        $this->assertSame($q->latestSnapshot->payload_sha256, $q->acceptance_evidence['snapshot_sha256']);

        // Accepting twice is refused.
        $this->post("/d/{$link['token']}/accept", ['name' => 'Orang Lain', 'agree' => '1'])->assertSessionHasErrors('status');
        $this->assertSame('Faiz Ujian', $q->fresh()->acceptance_evidence['name']);
    }

    public function test_acceptance_requires_name_and_agreement(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));
        $link = app(DocumentLinkService::class)->create($q, $staff);

        $this->post("/d/{$link['token']}/accept", ['name' => '', 'agree' => '0'])->assertSessionHasErrors(['name', 'agree']);
        $this->assertSame('issued', $q->fresh()->status);
    }

    public function test_expired_revoked_and_unknown_links_are_refused(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));
        $links = app(DocumentLinkService::class);

        $expired = $links->create($q, $staff);
        $expired['link']->forceFill(['expires_at' => now()->subMinute()])->save();
        $this->get("/d/{$expired['token']}")->assertStatus(410);
        $this->get("/d/{$expired['token']}/pdf")->assertStatus(410);

        $revoked = $links->create($q, $staff);
        $this->actingAs($staff)->delete("/quotations/{$q->id}/links/{$revoked['link']->id}")->assertRedirect();
        auth()->logout();
        $this->get("/d/{$revoked['token']}")->assertStatus(410);

        $this->get('/d/'.str_repeat('a', 48))->assertStatus(410);
        $this->get('/d/short')->assertStatus(410);
    }

    public function test_only_the_token_hash_is_stored(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));
        $link = app(DocumentLinkService::class)->create($q, $staff);

        $this->assertDatabaseMissing('document_links', ['token_hash' => $link['token']]);
        $this->assertDatabaseHas('document_links', ['token_hash' => hash('sha256', $link['token'])]);
    }

    public function test_rejecting_revokes_client_links(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));
        $link = app(DocumentLinkService::class)->create($q, $staff);

        $this->actingAs($staff)->post("/quotations/{$q->id}/reject", ['reason' => 'Batal'])->assertRedirect();
        auth()->logout();

        $this->get("/d/{$link['token']}")->assertStatus(410);
    }

    public function test_draft_can_be_deleted_but_issued_cannot(): void
    {
        $staff = $this->staff();
        $draft = $this->makeDraft($staff);
        $issued = $this->issue($staff, $this->makeDraft($staff));

        $this->actingAs($staff)->delete("/quotations/{$draft->id}")->assertRedirect('/quotations');
        $this->actingAs($staff)->delete("/quotations/{$issued->id}")->assertForbidden();

        $this->assertNull(Quotation::find($draft->id));
        $this->assertNotNull(Quotation::find($issued->id));
    }

    public function test_duplicate_creates_a_new_unnumbered_draft(): void
    {
        $staff = $this->staff();
        $q = $this->issue($staff, $this->makeDraft($staff));

        $this->actingAs($staff)->post("/quotations/{$q->id}/duplicate")->assertRedirect();

        $copy = Quotation::where('id', '!=', $q->id)->sole();
        $this->assertSame('draft', $copy->status);
        $this->assertNull($copy->number);
        $this->assertSame($q->total_sen, $copy->total_sen);
    }

    public function test_validation_rejects_bad_lines(): void
    {
        $staff = $this->staff();
        $customer = $this->customerFor($staff);

        $this->actingAs($staff)->post('/quotations', $this->draftPayload($customer, [
            'items' => [['description' => '', 'quantity' => '0', 'unit_price' => '12.345']],
            'discount_type' => 'percent',
            'discount_value' => '150',
        ]))->assertSessionHasErrors(['items.0.description', 'items.0.quantity', 'items.0.unit_price', 'discount_value']);

        $this->actingAs($staff)->post('/quotations', $this->draftPayload($customer, ['items' => []]))
            ->assertSessionHasErrors(['items' => 'Tambah sekurang-kurangnya satu item.']);

        $this->assertSame(0, Quotation::count());
    }

    private function makeDraft($user): Quotation
    {
        $this->actingAs($user)->post('/quotations', $this->draftPayload($this->customerFor($user)));

        return Quotation::latest('id')->first();
    }

    private function issue($user, Quotation $q): Quotation
    {
        $this->actingAs($user)->post("/quotations/{$q->id}/issue");

        return $q->fresh();
    }
}
