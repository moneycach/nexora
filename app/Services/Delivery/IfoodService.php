<?php

namespace App\Services\Delivery;

use App\Models\DeliverySetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class IfoodService implements DeliveryProvider
{
    protected $settings;
    protected $baseUrl = 'https://merchant-api.ifood.com.br'; // Base URL for iFood API
    protected $authUrl = 'https://merchant-api.ifood.com.br/authentication/v1.0/oauth/token';

    public function __construct(DeliverySetting $settings)
    {
        $this->settings = $settings;
    }

    /**
     * Authenticate with the iFood API using OAuth.
     *
     * @return string|null Access Token
     */
    public function authenticate()
    {
        if (empty($this->settings->ifood_credentials['client_id']) || empty($this->settings->ifood_credentials['client_secret'])) {
            Log::error('iFood credentials missing for Business ID: ' . $this->settings->business_id);
            return null;
        }

        try {
            $response = Http::asForm()->post($this->authUrl, [
                'grantType' => 'client_credentials',
                'clientId' => $this->settings->ifood_credentials['client_id'],
                'clientSecret' => $this->settings->ifood_credentials['client_secret'],
            ]);

            if ($response->successful()) {
                return $response->json()['accessToken'];
            }

            Log::error('iFood Authentication Failed: ' . $response->body());
            return null;
        } catch (\Exception $e) {
            Log::error('iFood Authentication Exception: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Fetch open orders (polling).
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
            $response = Http::withToken($token)
                ->get($this->baseUrl . '/order/v1.0/events:polling');

            if ($response->successful()) {
                $events = $response->json();
                // Acknowledge events after processing (not implemented here for brevity)
                return $events;
            }

            return [];
        } catch (\Exception $e) {
            Log::error('iFood Get Orders Exception: ' . $e->getMessage());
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
        // Implementation for status update
        // iFood uses specific endpoints for confirm, dispatch, readyToPickup, etc.
        
        $token = $this->authenticate();
        if (!$token) {
            return false;
        }

        $endpoint = $this->mapStatusToEndpoint($status);
        if (!$endpoint) {
            return false;
        }

        try {
            $response = Http::withToken($token)
                ->post($this->baseUrl . "/order/v1.0/orders/{$orderId}/{$endpoint}");

            return $response->successful();
        } catch (\Exception $e) {
            Log::error('iFood Update Order Status Exception: ' . $e->getMessage());
            return false;
        }
    }

    protected function mapStatusToEndpoint($status)
    {
        $map = [
            'confirmed' => 'confirm',
            'dispatch' => 'dispatch',
            'ready' => 'readyToPickup',
            // ... other statuses
        ];

        return $map[$status] ?? null;
    }
}
