<?php

namespace Modules\Superadmin\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use App\Models\User;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Models\System;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;

class BusinessControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        
        if (DB::connection()->getDriverName() == 'sqlite') {
            DB::connection()->getPdo()->sqliteCreateFunction('CONCAT', function (...$args) {
                return implode('', $args);
            });
        }

        \Illuminate\Database\Eloquent\Model::unguard();
        
        // Setup Currency and Permissions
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
        Permission::create(['name' => 'user.update']);
    }

    /** @test */
    public function it_lists_business_users_via_datatables()
    {
        $this->withoutExceptionHandling();
        
        // Superadmin User
        $user = User::factory()->create(['username' => 'superadmin']);
        $user->givePermissionTo('superadmin');
        Config::set('constants.administrator_usernames', 'superadmin');

        // Business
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

        // Another User in Business
        $otherUser = User::factory()->create([
            'business_id' => $business->id,
            'username' => 'other_user',
            'first_name' => 'John',
            'last_name' => 'Doe',
            'surname' => 'Mr.',
            'email' => 'john@example.com',
            'is_cmmsn_agnt' => 0
        ]);

        // Create role for business
        $role = Role::create(['name' => 'Admin#' . $business->id, 'guard_name' => 'web', 'business_id' => $business->id]);
        $otherUser->assignRole($role);

        $response = $this->actingAs($user)
            ->getJson(action('\Modules\Superadmin\Http\Controllers\BusinessController@usersList', [$business->id]), ['X-Requested-With' => 'XMLHttpRequest']);

        $response->assertStatus(200);
        
        $data = $response->json('data');
        $this->assertCount(1, $data);
        // data[0] is array of columns: 
        // 0: username
        // 1: full_name (John Doe)
        // 2: email
        // 3: role (Admin)
        // 4: action
        
        // Note: Datatables returns indexed array based on columns selected in controller query + addColumn order
        // Controller query: id, username, full_name, email
        // addColumn: role, action
        // removeColumn: id
        // So expected order: username, full_name, email, role, action
        
        $this->assertEquals('other_user', $data[0]['username']);
        $this->assertEquals('Mr. John Doe', $data[0]['full_name']);
        $this->assertEquals('john@example.com', $data[0]['email']);
        $this->assertEquals('Admin', $data[0]['role']);
    }
}
