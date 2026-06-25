<?php

namespace App\Services\Ecommerce;

use Illuminate\Support\Facades\Log;

class ShopeeService implements EcommerceProvider
{
    protected $partnerId;
    protected $partnerKey;
    protected $shopId;

    public function __construct($config)
    {
        $this->partnerId = $config['partner_id'] ?? null;
        $this->partnerKey = $config['partner_key'] ?? null;
        $this->shopId = $config['shop_id'] ?? null;
    }

    public function authenticate()
    {
        Log::info("Authenticating with Shopee for Shop ID: {$this->shopId}");
        
        if (empty($this->partnerId) || empty($this->partnerKey)) {
            Log::error("Shopee credentials missing.");
            return false;
        }

        return true;
    }

    public function getOrders($params = [])
    {
        if (!$this->authenticate()) {
            return [];
        }

        Log::info("Fetching orders from Shopee");
        // Mock response
        return [
            [
                'id' => 'SHOPEE-987654',
                'platform' => 'shopee',
                'total' => 89.90,
                'status' => 'READY_TO_SHIP',
                'items' => [
                    ['name' => 'Produto Shopee Exemplo', 'quantity' => 2, 'price' => 44.95]
                ]
            ]
        ];
    }

    public function getOrderStatus($orderId)
    {
        if (!$this->authenticate()) {
            return null;
        }
        
        Log::info("Getting status for Shopee order: {$orderId}");
        return 'READY_TO_SHIP';
    }

    public function updateOrderStatus($orderId, $status, $data = [])
    {
        if (!$this->authenticate()) {
            return false;
        }

        Log::info("Updating Shopee order {$orderId} to status {$status}");
        return true;
    }
}
