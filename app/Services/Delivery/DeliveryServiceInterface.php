<?php

namespace App\Services\Delivery;

interface DeliveryServiceInterface
{
    /**
     * Authenticate with the delivery platform.
     *
     * @return bool
     */
    public function authenticate();

    /**
     * Get the menu from the delivery platform.
     *
     * @return array
     */
    public function getMenu();

    /**
     * Get new orders from the delivery platform.
     *
     * @return array
     */
    public function getOrders();

    /**
     * Update the status of an order.
     *
     * @param string $orderId
     * @param string $status
     * @return bool
     */
    public function updateOrderStatus($orderId, $status);
}
