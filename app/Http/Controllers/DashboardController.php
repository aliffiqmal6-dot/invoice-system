<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $company = $request->user()->company;

        return Inertia::render('dashboard', [
            // Real data only. Sales and payment figures arrive with their modules (Phase 2 and 3).
            'setup' => [
                'missing' => $company->missingSetupFields(),
                'canEdit' => $request->user()->can('update', $company),
            ],
        ]);
    }
}
