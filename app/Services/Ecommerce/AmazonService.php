<?php

namespace App\Services\Ecommerce;

use Illuminate\Support\Facades\Log;

class AmazonService implements EcommerceProvider
{
    protected $sellerId;
    protected $accessKey;
    protected $secretKey;
    protected $region;

    public function __construct($config)
    {
        $this->sellerId = $config['seller_id'] ?? null;
        $this->accessKey = $config['access_key'] ?? null;
        $this->secretKey = $config['secret_key'] ?? null;
        $this->region = $config['region'] ?? 'us-east-1';
    }

    public function authenticate()
    {
        Log::info("Authenticating with Amazon SP-API for Seller ID: {$this->sellerId}");
        
        if (empty($this->accessKey) || empty($this->secretKey)) {
            Log::error("Amazon credentials missing.");
            return false;
        }

        return true;
    }

    public function getOrders($params = [])
    {
        if (!$this->authenticate()) {
            return [];
        }

        Log::info("Fetching orders from Amazon");
        // Mock response
        return [
            [
                'id' => 'AMZ-111-222-333',
                'platform' => 'amazon',
                'total' => 250.00,
                'status' => 'Shipped',
                'items' => [
                    ['name' => 'Produto Amazon Exemplo', 'quantity' => 1, 'price' => 250.00]
                ]
            ]
        ];
    }

    public function getOrderStatus($orderId)
    {
        if (!$this->authenticate()) {
            return null;
        }
        
        Log::info("Getting status for Amazon order: {$orderId}");
        return 'Shipped';
    }

    public function updateOrderStatus($orderId, $status, $data = [])
    {
        if (!$this->authenticate()) {
            return false;
        }

        Log::info("Updating Amazon order {$orderId} to status {$status}");
        return true;
    }
}
