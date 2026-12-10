<?php

namespace App\Domain\Sales;

use App\Domain\Documents\DocumentLinkService;
use App\Domain\Documents\DocumentNumberer;
use App\Domain\Documents\SnapshotBuilder;
use App\Models\Customer;
use App\Models\DocumentSnapshot;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\SalesDocument;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Use cases for quotations and invoices. Every change runs in one database transaction,
 * with the document row locked, and is written to the audit log.
 *
 * Accounting note: none of these actions post to the ledger. Quotations never post; an invoice
 * issued before the service is a document only (posting matrix P0/P1). Posting arrives in Phase 3.
 */
final class SalesDocumentService
{
    public function __construct(
        private readonly DocumentCalculator $calculator,
        private readonly DocumentNumberer $numberer,
        private readonly SnapshotBuilder $snapshots,
        private readonly DocumentLinkService $links,
        private readonly AuditLogger $audit,
    ) {}

    /**
     * Create or update a draft from validated input. Line amounts and totals are always
     * recalculated here; amounts sent by the browser are ignored.
     *
     * @param  array<string, mixed>  $data
     */
    public function saveDraft(SalesDocument $document, array $data, User $actor): SalesDocument
    {
        return DB::transaction(function () use ($document, $data, $actor) {
            if ($document->exists) {
                $document = $document->newQuery()->lockForUpdate()->findOrFail($document->id);
                $this->ensureDraft($document);
            } else {
                $document->company_id = $actor->company_id;
                $document->created_by = $actor->id;
            }

            $before = $document->exists ? $document->only(['customer_id', 'total_sen']) : null;
            $this->applyContent($document, $data, $actor);

            $this->audit->record(
                $before === null ? "{$document->docType()}.draft_created" : "{$document->docType()}.draft_updated",
                $document,
                $before,
                $document->only(['customer_id', 'total_sen']),
            );

            return $document->refresh();
        });
    }

    /**
     * Issue: give the document its number, freeze its content in a snapshot, lock it for editing.
     */
    public function issue(SalesDocument $document, User $actor): SalesDocument
    {
        return DB::transaction(function () use ($document, $actor) {
            /** @var SalesDocument $document */
            $document = $document->newQuery()->lockForUpdate()->findOrFail($document->id);
            $this->ensureDraft($document);
            $document->load(['company', 'items', 'customer']);
            $company = $document->company;

            if ($document->items->isEmpty()) {
                throw ValidationException::withMessages(['items' => __('Add at least one item before issuing.')]);
            }
            if ($document->total_sen <= 0) {
                throw ValidationException::withMessages(['items' => __('The total must be more than zero before issuing.')]);
            }

            // Recalculate from the stored lines: the frozen amounts must match the calculator exactly.
            $totals = $this->calculator->calculate(
                $document->items->map(fn ($i) => ['quantity' => (string) $i->quantity, 'unit_price_sen' => $i->unit_price_sen])->all(),
                $document->discount_type,
                $document->discount_value,
            );
            if ($totals->total !== $document->total_sen || $totals->lineAmounts !== $document->items->pluck('amount_sen')->all()) {
                throw ValidationException::withMessages(['items' => __('Amounts are out of date. Save the draft again and retry.')]);
            }

            $today = CarbonImmutable::now($company->timezone)->startOfDay();
            $issueDate = $document->issue_date ? CarbonImmutable::parse($document->issue_date->toDateString()) : $today;

            if ($document instanceof Quotation) {
                $document->valid_until ??= $issueDate->addDays($company->quotation_valid_days);
            }

            if ($document instanceof Invoice) {
                $document->due_date ??= $issueDate->addDays($company->default_payment_terms_days);
                $installments = $document->installments()->sum('amount_sen');
                if ($installments > 0 && (int) $installments !== $document->total_sen) {
                    throw ValidationException::withMessages(['installments' => __('The deposit schedule must add up to the invoice total.')]);
                }
            }

            $document->terms ??= $document instanceof Invoice ? $company->invoice_terms : $company->quotation_terms;
            $document->issue_date = $issueDate;
            $document->number = $this->numberer->next($company, $document->docType(), $document->numberPrefix($company), $issueDate->year);
            $document->status = 'issued';
            $document->issued_at = now();
            $document->issued_by = $actor->id;
            $document->save();

            $payload = $this->snapshots->build($document->fresh(['company', 'customer', 'items', 'issuer']));
            DocumentSnapshot::create([
                'company_id' => $document->company_id,
                'documentable_type' => $document->docType(),
                'documentable_id' => $document->id,
                'version' => $document->revision,
                'template_version' => SnapshotBuilder::TEMPLATE_VERSION,
                'payload' => $payload,
                'payload_sha256' => SnapshotBuilder::hash($payload),
            ]);

            $this->audit->record("{$document->docType()}.issued", $document, ['status' => 'draft'], [
                'status' => 'issued', 'number' => $document->number, 'total_sen' => $document->total_sen,
            ]);

            return $document->refresh();
        });
    }

