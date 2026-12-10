<?php

namespace App\Policies;

use App\Enums\Permission;
use App\Models\Company;
use App\Models\User;

class CompanyPolicy
{
    public function update(User $user, Company $company): bool
    {
        return $user->company_id === $company->id
            && $user->can(Permission::SettingsManage->value);
    }

    public function viewBankDetails(User $user, Company $company): bool
    {
        return $user->company_id === $company->id
            && $user->can(Permission::BankDetailsView->value);
    }
}
