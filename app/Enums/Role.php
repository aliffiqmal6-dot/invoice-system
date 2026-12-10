<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case Accounts = 'accounts';
    case Staff = 'staff';

    /**
     * Roles that handle money, bank data or settings. They must use two-factor authentication.
     */
    public function isPrivileged(): bool
    {
        return $this !== self::Staff;
    }

    /**
     * @return list<Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Admin => Permission::cases(),
            self::Accounts => array_values(array_filter(
                Permission::cases(),
                fn (Permission $p) => ! in_array($p, [
                    Permission::SettingsManage,
                    Permission::UsersManage,
                    Permission::PeriodsReopen,
                ], true),
            )),
            self::Staff => [
                Permission::CustomersView,
                Permission::CustomersManage,
                Permission::ProductsView,
                Permission::QuotationsDraft,
                Permission::QuotationsIssue,
                Permission::InvoicesDraft,
                Permission::InvoicesIssue,
                Permission::DocumentsSend,
                Permission::ServiceComplete,
                Permission::PaymentsRecord,
                Permission::ExpensesSubmit,
                Permission::ReportsSales,
            ],
        };
    }
}