    /**
     * @param  array<string, mixed>  $evidence  who accepted, how, and from where
     */
    public function accept(Quotation $quotation, string $method, array $evidence, ?User $actor = null): Quotation
    {
        return DB::transaction(function () use ($quotation, $method, $evidence, $actor) {
            $quotation = Quotation::lockForUpdate()->with('company')->findOrFail($quotation->id);

            if ($quotation->status !== 'issued') {
                throw ValidationException::withMessages(['status' => __('Only an issued quotation can be accepted.')]);
            }
            if ($quotation->isExpired()) {
                throw ValidationException::withMessages(['status' => __('This quotation has expired.')]);
            }

            $quotation->forceFill([
                'status' => 'accepted',
                'accepted_at' => now(),
                'acceptance_method' => $method,
                'acceptance_evidence' => $evidence,
            ])->save();

            $this->audit->record('quotation.accepted', $quotation, ['status' => 'issued'], ['status' => 'accepted', 'method' => $method], actor: $actor, companyId: $quotation->company_id);

            return $quotation;
        });
    }

    public function reject(Quotation $quotation, string $reason, User $actor): Quotation
    {
        return DB::transaction(function () use ($quotation, $reason, $actor) {
            $quotation = Quotation::lockForUpdate()->findOrFail($quotation->id);

            if ($quotation->status !== 'issued') {
                throw ValidationException::withMessages(['status' => __('Only an issued quotation can be rejected.')]);
            }

            $quotation->forceFill(['status' => 'rejected', 'rejected_at' => now(), 'rejection_reason' => $reason])->save();
            $this->links->revokeAll($quotation, $actor, 'Quotation rejected');
            $this->audit->record('quotation.rejected', $quotation, ['status' => 'issued'], ['status' => 'rejected'], $reason);

            return $quotation;
        });
    }

    /**
     * Convert once. A second request returns the invoice already created, never a duplicate;
     * the unique key on invoices.quotation_id backs this up in the database.
     */
    public function convertToInvoice(Quotation $quotation, User $actor): Invoice
    {
        return DB::transaction(function () use ($quotation, $actor) {
            $quotation = Quotation::lockForUpdate()->with(['items', 'company'])->findOrFail($quotation->id);

            if ($existing = Invoice::where('quotation_id', $quotation->id)->first()) {
                return $existing;
            }

            if (! in_array($quotation->status, ['issued', 'accepted'], true)) {
                throw ValidationException::withMessages(['status' => __('Only an issued or accepted quotation can be converted.')]);
            }

            $invoice = new Invoice;
            $invoice->fill($quotation->only(['customer_id', 'event_date', 'event_time', 'venue', 'duration', 'booking_reference', 'notes']));
            $invoice->forceFill([
                'company_id' => $quotation->company_id,
                'quotation_id' => $quotation->id,
                'terms' => $quotation->company->invoice_terms,
                'discount_type' => $quotation->discount_type,
                'discount_value' => $quotation->discount_value,
                'subtotal_sen' => $quotation->subtotal_sen,
                'discount_sen' => $quotation->discount_sen,
                'tax_sen' => $quotation->tax_sen,
                'total_sen' => $quotation->total_sen,
                'created_by' => $actor->id,
            ])->save();

            foreach ($quotation->items as $item) {
                $invoice->items()->create($item->only(['position', 'product_id', 'description', 'details', 'quantity', 'unit', 'unit_price_sen', 'amount_sen']));
            }

            $this->audit->record('quotation.converted', $quotation, null, ['invoice_id' => $invoice->id]);
            $this->audit->record('invoice.draft_created', $invoice, null, ['from_quotation' => $quotation->number, 'total_sen' => $invoice->total_sen]);

            return $invoice;
        });
    }

