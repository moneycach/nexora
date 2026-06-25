<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Models\DeliverySetting;
use App\Services\Delivery\IfoodService;
use App\Services\Delivery\ZeDeliveryService;
use App\Services\Delivery\DeliveryFactory;
use Illuminate\Support\Facades\Http;

class DeliveryServiceTest extends TestCase
{
    protected $settings;

    public function setUp(): void
    {
        parent::setUp();
        
        // Mock DeliverySetting
        $this->settings = new DeliverySetting([
            'business_id' => 1,
            'is_active' => true,
            'ifood_enabled' => true,
            'ze_delivery_enabled' => true,
            'ifood_credentials' => [
                'client_id' => 'test_client',
                'client_secret' => 'test_secret',
                'merchant_id' => 'test_merchant',
            ],
            'ze_delivery_credentials' => [
                'client_id' => 'test_ze_client',
                'client_secret' => 'test_ze_secret',
                'store_id' => 'test_store',
            ],
        ]);
    }

    /** @test */
    public function it_creates_correct_service_via_factory()
    {
        $ifood = DeliveryFactory::make('ifood', $this->settings);
        $this->assertInstanceOf(IfoodService::class, $ifood);

        $ze = DeliveryFactory::make('ze_delivery', $this->settings);
        $this->assertInstanceOf(ZeDeliveryService::class, $ze);
    }

    /** @test */
    public function ifood_authentication_success()
    {
        Http::fake([
            'merchant-api.ifood.com.br/authentication/*' => Http::response(['accessToken' => 'mock_token'], 200),
        ]);

        $service = new IfoodService($this->settings);
        $token = $service->authenticate();

        $this->assertEquals('mock_token', $token);
    }

    /** @test */
    public function ifood_get_orders_returns_array()
    {
        Http::fake([
            'merchant-api.ifood.com.br/authentication/*' => Http::response(['accessToken' => 'mock_token'], 200),
            'merchant-api.ifood.com.br/order/v1.0/events:polling' => Http::response([['id' => 'order_1']], 200),
        ]);

        $service = new IfoodService($this->settings);
        $orders = $service->getOrders();

        $this->assertIsArray($orders);
        $this->assertNotEmpty($orders);
        $this->assertEquals('order_1', $orders[0]['id']);
    }

    /** @test */
    public function ze_delivery_authentication_success()
    {
        Http::fake([
            'api.ze.delivery/auth/token' => Http::response(['access_token' => 'mock_ze_token'], 200),
        ]);

        $service = new ZeDeliveryService($this->settings);
        $token = $service->authenticate();

        $this->assertEquals('mock_ze_token', $token);
    }

    /** @test */
    public function ze_delivery_get_orders_returns_array()
    {
        Http::fake([
            'api.ze.delivery/auth/token' => Http::response(['access_token' => 'mock_ze_token'], 200),
            'api.ze.delivery/stores/*/orders/polling' => Http::response([['id' => 'ze_order_1']], 200),
        ]);

        $service = new ZeDeliveryService($this->settings);
        $orders = $service->getOrders();

        $this->assertIsArray($orders);
        $this->assertNotEmpty($orders);
        $this->assertEquals('ze_order_1', $orders[0]['id']);
    }
}
