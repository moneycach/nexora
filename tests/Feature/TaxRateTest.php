<?php

namespace Tests\Feature;

use Tests\TestCase;
use Illuminate\Support\Facades\Route;

class TaxRateTest extends TestCase
{
    public function test_tax_rates_route_configuration()
    {
        // Verify Routes exist
        // This ensures that the 'action()' helper in blade views will not fail with "Action not defined"
        $this->assertTrue(Route::has('tax-rates.index'), "Route 'tax-rates.index' is missing.");
        $this->assertTrue(Route::has('group-taxes.create'), "Route 'group-taxes.create' is missing.");
        $this->assertTrue(Route::has('group-taxes.store'), "Route 'group-taxes.store' is missing.");
    }
}
