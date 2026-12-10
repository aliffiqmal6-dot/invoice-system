<?php

namespace App\Http\Controllers\Settings;

use App\Domain\Company\LogoService;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateCompanyRequest;
use App\Models\Company;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\Response as HttpResponse;

class CompanyController extends Controller
{
    public function edit(Request $request): Response
    {
        $company = $request->user()->company;
        $this->authorize('update', $company);

        return Inertia::render('settings/company', [
            'company' => $company->only(Company::EDITABLE),
            'logo' => $company->logo_path ? ['url' => route('settings.company.logo.show', ['v' => substr(md5($company->logo_path), 0, 8)])] : null,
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

    public function uploadLogo(Request $request, LogoService $logos): RedirectResponse
    {
        $company = $request->user()->company;
        $this->authorize('update', $company);
        $request->validate([
            // PNG and JPEG only: no SVG (can carry scripts). Re-encoded by LogoService anyway.
            'logo' => ['required', 'file', 'mimes:png,jpg,jpeg', 'mimetypes:image/png,image/jpeg', 'max:1024', 'dimensions:min_width=40,min_height=20,max_width=5000,max_height=5000'],
        ]);

        $logos->store($company, $request->file('logo'));

        return back()->with('success', __('Logo saved. New documents will show it.'));
    }

    public function removeLogo(Request $request, LogoService $logos): RedirectResponse
    {
        $company = $request->user()->company;
        $this->authorize('update', $company);
        $logos->remove($company);

        return back()->with('success', __('Logo removed from new documents.'));
    }

    /** Preview for the settings screen. Logos live on the private disk, never in a public folder. */
    public function showLogo(Request $request): HttpResponse
    {
        $path = $request->user()->company->logo_path;
        abort_unless($path && Storage::disk(LogoService::disk())->exists($path), 404);

        return response(Storage::disk(LogoService::disk())->get($path), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
