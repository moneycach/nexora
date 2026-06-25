<?php

namespace Modules\Superadmin\Tests\Feature;

use Tests\TestCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\WithFaker;
use Illuminate\Database\Eloquent\Model;
use Mockery;
use App\Models\User;
use App\Models\System;
use Modules\Superadmin\Entities\Package;
use Modules\Superadmin\Entities\Subscription;
use Srmklive\PayPal\Services\PayPal as PayPalClient;
use Spatie\Permission\Models\Permission;

class SubscriptionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Model::unguard();
        
        // Seed Currency
        $currency = \App\Models\Currency::create([
            'country' => 'United States',
            'currency' => 'US Dollar',
            'code' => 'USD',
            'symbol' => '$',
            'thousand_separator' => ',',
            'decimal_separator' => '.',
        ]);

        // Seed System currency id
        System::updateOrCreate(
            ['key' => 'app_currency_id'],
            ['value' => $currency->id]
        );

        // Create permissions
        Permission::create(['name' => 'superadmin.access_package_subscriptions']);
        Permission::create(['name' => 'superadmin']);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    /** @test */
    public function it_successfully_confirms_paypal_payment()
    {
        // Arrange
        $this->withoutExceptionHandling();
        
        // Create user with permissions
        $user = User::factory()->create();
        $user->givePermissionTo('superadmin.access_package_subscriptions');
        
        // Create Business
        $business = \App\Models\Business::create([
            'name' => 'Test Business',
            'currency_id' => 1, // Created in setUp
            'owner_id' => $user->id,
            'tax_number_1' => '123456789',
            'tax_label_1' => 'Tax',
            'start_date' => now(),
            'time_zone' => 'UTC',
            'certificado' => '', // Required binary
            'stop_selling_before' => 0,
            'weighing_scale_setting' => [],
        ]);

        // Create a package
        $package = Package::create([
            'name' => 'Test Package',
            'description' => 'Test Description',
            'location_count' => 1,
            'user_count' => 1,
            'product_count' => 1,
            'invoice_count' => 1,
            'price' => 10.00,
            'sort_order' => 1,
            'is_active' => 1,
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

        // Mock PayPalClient
        $this->mock(PayPalClient::class, function ($mock) {
            $mock->shouldReceive('setApiCredentials')->once();
            $mock->shouldReceive('getAccessToken')->once();
            $mock->shouldReceive('capturePaymentOrder')
                ->with('test_token')
                ->once()
                ->andReturn(['status' => 'COMPLETED', 'id' => 'PAYID-12345']);
        });

        // Simulate session data required by controller
        session([
            'user.business_id' => $business->id,
            'business.name' => $business->name,
            'user.id' => $user->id
        ]);

        // Act
        $url = route('subscription-confirm', [$package->id]) . '?gateway=paypal&token=test_token';
        
        $response = $this->actingAs($user)
             ->get($url);

        // Assert
        $response->assertRedirect();
        $this->assertEquals([
            'success' => 1,
            'msg' => __('lang_v1.success')
        ], $response->getSession()->get('status'));
        
        // Verify subscription was created
        $this->assertDatabaseHas('subscriptions', [
            'package_id' => $package->id,
            'paid_via' => 'paypal',
            'payment_transaction_id' => 'PAYID-12345',
            'status' => 'approved' // Assuming default status
        ]);
    }

    /** @test */
    public function it_fails_paypal_payment_when_token_is_missing()
    {
        // Arrange
        $user = User::factory()->create();
        $user->givePermissionTo('superadmin.access_package_subscriptions');
        
        $package = Package::create([
            'name' => 'Test Package',
            'description' => 'Test Description',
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

        // Mock PayPalClient
        $this->mock(PayPalClient::class, function ($mock) {
            $mock->shouldReceive('setApiCredentials')->once();
            $mock->shouldReceive('getAccessToken')->once();
            // capturePaymentOrder should NOT be called
            $mock->shouldReceive('capturePaymentOrder')->never();
        });

        session([
            'user.business_id' => 1,
            'business.name' => 'Test Business',
            'user.id' => $user->id
        ]);

        // Act
        // Missing token
        $response = $this->actingAs($user)
             ->get(action('\Modules\Superadmin\Http\Controllers\SubscriptionController@confirm', [$package->id]) . '?gateway=paypal');

        // Assert
        // Should redirect back or to index with error
        $response->assertRedirect();
        // Check session for error message
        $response->assertSessionHas('status');
        $status = session('status');
        $this->assertEquals(0, $status['success']);
        // The error message from my code: 'Something went wrong with paypal transaction'
        $this->assertStringContainsString('Something went wrong with paypal transaction', $status['msg']);
    }

    /** 
     * @test 
     * @runInSeparateProcess
     * @preserveGlobalState disabled
     */
    public function it_successfully_confirms_stripe_payment()
    {
        // Arrange
        $this->withoutExceptionHandling();
        
        // Create user with permissions
        $user = User::factory()->create();
        $user->givePermissionTo('superadmin.access_package_subscriptions');
        
        // Create Business
        $business = \App\Models\Business::create([
            'name' => 'Test Business',
            'currency_id' => 1, // Created in setUp
            'owner_id' => $user->id,
            'tax_number_1' => '123456789',
            'tax_label_1' => 'Tax',
            'start_date' => now(),
            'time_zone' => 'UTC',
            'certificado' => '', // Required binary
            'stop_selling_before' => 0,
            'weighing_scale_setting' => [],
        ]);

        // Create a package
        $package = Package::create([
            'name' => 'Test Package Stripe',
            'description' => 'Test Description',
            'location_count' => 1,
            'user_count' => 1,
            'product_count' => 1,
            'invoice_count' => 1,
            'price' => 20.00,
            'sort_order' => 1,
            'is_active' => 1,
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

        // Mock Stripe Session using alias
        // Note: alias mocks are global and tricky. 
        // We use @runInSeparateProcess to isolate this test.
        $sessionMock = Mockery::mock('alias:\Stripe\Checkout\Session');
        $sessionMock->shouldReceive('retrieve')
            ->with('sess_12345')
            ->andReturn((object) [
                'payment_status' => 'paid',
                'payment_intent' => 'pi_123456789'
            ]);

        // Simulate session data required by controller
        session([
            'user.business_id' => $business->id,
            'business.name' => $business->name,
            'user.id' => $user->id
        ]);

        // Act
        $url = route('subscription-confirm', [$package->id]) . '?gateway=stripe&session_id=sess_12345';
        
        $response = $this->actingAs($user)
             ->get($url);

        // Assert
        $response->assertRedirect();
        $this->assertEquals([
            'success' => 1,
            'msg' => __('lang_v1.success')
        ], $response->getSession()->get('status'));
        
        // Verify subscription was created
        $this->assertDatabaseHas('subscriptions', [
            'package_id' => $package->id,
            'paid_via' => 'stripe',
            'payment_transaction_id' => 'pi_123456789',
            'status' => 'approved' 
        ]);
    }
}
