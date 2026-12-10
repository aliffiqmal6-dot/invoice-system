<?php

namespace App\Http\Presenters;

use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\SalesDocument;
use App\Models\User;
use App\Support\Money;

/**
 * Turns quotations and invoices into the plain arrays the React screens use.
 */
final class SalesDocumentPresenter
{
    /**
     * @return array<string, mixed>
     */
    public static function row(SalesDocument $doc): array
    {
        return [
            'id' => $doc->id,
            'number' => $doc->number,
            'status' => $doc instanceof Quotation ? $doc->displayStatus() : $doc->status,
            'overdue' => $doc instanceof Invoice && $doc->isOverdue(),
            'customer' => $doc->customer?->name,
            'issueDate' => $doc->issue_date?->toDateString(),
            'eventDate' => $doc->event_date?->toDateString(),
            'total' => Money::format($doc->total_sen),
            'totalSen' => $doc->total_sen,
        ];
    }

    /**
     * Values for the draft editor. Amounts go back as exact text, never floats.
     *
     * @return array<string, mixed>
     */
    public static function form(SalesDocument $doc): array
    {
        $doc->loadMissing('items');
        $discount = match ($doc->discount_type) {
            'percent', 'amount' => Money::plain($doc->discount_value),
            default => '',
        };

        $data = [
            'customer_id' => $doc->customer_id,
            'issue_date' => $doc->issue_date?->toDateString() ?? '',
            'event_date' => $doc->event_date?->toDateString() ?? '',
            'event_time' => $doc->event_time ?? '',
            'venue' => $doc->venue ?? '',
            'duration' => $doc->duration ?? '',
            'booking_reference' => $doc->booking_reference ?? '',
            'notes' => $doc->notes ?? '',
            'terms' => $doc->terms ?? '',
            'discount_type' => $doc->discount_type,
            'discount_value' => str_replace(',', '', $discount),
            'items' => $doc->items->map(fn ($item) => [
                'product_id' => $item->product_id,
                'description' => $item->description,
                'details' => $item->details ?? '',
                'quantity' => rtrim(rtrim((string) $item->quantity, '0'), '.'),
                'unit' => $item->unit ?? '',
                'unit_price' => str_replace(',', '', Money::plain($item->unit_price_sen)),
            ])->values()->all(),
        ];

        if ($doc instanceof Invoice) {
            $doc->loadMissing('installments');
            $data['due_date'] = $doc->due_date?->toDateString() ?? '';
            $data['installments'] = $doc->installments->map(fn ($i) => [
                'label' => $i->label,
                'due_date' => $i->due_date?->toDateString() ?? '',
                'amount' => str_replace(',', '', Money::plain($i->amount_sen)),
            ])->values()->all();
        } else {
            $data['valid_until'] = $doc->valid_until?->toDateString() ?? '';
        }

        return $data;
    }

