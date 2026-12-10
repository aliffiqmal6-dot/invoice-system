<?php

namespace App\Http\Controllers\Sales;

use App\Domain\Documents\DocumentLinkService;
use App\Domain\Documents\PdfRenderer;
use App\Domain\Documents\SnapshotBuilder;
use App\Domain\Sales\SalesDocumentService;
use App\Http\Controllers\Controller;
use App\Http\Presenters\SalesDocumentPresenter;
use App\Http\Requests\SalesDocumentRequest;
use App\Models\Customer;
use App\Models\DeliveryLog;
use App\Models\DocumentLink;
use App\Models\Product;
use App\Models\SalesDocument;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

/**
 * Shared screens and actions for quotations and invoices. Controllers stay thin: all rules
 * live in SalesDocumentService, SalesDocumentPolicy and the database constraints.
 */
abstract class SalesDocumentController extends Controller
{
    public function __construct(
        protected readonly SalesDocumentService $service,
        protected readonly PdfRenderer $pdf,
        protected readonly DocumentLinkService $links,
    ) {}

    /** @return class-string<SalesDocument> */
    abstract protected function model(): string;

    /** "quotations" or "invoices": route names and page folder. */
    abstract protected function section(): string;

    /** @return list<string> */
    abstract protected function statuses(): array;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', [$this->model(), $this->model()]);
        $companyId = $request->user()->company_id;
        $status = $request->string('status')->value();
        $search = trim($request->string('q')->value());

        $query = $this->model()::query()->forCompany($companyId)->with(['customer', 'company']);

