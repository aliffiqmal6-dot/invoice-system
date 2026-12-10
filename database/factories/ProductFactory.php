<?php

namespace Database\Factories;

use App\Models\Company;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'company_id' => Company::factory(),
            'sku' => 'PKG-'.fake()->unique()->numberBetween(100, 99999),
            'name' => 'Pakej Ujian',
            'description' => null,
            'category' => 'photobooth',
            'unit' => 'pakej',
            'unit_price_sen' => 150000,
            'is_active' => true,
        ];
    }
}
