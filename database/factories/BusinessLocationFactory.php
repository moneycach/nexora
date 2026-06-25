<?php

namespace Database\Factories;

use App\Models\BusinessLocation;
use Illuminate\Database\Eloquent\Factories\Factory;

class BusinessLocationFactory extends Factory
{
    protected $model = BusinessLocation::class;

    public function definition()
    {
        return [
            'business_id' => 1,
            'name' => $this->faker->city(),
            'location_id' => $this->faker->unique()->word(),
        ];
    }
}
