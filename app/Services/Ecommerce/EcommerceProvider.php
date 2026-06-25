<?php

namespace App\Services\Ecommerce;

interface EcommerceProvider
{
    /**
     * Authenticate with the platform API.
     *
     * @return bool
     */
    public function authenticate();

    /**
     * Fetch orders from the platform.
     *
     * @param array $params
     * @return array
     */
    public function getOrders($params = []);

    /**
     * Get the status of a specific order.
     *
     * @param string $orderId
     * @return string
     */
    public function getOrderStatus($orderId);

    /**
     * Update the status of an order on the platform.
     *
     * @param string $orderId
     * @param string $status
     * @param array $data
     * @return bool
     */
    public function updateOrderStatus($orderId, $status, $data = []);
}
