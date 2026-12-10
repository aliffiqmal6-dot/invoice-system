<?php

namespace App\Http\Controllers\Sales;

use App\Http\Requests\SalesDocumentRequest;
use App\Models\DocumentLink;
use App\Models\Quotation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class QuotationController extends SalesDocumentController
{
    protected function model(): string
    {
        return Quotation::class;
    }

    protected function section(): string
    {
        return 'quotations';
    }

    protected function statuses(): array
    {
        return ['draft', 'issued', 'accepted', 'rejected'];
    }

    public function show(Request $request, Quotation $quotation): Response
    {
        return $this->showDocument($request, $quotation);
    }

    public function edit(Request $request, Quotation $quotation): Response
    {
        return $this->editDocument($request, $quotation);
    }

    public function update(SalesDocumentRequest $request, Quotation $quotation): RedirectResponse
    {
        return $this->updateDocument($request, $quotation);
    }

    public function revise(Request $request, Quotation $quotation): Response
    {
        return $this->reviseForm($request, $quotation);
    }

    public function reviseUpdate(SalesDocumentRequest $request, Quotation $quotation): RedirectResponse
    {
        return $this->reviseSave($request, $quotation);
    }

    public function destroy(Request $request, Quotation $quotation): RedirectResponse
    {
        return $this->destroyDocument($request, $quotation);
    }

    public function issue(Request $request, Quotation $quotation): RedirectResponse
    {
        return $this->issueDocument($request, $quotation);
    }

    public function duplicate(Request $request, Quotation $quotation): RedirectResponse
    {
        return $this->duplicateDocument($request, $quotation);
    }

    public function pdf(Request $request, Quotation $quotation): HttpResponse
    {
        return $this->pdfDocument($request, $quotation);
    }

    public function share(Request $request, Quotation $quotation): RedirectResponse
    {
        return $this->shareDocument($request, $quotation);
    }

    public function delivered(Request $request, Quotation $quotation): RedirectResponse
    {
        return $this->logHandOver($request, $quotation);
    }

    public function revoke(Request $request, Quotation $quotation, DocumentLink $link): RedirectResponse
    {
        return $this->revokeLink($request, $quotation, $link);
    }

    /** Record acceptance given outside the app (phone, WhatsApp, in person). */
    public function accept(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('respond', $quotation);
        $data = $request->validate(['note' => ['required', 'string', 'max:500']]);

        $this->service->accept($quotation, 'manual', [
            'note' => $data['note'],
            'recorded_by' => $request->user()->name,
            'recorded_by_id' => $request->user()->id,
            'ip' => $request->ip(),
        ], $request->user());

        return back()->with('success', __('Quotation marked as accepted.'));
    }

    public function reject(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('respond', $quotation);
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->service->reject($quotation, $data['reason'], $request->user());

        return back()->with('success', __('Quotation marked as rejected.'));
    }

    public function convert(Request $request, Quotation $quotation): RedirectResponse
    {
        $this->authorize('convert', $quotation);
        $invoice = $this->service->convertToInvoice($quotation, $request->user());

        return redirect()->route('invoices.show', $invoice)->with('success', __('Invoice draft created from :number.', ['number' => $quotation->number]));
    }
}
