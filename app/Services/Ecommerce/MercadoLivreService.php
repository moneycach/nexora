<?php

namespace App\Services\Ecommerce;

use Illuminate\Support\Facades\Log;

class MercadoLivreService implements EcommerceProvider
{
    protected $clientId;
    protected $clientSecret;
    protected $accessToken;

    public function __construct($config)
    {
        $this->clientId = $config['client_id'] ?? null;
        $this->clientSecret = $config['client_secret'] ?? null;
        // In a real implementation, we would handle token refresh via DB storage
    }

    public function authenticate()
    {
        // Mock authentication for Mercado Livre
        Log::info("Authenticating with Mercado Livre for Client ID: {$this->clientId}");
        
        if (empty($this->clientId) || empty($this->clientSecret)) {
            Log::error("Mercado Livre credentials missing.");
            return false;
        }

        // Simulating OAuth flow
        $this->accessToken = "mock_ml_access_token_" . uniqid();
        return true;
    }

    public function getOrders($params = [])
    {
        if (!$this->authenticate()) {
            return [];
        }

        Log::info("Fetching orders from Mercado Livre");
        // Mock response
        return [
            [
                'id' => 'ML-123456',
                'platform' => 'mercadolivre',
                'total' => 150.00,
                'status' => 'paid',
                'items' => [
                    ['name' => 'Produto ML Exemplo', 'quantity' => 1, 'price' => 150.00]
                ]
            ]
        ];
    }

    public function getOrderStatus($orderId)
    {
        if (!$this->authenticate()) {
            return null;
        }
        
        Log::info("Getting status for Mercado Livre order: {$orderId}");
        return 'paid';
    }

    public function updateOrderStatus($orderId, $status, $data = [])
    {
        if (!$this->authenticate()) {
            return false;
        }

        Log::info("Updating Mercado Livre order {$orderId} to status {$status}");
        return true;
    }
}
