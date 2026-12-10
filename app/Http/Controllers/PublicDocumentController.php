<?php

namespace App\Http\Controllers;

use App\Domain\Documents\DocumentLinkService;
use App\Domain\Documents\PdfRenderer;
use App\Domain\Sales\SalesDocumentService;
use App\Models\Quotation;
use App\Models\SalesDocument;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * What a client sees when they open a shared link. No sign-in; access is the unguessable,
 * expiring, revocable token. Only the issued snapshot is shown, never live data.
 */
class PublicDocumentController extends Controller
{
    public function __construct(
        private readonly DocumentLinkService $links,
        private readonly PdfRenderer $pdf,
    ) {}

    public function show(Request $request, string $token): Response|HttpResponse
    {
        $link = $this->links->resolve($token);
        if (! $link) {
            return $this->unavailable();
        }

        /** @var SalesDocument $doc */
        $doc = $link->documentable()->with(['company', 'latestSnapshot'])->firstOrFail();
        $this->links->recordView($link);
        $snapshot = $doc->latestSnapshot->payload;
        app()->setLocale($snapshot['locale'] ?? 'en');

        return Inertia::render('public/document', [
            'token' => $token,
            'document' => [
                'type' => $snapshot['type'],
                'number' => $snapshot['number'],
                'company' => $snapshot['company']['trading_name'] ?: $snapshot['company']['legal_name'],
                'customer' => $snapshot['customer']['name'],
                'issueDate' => $snapshot['issue_date'],
                'validUntil' => $snapshot['valid_until'] ?? null,
                'dueDate' => $snapshot['due_date'] ?? null,
                'eventDate' => $snapshot['event']['date'],
                'venue' => $snapshot['event']['venue'],
                'total' => Money::format($snapshot['totals']['total_sen']),
                'status' => $doc instanceof Quotation ? $doc->displayStatus() : $doc->status,
                'acceptedName' => $doc instanceof Quotation ? ($doc->acceptance_evidence['name'] ?? null) : null,
            ],
            'canAccept' => $doc instanceof Quotation && $doc->status === 'issued' && ! $doc->isExpired(),
            'linkExpiresAt' => $link->expires_at->toIso8601String(),
        ]);
    }

    public function pdf(Request $request, string $token): HttpResponse
    {
        $link = $this->links->resolve($token);
        if (! $link) {
            return $this->unavailable();
        }

        $doc = $link->documentable()->with('latestSnapshot')->firstOrFail();
        $file = $this->pdf->fileFor($doc->latestSnapshot);

        return response($this->pdf->contents($file), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.$doc->number.'.pdf"',
            'Cache-Control' => 'no-store, private',
            'X-Robots-Tag' => 'noindex',
        ]);
    }

    /** The client accepts a quotation themselves. Name, time, IP and browser are kept as evidence. */
    public function accept(Request $request, string $token, SalesDocumentService $service): RedirectResponse|HttpResponse
    {
        $link = $this->links->resolve($token);
        if (! $link) {
            return $this->unavailable();
        }

        $doc = $link->documentable;
        abort_unless($doc instanceof Quotation, 404);
        app()->setLocale($doc->latestSnapshot?->payload['locale'] ?? 'en');

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'agree' => ['accepted'],
        ]);

        try {
            $service->accept($doc, 'client_link', [
                'name' => $data['name'],
                'link_id' => $link->id,
                'ip' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 300),
                'snapshot_sha256' => $doc->latestSnapshot?->payload_sha256,
                'accepted_at' => now()->toIso8601String(),
            ]);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', __('Thank you. Your acceptance has been recorded.'));
    }

    private function unavailable(): HttpResponse
    {
        return Inertia::render('public/unavailable')->toResponse(request())->setStatusCode(410);
    }
}
