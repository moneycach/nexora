<?php

namespace Database\Factories;

use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition()
    {
        return [
            'name' => $this->faker->word(),
            'business_id' => 1,
            'unit_id' => 1,
            'sku' => $this->faker->unique()->ean13(),
        ];
    }
}