    /**
     * Everything the detail screen shows, plus what this user may do.
     *
     * @return array<string, mixed>
     */
    public static function detail(SalesDocument $doc, User $user): array
    {
        $doc->loadMissing(['customer', 'items', 'issuer', 'latestSnapshot', 'snapshots', 'links', 'deliveries.actor']);
        $snapshot = $doc->latestSnapshot;

        $detail = [
            ...self::row($doc),
            'type' => $doc->docType(),
            'rawStatus' => $doc->status,
            'customer' => [
                'id' => $doc->customer->id,
                'name' => $doc->customer->name,
                'email' => $doc->customer->email,
                'phone' => $doc->customer->phone,
            ],
            'event' => [
                'date' => $doc->event_date?->toDateString(),
                'time' => $doc->event_time,
                'venue' => $doc->venue,
                'duration' => $doc->duration,
                'bookingReference' => $doc->booking_reference,
            ],
            'items' => $doc->items->map(fn ($i) => [
                'description' => $i->description,
                'details' => $i->details,
                'quantity' => rtrim(rtrim((string) $i->quantity, '0'), '.'),
                'unit' => $i->unit,
                'unitPrice' => Money::plain($i->unit_price_sen),
                'amount' => Money::plain($i->amount_sen),
            ])->values()->all(),
            'totals' => [
                'subtotal' => Money::format($doc->subtotal_sen),
                'discount' => $doc->discount_sen > 0 ? Money::format($doc->discount_sen) : null,
                'discountLabel' => $doc->discount_type === 'percent' ? rtrim(rtrim(Money::plain($doc->discount_value), '0'), '.').'%' : null,
                'tax' => Money::format($doc->tax_sen),
                'total' => Money::format($doc->total_sen),
            ],
            'notes' => $doc->notes,
            'revision' => $doc->revision,
            'versions' => $doc->snapshots->map(fn ($s) => [
                'version' => $s->version,
                'createdAt' => $s->created_at->toIso8601String(),
                'reason' => $s->payload['revision_reason'] ?? null,
                'total' => Money::format($s->payload['totals']['total_sen']),
            ])->values()->all(),
            'issuedAt' => $doc->issued_at?->toIso8601String(),
            'issuedBy' => $doc->issuer?->name,
            'snapshot' => $snapshot ? [
                'version' => $snapshot->version,
                'template' => $snapshot->template_version,
                'sha256' => $snapshot->payload_sha256,
            ] : null,
            'links' => $doc->links->map(fn ($l) => [
                'id' => $l->id,
                'expiresAt' => $l->expires_at->toIso8601String(),
                'revoked' => $l->revoked_at !== null,
                'usable' => $l->isUsable(),
                'views' => $l->view_count,
                'lastViewedAt' => $l->last_viewed_at?->toIso8601String(),
            ])->values()->all(),
            'deliveries' => $doc->deliveries->take(20)->map(fn ($d) => [
                'channel' => $d->channel,
                'status' => $d->status,
                'at' => $d->created_at->toIso8601String(),
                'by' => $d->actor?->name,
            ])->values()->all(),
            'can' => [
                'update' => $user->can('update', $doc),
                'issue' => $user->can('issue', $doc),
                'send' => $user->can('send', $doc),
                'duplicate' => $user->can('duplicate', $doc),
                'revise' => $user->can('revise', $doc),
            ],
        ];

        if ($doc instanceof Quotation) {
            $doc->loadMissing('invoice');
            $detail['validUntil'] = $doc->valid_until?->toDateString();
            $detail['acceptance'] = $doc->accepted_at ? [
                'at' => $doc->accepted_at->toIso8601String(),
                'method' => $doc->acceptance_method,
                'name' => $doc->acceptance_evidence['name'] ?? null,
                'note' => $doc->acceptance_evidence['note'] ?? null,
            ] : null;
            $detail['rejection'] = $doc->rejected_at ? ['at' => $doc->rejected_at->toIso8601String(), 'reason' => $doc->rejection_reason] : null;
            $detail['invoice'] = $doc->invoice ? ['id' => $doc->invoice->id, 'number' => $doc->invoice->number] : null;
            $detail['can']['respond'] = $doc->status === 'issued' && ! $doc->isExpired() && $user->can('respond', $doc);
            $detail['can']['convert'] = in_array($doc->status, ['issued', 'accepted'], true) && $user->can('convert', $doc);
        }

        if ($doc instanceof Invoice) {
            $doc->loadMissing(['installments', 'quotation']);
            $detail['dueDate'] = $doc->due_date?->toDateString();
            $detail['balance'] = Money::format($doc->balanceSen());
            $detail['quotation'] = $doc->quotation ? ['id' => $doc->quotation->id, 'number' => $doc->quotation->number] : null;
            $detail['installments'] = $doc->installments->map(fn ($i) => [
                'label' => $i->label,
                'dueDate' => $i->due_date?->toDateString(),
                'amount' => Money::format($i->amount_sen),
            ])->values()->all();
            $detail['void'] = $doc->voided_at ? ['at' => $doc->voided_at->toIso8601String(), 'reason' => $doc->void_reason] : null;
            $detail['can']['void'] = $doc->status === 'issued' && $user->can('void', $doc);
        }

        return $detail;
    }
}
