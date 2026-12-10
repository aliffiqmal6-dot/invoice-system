<?php

namespace App\Http\Controllers\Sales;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Audit\AuditLogger;
use App\Support\Money;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', Product::class);
        $search = trim($request->string('q')->value());
        $category = $request->string('category')->value();

        $products = Product::forCompany($request->user()->company_id)
            ->when(in_array($category, Product::CATEGORIES, true), fn ($q) => $q->where('category', $category))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'ilike', "%{$search}%")->orWhere('sku', 'ilike', "%{$search}%")))
            ->orderByDesc('is_active')->orderBy('name')
            ->paginate(30)->withQueryString()
            ->through(fn (Product $p) => [
                'id' => $p->id, 'sku' => $p->sku, 'name' => $p->name, 'description' => $p->description,
                'category' => $p->category, 'unit' => $p->unit, 'price' => Money::format($p->unit_price_sen), 'isActive' => $p->is_active,
            ]);

        return Inertia::render('products/index', [
            'products' => $products,
            'filters' => ['q' => $search, 'category' => $category],
            'categories' => Product::CATEGORIES,
            'canManage' => $request->user()->can('create', Product::class),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', Product::class);

        return Inertia::render('products/form', ['product' => null, 'categories' => Product::CATEGORIES]);
    }

    public function store(Request $request, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('create', Product::class);
        $product = new Product($this->validated($request));
        $product->company_id = $request->user()->company_id;
        $product->save();
        $audit->record('product.created', $product, null, ['sku' => $product->sku, 'unit_price_sen' => $product->unit_price_sen]);

        return redirect()->route('products.index')->with('success', __('Product saved.'));
    }

    public function edit(Product $product): Response
    {
        $this->authorize('update', $product);

        return Inertia::render('products/form', [
            'product' => [
                ...$product->only(['id', 'sku', 'name', 'description', 'category', 'unit', 'is_active']),
                'unit_price' => str_replace(',', '', Money::plain($product->unit_price_sen)),
            ],
            'categories' => Product::CATEGORIES,
        ]);
    }

    public function update(Request $request, Product $product, AuditLogger $audit): RedirectResponse
    {
        $this->authorize('update', $product);
        $product->fill($this->validated($request, $product))->save();
        $audit->recordChanges('product.updated', $product);

        return redirect()->route('products.index')->with('success', __('Product saved.'));
    }

    /**
     * Price changes apply to new documents only; issued documents keep their frozen prices.
     *
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Product $product = null): array
    {
        $data = $request->validate([
            'sku' => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9\-_.]+$/',
                Rule::unique('products', 'sku')->where('company_id', $request->user()->company_id)->ignore($product?->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'category' => ['required', Rule::in(Product::CATEGORIES)],
            'unit' => ['required', 'string', 'max:20'],
            'unit_price' => ['required', function (string $attribute, mixed $value, Closure $fail) {
                if (! Money::isValid($value)) {
                    $fail(__('The :attribute must be an amount such as 1250.00.'));
                }
            }],
            'is_active' => ['boolean'],
        ]);

        $data['sku'] = strtoupper($data['sku']);
        $data['unit_price_sen'] = Money::parse((string) $data['unit_price']);
        unset($data['unit_price']);

        return $data;
    }
}
