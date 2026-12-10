<?php

namespace App\Domain\Documents;

use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\SalesDocument;

/**
 * Builds the frozen content of a document: everything the PDF prints, copied at issue time,
 * so later changes to the company, customer or products never alter an issued document.
 */
final class SnapshotBuilder
{
    public const TEMPLATE_VERSION = 'v2';

    /**
     * @return array<string, mixed>
     */
    public function build(SalesDocument $document): array
    {
        $document->loadMissing(['company', 'customer', 'items']);
        $company = $document->company;
        $customer = $document->customer;

        $payload = [
            'type' => $document->docType(),
            'locale' => $company->default_locale,
            'number' => $document->number,
            'revision' => $document->revision,
            'revision_reason' => $document->revision > 1 ? $document->revision_reason : null,
            'revised_at' => $document->revised_at?->toIso8601String(),
            'status' => $document->status,
            'currency' => $document->currency,
            'issue_date' => $document->issue_date?->toDateString(),
            'event' => [
                'date' => $document->event_date?->toDateString(),
                'time' => $document->event_time,
                'venue' => $document->venue,
                'duration' => $document->duration,
                'booking_reference' => $document->booking_reference,
            ],
            'company' => [
                'legal_name' => $company->legal_name,
                'trading_name' => $company->trading_name,
                'ssm_registration_no' => $company->ssm_registration_no,
                'tin' => $company->tin,
                'sst_registration_no' => $company->sst_registration_no,
                'address' => array_values(array_filter([
                    $company->address_line1,
                    $company->address_line2,
                    trim(($company->postcode ?? '').' '.($company->city ?? '')),
                    $company->state,
                ], fn ($line) => filled($line))),
                'phone' => $company->phone,
                'email' => $company->email,
                'website' => $company->website,
                'logo_path' => $company->logo_path,
            ],
            'customer' => [
                'type' => $customer->type,
                'name' => $customer->name,
                'contact_person' => $customer->contact_person,
                'registration_no' => $customer->registration_no,
                'tin' => $customer->tin,
                'sst_registration_no' => $customer->sst_registration_no,
                'email' => $customer->email,
                'phone' => $customer->phone,
                'address' => $customer->addressLines(),
            ],
            'items' => $document->items->map(fn ($item) => [
                'description' => $item->description,
                'details' => $item->details,
                'quantity' => (string) $item->quantity,
                'unit' => $item->unit,
                'unit_price_sen' => $item->unit_price_sen,
                'amount_sen' => $item->amount_sen,
            ])->values()->all(),
            'totals' => [
                'subtotal_sen' => $document->subtotal_sen,
                'discount_type' => $document->discount_type,
                'discount_value' => $document->discount_value,
                'discount_sen' => $document->discount_sen,
                'tax_sen' => $document->tax_sen,
                'tax_note' => 'Tax not applied: no verified tax rule is configured.',
                'total_sen' => $document->total_sen,
            ],
            'notes' => $document->notes,
            'terms' => $document->terms,
            'issued_by' => $document->issuer?->name,
            'issued_at' => $document->issued_at?->toIso8601String(),
        ];

        if ($document instanceof Quotation) {
            $payload['valid_until'] = $document->valid_until?->toDateString();
        }

        if ($document instanceof Invoice) {
            $document->loadMissing(['installments', 'quotation']);
            $payload['due_date'] = $document->due_date?->toDateString();
            $payload['quotation_number'] = $document->quotation?->number;
            $payload['installments'] = $document->installments->map(fn ($i) => [
                'label' => $i->label,
                'due_date' => $i->due_date?->toDateString(),
                'amount_sen' => $i->amount_sen,
            ])->values()->all();
            // Bank details are printed on invoices only, so the client knows where to pay.
            $payload['bank'] = [
                'name' => $company->bank_name,
                'account_name' => $company->bank_account_name,
                'account_no' => $company->bank_account_no,
            ];
        }

        return $payload;
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    public static function hash(array $payload): string
    {
        return hash('sha256', json_encode(self::canonical($payload), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }

    /**
     * Keys sorted at every level, so the hash can be re-checked from the stored jsonb
     * (PostgreSQL reorders object keys).
     */
    private static function canonical(mixed $value): mixed
    {
        if (! is_array($value)) {
            return $value;
        }
        if (! array_is_list($value)) {
            ksort($value, SORT_STRING);
        }

        return array_map(self::canonical(...), $value);
    }
}
