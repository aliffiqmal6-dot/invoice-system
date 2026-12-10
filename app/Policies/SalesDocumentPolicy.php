<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Models\SalesDocument;
use App\Models\User;

/**
 * One policy for quotations and invoices. Company isolation is checked on every ability,
 * in addition to route model binding.
 */
class SalesDocumentPolicy
{
    private function draftPermission(SalesDocument|string $doc): string
    {
        return $this->isInvoice($doc) ? Permission::InvoicesDraft->value : Permission::QuotationsDraft->value;
    }

    private function issuePermission(SalesDocument|string $doc): string
    {
        return $this->isInvoice($doc) ? Permission::InvoicesIssue->value : Permission::QuotationsIssue->value;
    }

    private function isInvoice(SalesDocument|string $doc): bool
    {
        return $doc instanceof Invoice || $doc === Invoice::class;
    }

    private function sameCompany(User $user, SalesDocument $doc): bool
    {
        return $user->company_id === $doc->company_id;
    }

    public function viewAny(User $user, string $class = Quotation::class): bool
    {
        return $user->can($this->draftPermission($class));
    }

    public function view(User $user, SalesDocument $doc): bool
    {
        return $this->sameCompany($user, $doc) && $user->can($this->draftPermission($doc));
    }

    public function create(User $user, string $class = Quotation::class): bool
    {
        return $user->can($this->draftPermission($class));
    }

    public function update(User $user, SalesDocument $doc): bool
    {
        return $this->sameCompany($user, $doc) && $doc->isDraft() && $user->can($this->draftPermission($doc));
    }

    public function delete(User $user, SalesDocument $doc): bool
    {
        return $this->update($user, $doc);
    }

    public function issue(User $user, SalesDocument $doc): bool
    {
        return $this->sameCompany($user, $doc) && $doc->isDraft() && $user->can($this->issuePermission($doc));
    }

    /** Download, print, share and create client links. Drafts can be previewed but not sent. */
    public function send(User $user, SalesDocument $doc): bool
    {
        return $this->sameCompany($user, $doc)
            && in_array($doc->status, ['issued', 'accepted'], true)
            && $user->can(Permission::DocumentsSend->value);
    }

    /** Change an issued document in a controlled revision (same number, reason required). */
    public function revise(User $user, SalesDocument $doc): bool
    {
        $allowed = $doc instanceof Quotation ? ['issued', 'accepted'] : ['issued'];

        return $this->sameCompany($user, $doc)
            && in_array($doc->status, $allowed, true)
            && ! ($doc instanceof Quotation && Invoice::where('quotation_id', $doc->id)->exists())
            && $user->can($this->issuePermission($doc));
    }

    public function respond(User $user, Quotation $quotation): bool
    {
        return $this->sameCompany($user, $quotation) && $user->can(Permission::QuotationsIssue->value);
    }

    public function convert(User $user, Quotation $quotation): bool
    {
        return $this->sameCompany($user, $quotation) && $user->can(Permission::InvoicesDraft->value);
    }

    public function duplicate(User $user, SalesDocument $doc): bool
    {
        return $this->sameCompany($user, $doc) && $user->can($this->draftPermission($doc));
    }

    public function void(User $user, Invoice $invoice): bool
    {
        return $this->sameCompany($user, $invoice) && $user->can(Permission::DocumentsReverse->value);
    }
}
