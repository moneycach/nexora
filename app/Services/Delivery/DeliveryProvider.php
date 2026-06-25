<?php

namespace App\Services\Delivery;

interface DeliveryProvider
{
    /**
     * Authenticate with the delivery platform API.
     *
     * @return mixed
     */
    public function authenticate();

    /**
     * Fetch orders from the delivery platform.
     *
     * @return array
     */
    public function getOrders();

    /**
     * Update the status of an order on the delivery platform.
     *
     * @param string $orderId
     * @param string $status
     * @return mixed
     */
    public function updateOrderStatus($orderId, $status);
}
