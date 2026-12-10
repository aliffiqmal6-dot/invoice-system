<?php

namespace Tests\Feature\Sales;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\Product;
use App\Models\Quotation;

class IsolationAndAccessTest extends SalesTestCase
{
    public function test_other_companys_documents_and_customers_are_not_found(): void
    {
        $owner = $this->staff();
        $this->actingAs($owner)->post('/quotations', $this->draftPayload($this->customerFor($owner)));
        $this->actingAs($owner)->post('/invoices', $this->draftPayload($this->customerFor($owner)));
        $quotation = Quotation::sole();
        $invoice = Invoice::sole();
        $customer = Customer::first();

        $outsider = $this->admin(); // separate company

        $this->actingAs($outsider)->get("/quotations/{$quotation->id}")->assertNotFound();
        $this->actingAs($outsider)->get("/quotations/{$quotation->id}/pdf")->assertNotFound();
        $this->actingAs($outsider)->post("/quotations/{$quotation->id}/issue")->assertNotFound();
        $this->actingAs($outsider)->get("/invoices/{$invoice->id}")->assertNotFound();
        $this->actingAs($outsider)->get("/customers/{$customer->id}")->assertNotFound();

        $this->actingAs($outsider)->get('/quotations')->assertInertia(fn ($page) => $page->has('documents.data', 0));
        $this->actingAs($outsider)->get('/customers')->assertInertia(fn ($page) => $page->has('customers.data', 0));
    }

    public function test_cannot_bill_another_companys_customer_or_product(): void
    {
        $owner = $this->staff();
        $foreignCustomer = Customer::factory()->create();
        $foreignProduct = Product::factory()->create();

        $this->actingAs($owner)->post('/quotations', $this->draftPayload($foreignCustomer, [
            'items' => [['product_id' => $foreignProduct->id, 'description' => 'X', 'quantity' => '1', 'unit_price' => '10']],
        ]))->assertSessionHasErrors(['customer_id', 'items.0.product_id']);
    }

    public function test_staff_can_view_products_but_not_change_them(): void
    {
        $staff = $this->staff();
        $product = Product::factory()->create(['company_id' => $staff->company_id]);

        $this->actingAs($staff)->get('/products')->assertOk();
        $this->actingAs($staff)->get('/products/create')->assertForbidden();
        $this->actingAs($staff)->put("/products/{$product->id}", ['sku' => 'X', 'name' => 'X', 'category' => 'other', 'unit' => 'x', 'unit_price' => '1'])
            ->assertForbidden();
    }

    public function test_admin_manages_products_with_exact_prices_and_unique_sku(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post('/products', [
            'sku' => 'pb-4h', 'name' => 'Photobooth 4 jam', 'category' => 'photobooth', 'unit' => 'pakej', 'unit_price' => '1,499.90',
        ])->assertRedirect('/products');

        $product = Product::sole();
        $this->assertSame('PB-4H', $product->sku);
        $this->assertSame(149990, $product->unit_price_sen);

        $this->actingAs($admin)->post('/products', [
            'sku' => 'PB-4H', 'name' => 'Pendua', 'category' => 'photobooth', 'unit' => 'pakej', 'unit_price' => '1',
        ])->assertSessionHasErrors('sku');
    }

    public function test_staff_manages_customers(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->post('/customers', ['type' => 'company', 'name' => 'Syarikat Ujian Sdn Bhd', 'phone' => '012-345 6789'])
            ->assertRedirect();
        $customer = Customer::sole();
        $this->assertSame($staff->company_id, $customer->company_id);

        $this->actingAs($staff)->put("/customers/{$customer->id}", ['type' => 'company', 'name' => 'Nama Baharu', 'is_active' => true])->assertRedirect();
        $this->assertSame('Nama Baharu', $customer->fresh()->name);
        $this->assertDatabaseHas('audit_logs', ['action' => 'customer.updated', 'subject_id' => $customer->id]);
    }

    public function test_list_search_and_status_filter(): void
    {
        $staff = $this->staff();
        $this->actingAs($staff)->post('/quotations', $this->draftPayload($this->customerFor($staff, ['name' => 'Aisyah Ujian'])));
        $this->actingAs($staff)->post('/quotations', $this->draftPayload($this->customerFor($staff, ['name' => 'Badrul Ujian'])));
        $toIssue = Quotation::latest('id')->first();
        $this->actingAs($staff)->post("/quotations/{$toIssue->id}/issue");

        $this->actingAs($staff)->get('/quotations?q=aisyah')->assertInertia(fn ($page) => $page->has('documents.data', 1)->where('documents.data.0.customer', 'Aisyah Ujian'));
        $this->actingAs($staff)->get('/quotations?status=issued')->assertInertia(fn ($page) => $page->has('documents.data', 1)->where('documents.data.0.customer', 'Badrul Ujian'));
    }
}
