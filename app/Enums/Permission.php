<?php

namespace App\Enums;

/**
 * Every server-side permission, matching the permissions matrix in docs/phase-0 (section 7).
 * Modules that are not built yet still have their permission defined so roles stay stable.
 */
enum Permission: string
{
    case CustomersView = 'customers.view';
    case CustomersManage = 'customers.manage';
    case ProductsView = 'products.view';
    case ProductsManage = 'products.manage';
    case QuotationsDraft = 'quotations.draft';
    case QuotationsIssue = 'quotations.issue';
    case InvoicesDraft = 'invoices.draft';
    case InvoicesIssue = 'invoices.issue';
    case DocumentsSend = 'documents.send';
    case ServiceComplete = 'service.complete';
    case PaymentsRecord = 'payments.record';
    case PaymentsVerify = 'payments.verify';
    case DocumentsReverse = 'documents.reverse';
    case ExpensesSubmit = 'expenses.submit';
    case ExpensesApprove = 'expenses.approve';
    case DrawingsManage = 'drawings.manage';
    case BankingManage = 'banking.manage';
    case BankDetailsView = 'bank_details.view';
    case ReportsSales = 'reports.sales';
    case ReportsFinancial = 'reports.financial';
    case DataExport = 'data.export';
    case JournalsManage = 'journals.manage';
    case PeriodsClose = 'periods.close';
    case PeriodsReopen = 'periods.reopen';
    case SettingsManage = 'settings.manage';
    case UsersManage = 'users.manage';
}
