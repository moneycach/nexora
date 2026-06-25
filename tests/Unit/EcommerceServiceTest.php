<?php

namespace Tests\Unit;

use Tests\TestCase;
use App\Services\Ecommerce\MercadoLivreService;
use App\Services\Ecommerce\ShopeeService;
use App\Services\Ecommerce\AmazonService;

class EcommerceServiceTest extends TestCase
{
    /**
     * Test Mercado Livre Service instantiation and mock data.
     *
     * @return void
     */
    public function testMercadoLivreService()
    {
        $config = [
            'client_id' => 'test_client_id',
            'client_secret' => 'test_client_secret',
        ];

        $service = new MercadoLivreService($config);
        
        // Test Authentication
        $this->assertTrue($service->authenticate());

        // Test Get Orders
        $orders = $service->getOrders();
        $this->assertIsArray($orders);
        $this->assertNotEmpty($orders);
        $this->assertEquals('mercadolivre', $orders[0]['platform']);

        // Test Get Order Status
        $status = $service->getOrderStatus('ML-123456');
        $this->assertEquals('paid', $status);
    }

    /**
     * Test Shopee Service instantiation and mock data.
     *
     * @return void
     */
    public function testShopeeService()
    {
        $config = [
            'partner_id' => 'test_partner_id',
            'partner_key' => 'test_partner_key',
            'shop_id' => 'test_shop_id',
        ];

        $service = new ShopeeService($config);
        
        // Test Authentication
        $this->assertTrue($service->authenticate());

        // Test Get Orders
        $orders = $service->getOrders();
        $this->assertIsArray($orders);
        $this->assertNotEmpty($orders);
        $this->assertEquals('shopee', $orders[0]['platform']);
    }

    /**
     * Test Amazon Service instantiation and mock data.
     *
     * @return void
     */
    public function testAmazonService()
    {
        $config = [
            'seller_id' => 'test_seller_id',
            'access_key' => 'test_access_key',
            'secret_key' => 'test_secret_key',
            'region' => 'us-east-1',
        ];

        $service = new AmazonService($config);
        
        // Test Authentication
        $this->assertTrue($service->authenticate());

        // Test Get Orders
        $orders = $service->getOrders();
        $this->assertIsArray($orders);
        $this->assertNotEmpty($orders);
        $this->assertEquals('amazon', $orders[0]['platform']);
    }
}
