<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class CompanyController extends Controller
{
    public function edit(Request $request): Response
    {
        $company = $request->user()->company;
        $this->authorize('update', $company);

        return Inertia::render('settings/company', [
            'company' => $company->only(Company::EDITABLE),
            'locales' => config('kotakflash.locales'),
        ]);
    }

    public function update(UpdateCompanyRequest $request, AuditLogger $audit): RedirectResponse
    {
        DB::transaction(function () use ($request, $audit) {
            // Fresh row, locked, so two admins saving at once cannot overwrite each other's audit trail.
            $company = Company::whereKey($request->user()->company_id)->lockForUpdate()->firstOrFail();
            $company->fill($request->validated())->save();
            $audit->recordChanges('company.updated', $company);
        });

        return back()->with('success', __('Company settings saved.'));
    }
}
