<?php

namespace App\Http\Middleware;

use App\Enums\Permission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    /**
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $locale = app()->getLocale();

        return [
            ...parent::share($request),
            'appName' => config('app.name'),
            'locale' => $locale,
            'locales' => config('kotakflash.locales'),
            'translations' => fn () => $this->translations($locale),
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'role' => $user->primaryRole()?->value,
                    'twoFactorEnabled' => $user->hasTwoFactorEnabled(),
                    'permissions' => $user->getAllPermissions()->pluck('name')->values(),
                ] : null,
                'company' => $user ? [
                    'name' => $user->company->displayName(),
                ] : null,
            ],
            'can' => $user ? [
                'manageSettings' => $user->can(Permission::SettingsManage->value),
                'manageUsers' => $user->can(Permission::UsersManage->value),
                'viewCustomers' => $user->can(Permission::CustomersView->value),
                'viewProducts' => $user->can(Permission::ProductsView->value),
                'viewQuotations' => $user->can(Permission::QuotationsDraft->value),
                'viewInvoices' => $user->can(Permission::InvoicesDraft->value),
            ] : [],
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'status' => fn () => $request->session()->get('status'),
                'shareLink' => fn () => $request->session()->get('shareLink'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    private function translations(string $locale): array
    {
        $path = lang_path("{$locale}.json");

        return File::exists($path) ? (array) json_decode(File::get($path), true) : [];
    }
}