    public function duplicate(SalesDocument $document, User $actor): SalesDocument
    {
        return DB::transaction(function () use ($document, $actor) {
            $document->load('items');
            $copy = $document->newInstance();
            $copy->fill($document->only(['customer_id', 'event_date', 'event_time', 'venue', 'duration', 'booking_reference', 'notes']));
            $copy->forceFill([
                'company_id' => $document->company_id,
                'discount_type' => $document->discount_type,
                'discount_value' => $document->discount_value,
                'subtotal_sen' => $document->subtotal_sen,
                'discount_sen' => $document->discount_sen,
                'tax_sen' => $document->tax_sen,
                'total_sen' => $document->total_sen,
                'created_by' => $actor->id,
            ])->save();

            foreach ($document->items as $item) {
                $copy->items()->create($item->only(['position', 'product_id', 'description', 'details', 'quantity', 'unit', 'unit_price_sen', 'amount_sen']));
            }

            $this->audit->record("{$document->docType()}.duplicated", $copy, null, ['source_id' => $document->id, 'source_number' => $document->number]);

            return $copy;
        });
    }

    /**
     * Void an issued invoice. The number stays used, the snapshot stays, client links are revoked.
     * (From Phase 3 a void also reverses any journals; invoices with payments cannot be voided.)
     */
    public function void(Invoice $invoice, string $reason, User $actor): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason, $actor) {
            $invoice = Invoice::lockForUpdate()->findOrFail($invoice->id);

            if ($invoice->status !== 'issued') {
                throw ValidationException::withMessages(['status' => __('Only an issued invoice can be voided.')]);
            }

            $invoice->forceFill(['status' => 'voided', 'voided_at' => now(), 'voided_by' => $actor->id, 'void_reason' => $reason])->save();
            $this->links->revokeAll($invoice, $actor, 'Invoice voided');
            $this->audit->record('invoice.voided', $invoice, ['status' => 'issued'], ['status' => 'voided'], $reason);

            return $invoice;
        });
    }

    public function deleteDraft(SalesDocument $document): void
    {
        DB::transaction(function () use ($document) {
            $document = $document->newQuery()->lockForUpdate()->findOrFail($document->id);
            $this->ensureDraft($document);
            $this->audit->record("{$document->docType()}.draft_deleted", $document, ['total_sen' => $document->total_sen], null);
            $document->delete();
        });
    }

    /**
     * Customer, fields, line items, totals and deposit schedule from validated input.
     * Shared by drafts and revisions. Amounts are always recalculated here.
     *
     * @param  array<string, mixed>  $data
     */
    private function applyContent(SalesDocument $document, array $data, User $actor): void
    {
        if (blank($data['customer_id'] ?? null) && filled($data['new_customer']['name'] ?? null)) {
            $nc = $data['new_customer'];
            $value = fn (string $key) => filled($nc[$key] ?? null) ? trim((string) $nc[$key]) : null;
            $customer = new Customer([
                'type' => in_array($nc['type'] ?? null, ['company', 'person'], true) ? $nc['type'] : 'person',
                'name' => trim($nc['name']),
                'contact_person' => $value('contact_person'),
                'phone' => $value('phone'),
                'email' => $value('email'),
                'address_line1' => $value('address_line1'),
                'address_line2' => $value('address_line2'),
                'postcode' => $value('postcode'),
                'city' => $value('city'),
                'state' => $value('state'),
            ]);
            $customer->company_id = $actor->company_id;
            $customer->created_by = $actor->id;
            $customer->save();
            $this->audit->record('customer.created', $customer, null, ['name' => $customer->name, 'via' => 'document_draft']);
            $data['customer_id'] = $customer->id;
        }

        [$discountType, $discountValue] = $this->discountFromInput($data['discount_type'] ?? 'none', $data['discount_value'] ?? null);

        $lines = array_values(array_map(fn (array $line) => [
            'product_id' => $line['product_id'] ?? null,
            'description' => trim($line['description']),
            'details' => filled($line['details'] ?? null) ? trim($line['details']) : null,
            'quantity' => (string) $line['quantity'],
            'unit' => filled($line['unit'] ?? null) ? trim($line['unit']) : null,
            'unit_price_sen' => Money::parse((string) $line['unit_price']),
        ], $data['items']));

        try {
            $totals = $this->calculator->calculate($lines, $discountType, $discountValue);
        } catch (\InvalidArgumentException $e) {
            throw ValidationException::withMessages(['discount_value' => __('The discount cannot be more than the subtotal.')]);
        }

        $document->fill(collect($data)->only($document->getFillable())->all());
        $document->discount_type = $discountType;
        $document->discount_value = $discountValue;
        $document->subtotal_sen = $totals->subtotal;
        $document->discount_sen = $totals->discount;
        $document->tax_sen = $totals->tax;
        $document->total_sen = $totals->total;
        $document->save();

        $document->items()->delete();
        foreach ($lines as $i => $line) {
            $document->items()->create([...$line, 'position' => $i + 1, 'amount_sen' => $totals->lineAmounts[$i]]);
        }

        if ($document instanceof Invoice) {
            $document->installments()->delete();
            foreach (array_values($data['installments'] ?? []) as $i => $row) {
                $document->installments()->create([
                    'position' => $i + 1,
                    'label' => trim($row['label']),
                    'due_date' => $row['due_date'] ?? null,
                    'amount_sen' => Money::parse((string) $row['amount']),
                ]);
            }
        }
    }

    /**
     * Revise an issued document (e.g. the client changes package): same number, next revision,
     * reason required, new snapshot; earlier snapshots and their PDFs stay on record.
     * An accepted quotation goes back to "issued" because the client has not accepted this version.
     * A quotation already converted to an invoice cannot be revised; revise the invoice instead.
     *
     * Phase 3 note: once payments exist, the new total may not drop below the amount already paid.
     *
     * @param  array<string, mixed>  $data
     */
    public function revise(SalesDocument $document, array $data, ?string $reason, User $actor): SalesDocument
    {
        return DB::transaction(function () use ($document, $data, $reason, $actor) {
            /** @var SalesDocument $document */
            $document = $document->newQuery()->lockForUpdate()->findOrFail($document->id);

            $allowed = $document instanceof Quotation ? ['issued', 'accepted'] : ['issued'];
            if (! in_array($document->status, $allowed, true)) {
                throw ValidationException::withMessages(['status' => __('This document cannot be revised.')]);
            }
            if ($document instanceof Quotation && Invoice::where('quotation_id', $document->id)->exists()) {
                throw ValidationException::withMessages(['status' => __('This quotation is already an invoice. Revise the invoice instead.')]);
            }

            $before = ['revision' => $document->revision, 'total_sen' => $document->total_sen, 'status' => $document->status];

            // Step 1 of the revision protocol enforced by the database.
            $document->forceFill(['revising' => true, 'revision' => $document->revision + 1])->save();

            unset($data['issue_date']); // the original issue date stays
            $this->applyContent($document, $data, $actor);

            if ($document instanceof Invoice) {
                $installments = (int) $document->installments()->sum('amount_sen');
                if ($installments > 0 && $installments !== $document->total_sen) {
                    throw ValidationException::withMessages(['installments' => __('The deposit schedule must add up to the invoice total.')]);
                }
            }

            $close = ['revising' => false, 'revised_at' => now(), 'revision_reason' => $reason];
            if ($document instanceof Quotation && $document->status === 'accepted') {
                $close += ['status' => 'issued', 'accepted_at' => null, 'acceptance_method' => null, 'acceptance_evidence' => null];
            }
            $document->forceFill($close)->save();

            $payload = $this->snapshots->build($document->fresh(['company', 'customer', 'items', 'issuer']));
            DocumentSnapshot::create([
                'company_id' => $document->company_id,
                'documentable_type' => $document->docType(),
                'documentable_id' => $document->id,
                'version' => $document->revision,
                'template_version' => SnapshotBuilder::TEMPLATE_VERSION,
                'payload' => $payload,
                'payload_sha256' => SnapshotBuilder::hash($payload),
            ]);

            $this->audit->record("{$document->docType()}.revised", $document, $before, [
                'revision' => $document->revision, 'total_sen' => $document->total_sen, 'status' => $document->status,
            ], $reason);

            return $document->refresh();
        });
    }

    private function ensureDraft(SalesDocument $document): void
    {
        if (! $document->isDraft()) {
            throw ValidationException::withMessages(['status' => __('Issued documents cannot be edited.')]);
        }
    }

    /**
     * @return array{0: 'none'|'percent'|'amount', 1: int}
     */
    private function discountFromInput(string $type, mixed $value): array
    {
        if ($type === 'none' || blank($value)) {
            return ['none', 0];
        }

        // "10.5" % → 1050 basis points; "100.00" RM → 10000 sen. Same exact parser, no floats.
        return [$type === 'percent' ? 'percent' : 'amount', Money::parse((string) $value)];
    }
}
