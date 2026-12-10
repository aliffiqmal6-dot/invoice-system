<?php

namespace Tests\Feature\Sales;

use App\Models\Customer;
use App\Models\User;
use Tests\TestCase;

abstract class SalesTestCase extends TestCase
{
    protected function customerFor(User $user, array $attributes = []): Customer
    {
        return Customer::factory()->create(['company_id' => $user->company_id, ...$attributes]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function draftPayload(Customer $customer, array $overrides = []): array
    {
        return array_merge([
            'customer_id' => $customer->id,
            'event_date' => '2026-12-20',
            'venue' => 'Dewan Ujian',
            'discount_type' => 'none',
            'discount_value' => '',
            'items' => [
                ['description' => 'Pakej 360 Booth · 4 jam', 'quantity' => '1', 'unit' => 'pakej', 'unit_price' => '2,200.00'],
                ['description' => 'Latar belakang custom', 'quantity' => '1', 'unit' => 'unit', 'unit_price' => '300'],
            ],
        ], $overrides);
    }
}
