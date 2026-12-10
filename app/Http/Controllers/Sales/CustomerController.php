<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Http\Presenters\SalesDocumentPresenter;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Quotation;
use App\Support\Audit\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Customer::class);
        $search = trim($request->string('q')->value());
        $showInactive = $request->boolean('inactive');

        $customers = Customer::forCompany($request->user()->company_id)
            ->when(! $showInactive, fn ($q) => $q->where('is_active', true))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('name', 'ilike', "%{$search}%")
                ->orWhere('email', 'ilike', "%{$search}%")
                ->orWhere('phone', 'ilike', "%{$search}%")))
            ->withCount(['quotations', 'invoices'])
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Customer $c) => [
                'id' => $c->id,
                'name' => $c->name,
                'type' => $c->type,
                'email' => $c->email,
                'phone' => $c->phone,
                'isActive' => $c->is_active,
                'quotations' => $c->quotations_count,
                'invoices' => $c->invoices_count,
            ]);

        return Inertia::render('customers/index', [
            'customers' => $customers,
            'filters' => ['q' => $search, 'inactive' => $showInactive],
            'canCreate' => $request->user()->can('create', Customer::class),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Customer::class);

        return Inertia::render('customers/form', ['customer' => null]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('create', Customer::class);
        $customer = new Customer($this->validated($request));
        $customer->company_id = $request->user()->company_id;
        $customer->created_by = $request->user()->id;
        $customer->save();
        $audit->record('customer.created', $customer, null, ['name' => $customer->name]);

        if ($request->filled('return_to') && in_array($request->input('return_to'), ['quotations', 'invoices'], true)) {
            return redirect()->route($request->input('return_to').'.create', ['customer' => $customer->id])->with('success', __('Customer added.'));
        }

        return redirect()->route('customers.show', $customer)->with('success', __('Customer added.'));
    }

    public function show(Request $request, Customer $customer): Response
    {
        $this->authorize('view', $customer);
        $customer->load('company');

        return Inertia::render('customers/show', [
            'customer' => [...$customer->only(Customer::FIELDS), 'id' => $customer->id, 'address' => $customer->addressLines()],
            'quotations' => Quotation::forCompany($customer->company_id)->where('customer_id', $customer->id)->with(['customer', 'company'])
                ->latest()->limit(50)->get()->map(fn ($d) => SalesDocumentPresenter::row($d)),
            'invoices' => Invoice::forCompany($customer->company_id)->where('customer_id', $customer->id)->with(['customer', 'company'])
                ->latest()->limit(50)->get()->map(fn ($d) => SalesDocumentPresenter::row($d)),
            'can' => [
                'update' => $request->user()->can('update', $customer),
                'createQuotation' => $request->user()->can('create', [Quotation::class, Quotation::class]),
                'createInvoice' => $request->user()->can('create', [Invoice::class, Invoice::class]),
            ],
        ]);
    }

    public function edit(Customer $customer): Response
    {
        $this->authorize('update', $customer);

        return Inertia::render('customers/form', ['customer' => [...$customer->only(Customer::FIELDS), 'id' => $customer->id]]);
    }

    public function update(Request $request, Customer $customer, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $customer);
        $customer->fill($this->validated($request))->save();
        $audit->recordChanges('customer.updated', $customer);

        return redirect()->route('customers.show', $customer)->with('success', __('Customer saved.'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $identifier = ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-\/ ]+$/'];

        return $request->validate([
            'type' => ['required', Rule::in(['company', 'person'])],
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:255'],
            'registration_no' => $identifier,
            'tin' => $identifier,
            'sst_registration_no' => $identifier,
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-() ]+$/'],
            'address_line1' => ['nullable', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'postcode' => ['nullable', 'string', 'max:10', 'regex:/^[0-9]+$/'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['boolean'],
        ]);
    }
}
