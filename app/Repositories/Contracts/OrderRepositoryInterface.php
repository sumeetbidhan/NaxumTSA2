<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface OrderRepositoryInterface
{
    /**
     * Get paginated orders with purchaser and referrer information
     *
     * @param array $filters
     * @param int $perPage
     * @return LengthAwarePaginator
     */
    public function getOrdersWithPurchaserAndReferrer(array $filters = [], int $perPage = 50): LengthAwarePaginator;

    /**
     * Get a single order by ID with purchaser and referrer information
     *
     * @param int $orderId
     * @return array|null
     */
    public function getOrderById(int $orderId): ?array;

    /**
     * Calculate total amount for an order
     *
     * @param int $orderId
     * @return float
     */
    public function getOrderTotal(int $orderId): float;

    /**
     * Batch calculate order totals for multiple orders
     *
     * @param array $orderIds
     * @return array Associative array [order_id => total]
     */
    public function getOrderTotalsForOrders(array $orderIds): array;
}
