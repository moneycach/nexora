<?php

namespace Database\Factories;

use App\Models\Business;
use Illuminate\Database\Eloquent\Factories\Factory;

class BusinessFactory extends Factory
{
    protected $model = Business::class;

    public function definition()
    {
        return [
            'name' => $this->faker->company(),
            'currency_id' => 1,
            'start_date' => now(),
            'time_zone' => 'America/Sao_Paulo',
            'tax_number_1' => $this->faker->numerify('##############'),
            'tax_label_1' => 'CNPJ',
            'owner_id' => 1,
            'default_profit_percent' => 25,
            'fy_start_month' => 1,
            'accounting_method' => 'fifo',
            'is_active' => 1,
            'certificado' => '',
            'razao_social' => $this->faker->company(),
            'cnpj' => $this->faker->numerify('##############'),
        ];
    }
}
