<?php

namespace Modules\Superadmin\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\User;
use Modules\Superadmin\Entities\Subscription;
use Modules\Superadmin\Entities\Package;
use Spatie\Permission\Models\Permission;
use App\Models\System;
use Illuminate\Support\Facades\Config;

class SuperadminSubscriptionsControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Illuminate\Database\Eloquent\Model::unguard();
        
        // Setup Currency and Permissions as usual
        $currency = \App\Models\Currency::create([
            'country' => 'United States',
            'currency' => 'US Dollar',
            'code' => 'USD',
            'symbol' => '$',
            'thousand_separator' => ',',
            'decimal_separator' => '.',
        ]);
        System::updateOrCreate(['key' => 'app_currency_id'], ['value' => $currency->id]);
        
        Permission::create(['name' => 'superadmin']);
    }

    /** @test */
    public function it_lists_subscriptions_via_datatables()
    {
        $this->withoutExceptionHandling();
        
        $user = User::factory()->create(['username' => 'superadmin']);
        $user->givePermissionTo('superadmin');
        Config::set('constants.administrator_usernames', 'superadmin');

        $business = \App\Models\Business::create([
            'name' => 'Test Business',
            'currency_id' => 1,
            'owner_id' => $user->id,
            'tax_number_1' => '123',
            'tax_label_1' => 'Tax',
            'start_date' => now(),
            'time_zone' => 'UTC',
            'certificado' => '',
            'stop_selling_before' => 0,
            'weighing_scale_setting' => [],
        ]);

        $package = Package::create([
            'name' => 'Test Package',
            'description' => 'Desc',
            'location_count' => 1,
            'user_count' => 1,
            'product_count' => 1,
            'invoice_count' => 1,
            'price' => 10.00,
            'is_active' => 1,
            'sort_order' => 1,
            'is_private' => 0,
            'is_one_time' => 0,
            'is_visible' => 1,
            'enabled_modules' => '[]',
            'custom_permissions' => [],
            'interval' => 'months',
            'interval_count' => 1,
            'trial_days' => 0,
            'created_by' => $user->id
        ]);

        Subscription::create([
            'business_id' => $business->id,
            'package_id' => $package->id,
            'start_date' => now(),
            'end_date' => now()->addMonth(),
            'trial_end_date' => null,
            'package_price' => 10.00,
            'package_details' => [],
            'created_id' => $user->id,
            'paid_via' => 'offline',
            'payment_transaction_id' => '123',
            'status' => 'approved'
        ]);

        $response = $this->actingAs($user)
            ->getJson(action('\Modules\Superadmin\Http\Controllers\SuperadminSubscriptionsController@index'), ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(200);
        $response->assertJsonStructure([
            'draw',
            'recordsTotal',
            'recordsFiltered',
            'data'
        ]);

        $data = $response->json('data');
        $this->assertCount(1, $data);
        $this->assertEquals('Test Business', $data[0][0]);
        $this->assertEquals('Test Package', $data[0][1]);
    }
}
