<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Test data only. Never real customer data.
 *
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'type' => 'person',
            'name' => 'Pelanggan Ujian '.fake()->unique()->numberBetween(1, 99999),
            'contact_person' => null,
            'registration_no' => null,
            'tin' => null,
            'sst_registration_no' => null,
            'email' => fake()->unique()->safeEmail(),
            'phone' => '012-0000000',
            'address_line1' => null,
            'address_line2' => null,
            'postcode' => null,
            'city' => null,
            'state' => null,
            'notes' => null,
            'is_active' => true,
        ];
    }
}
