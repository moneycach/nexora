<?php

namespace App\Services\Delivery;

use App\Models\DeliverySetting;

class DeliveryFactory
{
    /**
     * Create a delivery service instance based on the provider name.
     *
     * @param string $provider 'ifood' or 'ze_delivery'
     * @param DeliverySetting $settings
     * @return DeliveryProvider
     * @throws \Exception
     */
    public static function make($provider, DeliverySetting $settings)
    {
        switch ($provider) {
            case 'ifood':
                return new IfoodService($settings);
            case 'ze_delivery':
                return new ZeDeliveryService($settings);
            default:
                throw new \Exception("Invalid delivery provider: $provider");
        }
    }
}
