<?php

namespace App\Http\Controllers\Sales;

use App\Http\Requests\SalesDocumentRequest;
use App\Models\DocumentLink;
use App\Models\Invoice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class InvoiceController extends SalesDocumentController
{
    protected function model(): string
    {
        return Invoice::class;
    }

    protected function section(): string
    {
        return 'invoices';
    }

    protected function statuses(): array
    {
        return ['draft', 'issued', 'voided'];
    }

    public function show(Request $request, Invoice $invoice): Response
    {
        return $this->showDocument($request, $invoice);
    }

    public function edit(Request $request, Invoice $invoice): Response
    {
        return $this->editDocument($request, $invoice);
    }

    public function update(SalesDocumentRequest $request, Invoice $invoice): RedirectResponse
    {
        return $this->updateDocument($request, $invoice);
    }

    public function revise(Request $request, Invoice $invoice): Response
    {
        return $this->reviseForm($request, $invoice);
    }

    public function reviseUpdate(SalesDocumentRequest $request, Invoice $invoice): RedirectResponse
    {
        return $this->reviseSave($request, $invoice);
    }

    public function destroy(Request $request, Invoice $invoice): RedirectResponse
    {
        return $this->destroyDocument($request, $invoice);
    }

    public function issue(Request $request, Invoice $invoice): RedirectResponse
    {
        return $this->issueDocument($request, $invoice);
    }

    public function duplicate(Request $request, Invoice $invoice): RedirectResponse
    {
        return $this->duplicateDocument($request, $invoice);
    }

    public function pdf(Request $request, Invoice $invoice): HttpResponse
    {
        return $this->pdfDocument($request, $invoice);
    }

    public function share(Request $request, Invoice $invoice): RedirectResponse
    {
        return $this->shareDocument($request, $invoice);
    }

    public function delivered(Request $request, Invoice $invoice): RedirectResponse
    {
        return $this->logHandOver($request, $invoice);
    }

    public function revoke(Request $request, Invoice $invoice, DocumentLink $link): RedirectResponse
    {
        return $this->revokeLink($request, $invoice, $link);
    }

    public function void(Request $request, Invoice $invoice): RedirectResponse
    {
        $this->authorize('void', $invoice);
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:500']]);
        $this->service->void($invoice, $data['reason'], $request->user());

        return back()->with('success', __('Invoice voided. Its number stays used and client links were revoked.'));
    }
}