        if (in_array($status, $this->statuses(), true)) {
            $query->where('status', $status);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('number', 'ilike', "%{$search}%")
                    ->orWhereHas('customer', fn ($c) => $c->where('name', 'ilike', "%{$search}%"));
            });
        }

        $page = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        return Inertia::render("{$this->section()}/index", [
            'documents' => $page->through(fn (SalesDocument $doc) => SalesDocumentPresenter::row($doc)),
            'filters' => ['status' => $status, 'q' => $search],
            'statuses' => $this->statuses(),
            'canCreate' => $request->user()->can('create', [$this->model(), $this->model()]),
        ]);
    }

    public function create(Request $request): Response
    {
        $this->authorize('create', [$this->model(), $this->model()]);

        $doc = new ($this->model());
        $company = $request->user()->company;
        $doc->terms = $doc->docType() === 'invoice' ? $company->invoice_terms : $company->quotation_terms;
        if ($customerId = $request->integer('customer')) {
            $doc->customer_id = Customer::forCompany($request->user()->company_id)->whereKey($customerId)->value('id');
        }

        return Inertia::render("{$this->section()}/form", [
            ...$this->formOptions($request),
            'document' => null,
            'initial' => SalesDocumentPresenter::form($doc),
        ]);
    }

    public function store(SalesDocumentRequest $request): RedirectResponse
    {
        $this->authorize('create', [$this->model(), $this->model()]);
        $this->authorizeNewCustomer($request);
        $doc = $this->service->saveDraft(new ($this->model()), $request->validated(), $request->user());

        return redirect()->route("{$this->section()}.show", $doc)->with('success', __('Draft saved.'));
    }

    protected function showDocument(Request $request, SalesDocument $doc): Response
    {
        $this->authorize('view', $doc);

        return Inertia::render("{$this->section()}/show", [
            'document' => SalesDocumentPresenter::detail($doc, $request->user()),
            'company' => ['name' => $request->user()->company->displayName()],
        ]);
    }

    protected function editDocument(Request $request, SalesDocument $doc): Response
    {
        $this->authorize('update', $doc);

        return Inertia::render("{$this->section()}/form", [
            ...$this->formOptions($request),
            'document' => ['id' => $doc->id],
            'initial' => SalesDocumentPresenter::form($doc),
        ]);
    }

    protected function updateDocument(SalesDocumentRequest $request, SalesDocument $doc): RedirectResponse
    {
        $this->authorize('update', $doc);
        $this->authorizeNewCustomer($request);
        $this->service->saveDraft($doc, $request->validated(), $request->user());

        return redirect()->route("{$this->section()}.show", $doc)->with('success', __('Draft saved.'));
    }

    protected function reviseForm(Request $request, SalesDocument $doc): Response
    {
        $this->authorize('revise', $doc);

        return Inertia::render("{$this->section()}/form", [
            ...$this->formOptions($request),
            'document' => ['id' => $doc->id],
            'initial' => SalesDocumentPresenter::form($doc),
            'revising' => ['number' => $doc->number, 'nextRevision' => $doc->revision + 1],
        ]);
    }

    protected function reviseSave(SalesDocumentRequest $request, SalesDocument $doc): RedirectResponse
    {
        $this->authorize('revise', $doc);
        $this->authorizeNewCustomer($request);
        $data = $request->validated();
        $doc = $this->service->revise($doc, $data, $data['revision_reason'] ?? null, $request->user());

        return redirect()->route("{$this->section()}.show", $doc)
            ->with('success', __(':number revised (revision :rev). Send it to the client again.', ['number' => $doc->number, 'rev' => $doc->revision]));
    }

    protected function destroyDocument(Request $request, SalesDocument $doc): RedirectResponse
    {
        $this->authorize('delete', $doc);
        $this->service->deleteDraft($doc);

        return redirect()->route("{$this->section()}.index")->with('success', __('Draft deleted.'));
    }

    protected function issueDocument(Request $request, SalesDocument $doc): RedirectResponse
    {
        $this->authorize('issue', $doc);
        $doc = $this->service->issue($doc, $request->user());

        return redirect()->route("{$this->section()}.show", $doc)->with('success', __(':number issued.', ['number' => $doc->number]));
    }

    protected function duplicateDocument(Request $request, SalesDocument $doc): RedirectResponse
    {
        $this->authorize('duplicate', $doc);
        $copy = $this->service->duplicate($doc, $request->user());

        return redirect()->route("{$this->section()}.edit", $copy)->with('success', __('Copy created as a new draft.'));
    }

    /**
     * Drafts: live preview with a DRAFT watermark, never stored or sent.
     * Issued: the stored PDF of the frozen snapshot.
     */
    protected function pdfDocument(Request $request, SalesDocument $doc): HttpResponse
    {
        $this->authorize('view', $doc);

        if ($doc->isDraft()) {
            $bytes = $this->pdf->render(app(SnapshotBuilder::class)->build($doc), draft: true);
            $filename = __('Draft').'-'.$doc->id.'.pdf';
        } else {
            $this->authorize('send', $doc);
            $snapshot = $request->filled('version')
                ? $doc->snapshots()->where('version', $request->integer('version'))->firstOrFail()
                : $doc->latestSnapshot()->firstOrFail();
            $file = $this->pdf->fileFor($snapshot);
            $bytes = $this->pdf->contents($file);
            $filename = $doc->number.($snapshot->version > 1 ? '-rev'.$snapshot->version : '').'.pdf';

            if ($request->boolean('download')) {
                $this->logDelivery($request, $doc, 'download', 'sent');
            }
        }

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($request->boolean('download') ? 'attachment' : 'inline').'; filename="'.$filename.'"',
            'Cache-Control' => 'no-store, private',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Create a client link. The share sheet / WhatsApp / copy step happens in the browser;
     * we only record that the user handed it on, never that the client received it.
     */
    protected function shareDocument(Request $request, SalesDocument $doc): RedirectResponse
    {
        $this->authorize('send', $doc);
        $data = $request->validate([
            'channel' => ['required', Rule::in(['whatsapp_link', 'copy_link', 'share'])],
            'days' => ['nullable', 'integer', 'between:1,30'],
        ]);

        $result = $this->links->create($doc, $request->user(), $data['days'] ?? DocumentLinkService::DEFAULT_DAYS);
        $this->logDelivery($request, $doc, $data['channel'], 'queued', $result['link']);

        return back()->with('shareLink', [
            'url' => $result['url'],
            'channel' => $data['channel'],
            'expiresAt' => $result['link']->expires_at->toIso8601String(),
        ]);
    }

    /** The browser printed the PDF or handed the file to the device share sheet. */
    protected function logHandOver(Request $request, SalesDocument $doc): RedirectResponse
    {
        $this->authorize('send', $doc);
        $data = $request->validate(['channel' => ['required', Rule::in(['print', 'share'])]]);
        $this->logDelivery($request, $doc, $data['channel'], 'sent');

        return back();
    }

    protected function revokeLink(Request $request, SalesDocument $doc, DocumentLink $link): RedirectResponse
    {
        $this->authorize('send', $doc);
        abort_unless($link->documentable_type === $doc->docType() && $link->documentable_id === $doc->id, 404);
        $this->links->revoke($link, $request->user());

        return back()->with('success', __('Link revoked. The client can no longer open it.'));
    }

    private function authorizeNewCustomer(SalesDocumentRequest $request): void
    {
        if (blank($request->input('customer_id')) && filled($request->input('new_customer.name'))) {
            $this->authorize('create', Customer::class);
        }
    }

    protected function logDelivery(Request $request, SalesDocument $doc, string $channel, string $status, ?DocumentLink $link = null): void
    {
        DeliveryLog::create([
            'company_id' => $doc->company_id,
            'documentable_type' => $doc->docType(),
            'documentable_id' => $doc->id,
            'channel' => $channel,
            'status' => $status,
            'recipient' => $channel === 'whatsapp_link' ? $doc->customer?->phone : null,
            'document_link_id' => $link?->id,
            'actor_id' => $request->user()->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(Request $request): array
    {
        $companyId = $request->user()->company_id;
        $company = $request->user()->company;

        return [
            'customers' => Customer::forCompany($companyId)->where('is_active', true)->orderBy('name')
                ->get()->map(fn (Customer $c) => ['id' => $c->id, 'name' => $c->name, 'phone' => $c->phone, 'address' => $c->addressLines()]),
            'products' => Product::forCompany($companyId)->where('is_active', true)->orderBy('name')->get()
                ->map(fn (Product $p) => [
                    'id' => $p->id, 'sku' => $p->sku, 'name' => $p->name, 'description' => $p->description,
                    'unit' => $p->unit, 'unitPrice' => str_replace(',', '', Money::plain($p->unit_price_sen)),
                ]),
            'defaults' => [
                'paymentTermsDays' => $company->default_payment_terms_days,
                'quotationValidDays' => $company->quotation_valid_days,
                'hasBankDetails' => filled($company->bank_account_no),
            ],
            'canManageCustomers' => $request->user()->can('create', Customer::class),
            'canManageProducts' => $request->user()->can('create', Product::class),
        ];
    }
}
