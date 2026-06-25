<?php

namespace App\Services\Delivery;

use App\Models\DeliverySetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class ZeDeliveryService implements DeliveryProvider
{
    protected $settings;
    protected $baseUrl = 'https://api.ze.delivery'; // Base URL for Zé Delivery API
    protected $authUrl = 'https://api.ze.delivery/auth/token';

    public function __construct(DeliverySetting $settings)
    {
        $this->settings = $settings;
    }

    /**
     * Authenticate with the Zé Delivery API.
     *
     * @return string|null Access Token
     */
    public function authenticate()
    {
        if (empty($this->settings->ze_delivery_credentials['client_id']) || empty($this->settings->ze_delivery_credentials['client_secret'])) {
            Log::error('Zé Delivery credentials missing for Business ID: ' . $this->settings->business_id);
            return null;
        }

        try {
             // Mock authentication for Zé Delivery as spec might differ
            $response = Http::post($this->authUrl, [
                'client_id' => $this->settings->ze_delivery_credentials['client_id'],
                'client_secret' => $this->settings->ze_delivery_credentials['client_secret'],
                'grant_type' => 'client_credentials'
            ]);

            if ($response->successful()) {
                return $response->json()['access_token'];
            }

            Log::error('Zé Delivery Authentication Failed: ' . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error('Zé Delivery Authentication Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch orders from Zé Delivery.
     *
     * @return array
     */
    public function getOrders()
    {
        $token = $this->authenticate();
        if (!$token) {
            return [];
        }

        try {
            $storeId = $this->settings->ze_delivery_credentials['store_id'] ?? '';
            $response = Http::withToken($token)
                ->get($this->baseUrl . "/stores/{$storeId}/orders/polling");

            if ($response->successful()) {
                return $response->json();
            }

            return [];
        } catch (\Exception $e) {
            Log::error('Zé Delivery Get Orders Exception: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Update order status.
     *
     * @param string $orderId
     * @param string $status
     * @return bool
     */
    public function updateOrderStatus($orderId, $status)
    {
        $token = $this->authenticate();
        if (!$token) {
            return false;
        }

        try {
            // Zé Delivery might have different status update endpoints
             $response = Http::withToken($token)
                ->put($this->baseUrl . "/orders/{$orderId}/status", [
                    'status' => $status
                ]);

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('Zé Delivery Update Order Status Exception: ' . $e->getMessage());
            return false;
        }
    }
}
