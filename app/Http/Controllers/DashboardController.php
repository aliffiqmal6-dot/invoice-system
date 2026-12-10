<?php

namespace App\Http\Controllers;

use App\Enums\Permission;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    /**
     * Real figures only. "Invoiced this month" is the sum of issued (not voided) invoices;
     * collections and recognised revenue arrive with payments and the ledger in Phase 3.
     */
    public function __invoke(Request $request): Response
    {
        $user = $request->user();
        $company = $user->company;
        $today = CarbonImmutable::now($company->timezone)->startOfDay();
        $canSales = $user->can(Permission::QuotationsDraft->value) || $user->can(Permission::InvoicesDraft->value);

        $summary = null;
        $upcoming = [];

        if ($canSales) {
            $summary = [
                'invoicedThisMonth' => Money::format((int) Invoice::forCompany($company->id)->where('status', 'issued')
                    ->whereBetween('issue_date', [$today->startOfMonth(), $today->endOfMonth()])->sum('total_sen')),
                'invoicesIssuedThisMonth' => Invoice::forCompany($company->id)->where('status', 'issued')
                    ->whereBetween('issue_date', [$today->startOfMonth(), $today->endOfMonth()])->count(),
                'quotationsAwaiting' => Quotation::forCompany($company->id)->where('status', 'issued')
                    ->where(fn ($q) => $q->whereNull('valid_until')->orWhere('valid_until', '>=', $today))->count(),
                'drafts' => Quotation::forCompany($company->id)->where('status', 'draft')->count()
                    + Invoice::forCompany($company->id)->where('status', 'draft')->count(),
                'overdue' => Invoice::forCompany($company->id)->where('status', 'issued')->where('due_date', '<', $today)->count(),
            ];

            $upcoming = Invoice::forCompany($company->id)->where('status', 'issued')
                ->whereBetween('event_date', [$today, $today->addDays(45)])
                ->with('customer')->orderBy('event_date')->limit(8)->get()
                ->map(fn (Invoice $i) => [
                    'id' => $i->id, 'type' => 'invoice', 'number' => $i->number, 'customer' => $i->customer->name,
                    'eventDate' => $i->event_date->toDateString(), 'venue' => $i->venue, 'total' => Money::format($i->total_sen),
                ])->all();
        }

        return Inertia::render('dashboard', [
            'setup' => [
                'missing' => $company->missingSetupFields(),
                'canEdit' => $user->can('update', $company),
            ],
            'summary' => $summary,
            'upcoming' => $upcoming,
        ]);
    }
}
