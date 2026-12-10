<?php

namespace Tests\Feature\Sales;

use App\Domain\Sales\BookingFormParser;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Quotation;

/** All names and numbers here are made up. */
class BookingFormTest extends SalesTestCase
{
    private const FORM = <<<'TXT'
        Name: Ali Rekaan
        Date : 19/12/2026
        Time : 11AM - 3PM
        Venue: Kuala Lipis, Kampung Contoh
        Area : Pahang
        Event for: Wedding
        Indoor/Outdoor : Outdoor
        Service: Photobooth
        Contact No: 0120000001


        TRANSPORT RM200
        RM40 OFF
        TXT;

    private function photobooth(int $companyId): Product
    {
        return Product::factory()->create([
            'company_id' => $companyId, 'sku' => 'PB-4H', 'name' => 'Photobooth 4 hours', 'category' => 'photobooth',
            'unit' => 'package', 'unit_price_sen' => 150000, 'description' => 'Unlimited prints',
        ]);
    }

    public function test_parses_the_owners_form_layout(): void
    {
        $staff = $this->staff();
        $product = $this->photobooth($staff->company_id);

        $r = app(BookingFormParser::class)->parse(self::FORM, $staff->company_id);

        $this->assertSame(['id' => null, 'name' => 'Ali Rekaan', 'phone' => '0120000001', 'email' => null, 'isNew' => true], $r['customer']);
        $this->assertSame('2026-12-19', $r['event_date']);
        $this->assertSame('11.00 am – 3.00 pm', $r['event_time']);
        $this->assertSame('4 hours', $r['duration']);
        $this->assertSame('Kuala Lipis, Kampung Contoh, Pahang', $r['venue']);
        $this->assertSame('Wedding · Outdoor', $r['notes']);
        $this->assertSame('amount', $r['discount_type']);
        $this->assertSame('40.00', $r['discount_value']);

        $this->assertCount(2, $r['items']);
        $this->assertSame($product->id, $r['items'][0]['product_id']);
        $this->assertSame('1500.00', $r['items'][0]['unit_price']);
        $this->assertSame(['product_id' => null, 'description' => 'Transport', 'details' => '', 'quantity' => '1', 'unit' => '', 'unit_price' => '200.00'], $r['items'][1]);
        $this->assertSame([], $r['warnings']);
    }

    public function test_warns_when_time_crosses_midnight_for_too_long(): void
    {
        $staff = $this->staff();
        $r = app(BookingFormParser::class)->parse("Name: A\nTime : 11PM - 3PM\nService: Photobooth", $staff->company_id);

        $this->assertSame('11.00 pm – 3.00 pm', $r['event_time']);
        $this->assertNull($r['duration']);
        $this->assertStringContainsString('16', implode(' ', $r['warnings']));
    }

    public function test_existing_customer_is_matched_by_phone_digits(): void
    {
        $staff = $this->staff();
        $existing = Customer::factory()->create(['company_id' => $staff->company_id, 'name' => 'Pelanggan Lama', 'phone' => '012-000 0001']);

        $r = app(BookingFormParser::class)->parse(self::FORM, $staff->company_id);

        $this->assertSame($existing->id, $r['customer']['id']);
        $this->assertFalse($r['customer']['isNew']);
        $this->assertStringContainsString('Pelanggan Lama', implode(' ', $r['warnings']));
    }

    public function test_unknown_service_and_bad_date_become_warnings_not_guesses(): void
    {
        $staff = $this->staff();
        $r = app(BookingFormParser::class)->parse("Name: B\nDate: 31/02/2026\nService: Magic Mirror\nrandom words here", $staff->company_id);

        $this->assertNull($r['event_date']);
        $this->assertNull($r['items'][0]['product_id']);
        $this->assertSame('Magic Mirror', $r['items'][0]['description']);
        $this->assertSame('', $r['items'][0]['unit_price']);
        $this->assertCount(3, $r['warnings']);
    }

    public function test_malay_labels_and_percent_discount(): void
    {
        $staff = $this->staff();
        $this->photobooth($staff->company_id);

        $r = app(BookingFormParser::class)->parse("Nama: C\nTarikh: 5/1/2027\nServis: Photobooth\nDiskaun 10%", $staff->company_id);

        $this->assertSame('2027-01-05', $r['event_date']);
        $this->assertSame(['percent', '10'], [$r['discount_type'], $r['discount_value']]);
    }

    public function test_endpoint_returns_values_and_saves_nothing(): void
    {
        $staff = $this->staff();
        $this->photobooth($staff->company_id);

        $this->actingAs($staff)->postJson('/booking-form/parse', ['text' => self::FORM])
            ->assertOk()
            ->assertJsonPath('customer.name', 'Ali Rekaan')
            ->assertJsonPath('items.1.description', 'Transport');

        $this->assertSame(0, Customer::count());
        $this->assertSame(0, Quotation::count());
    }

    public function test_draft_from_pasted_form_creates_the_new_customer_with_correct_totals(): void
    {
        $staff = $this->staff();
        $product = $this->photobooth($staff->company_id);
        $r = app(BookingFormParser::class)->parse(self::FORM, $staff->company_id);

        $this->actingAs($staff)->post('/quotations', [
            'customer_id' => null,
            'new_customer' => ['name' => $r['customer']['name'], 'phone' => $r['customer']['phone'], 'email' => ''],
            'event_date' => $r['event_date'], 'event_time' => $r['event_time'], 'duration' => $r['duration'],
            'venue' => $r['venue'], 'notes' => $r['notes'],
            'discount_type' => $r['discount_type'], 'discount_value' => $r['discount_value'],
            'items' => $r['items'],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $customer = Customer::sole();
        $this->assertSame('Ali Rekaan', $customer->name);
        $this->assertSame($staff->company_id, $customer->company_id);

        $q = Quotation::sole();
        $this->assertSame($customer->id, $q->customer_id);
        $this->assertSame(170000, $q->subtotal_sen);  // 1,500 + 200
        $this->assertSame(4000, $q->discount_sen);     // RM40 off
        $this->assertSame(166000, $q->total_sen);      // RM1,660.00
        $this->assertSame($product->id, $q->items->first()->product_id);
    }

    public function test_draft_needs_a_customer_one_way_or_another(): void
    {
        $staff = $this->staff();

        $this->actingAs($staff)->post('/quotations', $this->draftPayload($this->customerFor($staff), ['customer_id' => null]))
            ->assertSessionHasErrors('customer_id');
    }
}
