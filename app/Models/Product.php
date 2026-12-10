<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use BelongsToCompany, HasFactory;

    public const CATEGORIES = ['photobooth', 'booth_360', 'ai_booth', 'addon', 'other'];

    protected $fillable = ['sku', 'name', 'description', 'category', 'unit', 'unit_price_sen', 'is_active'];

    protected $attributes = ['is_active' => true, 'unit' => 'package'];

    protected function casts(): array
    {
        return ['unit_price_sen' => 'integer', 'is_active' => 'boolean'];
    }
}
