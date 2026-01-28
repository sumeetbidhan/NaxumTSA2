<?php

namespace App\Services;

use App\Repositories\Contracts\CommissionRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

/**
 * Commission Service
 * 
 * Handles all business logic related to commission calculations for Task 1.
 * This service orchestrates data retrieval from repositories and applies
 * commission calculation rules.
 */
class CommissionService
{
    /**
     * Commission percentage tiers based on referred distributor count
     * 
     * @var array<int, float>
     */
    private const COMMISSION_TIERS = [
        4 => 0.05,   // 0-4 distributors → 5%
        10 => 0.10,  // 5-10 distributors → 10%
        20 => 0.15,  // 11-20 distributors → 15%
        29 => 0.20,  // 21-29 distributors → 20%
        30 => 0.30,  // 30+ distributors → 30%
    ];

    public function __construct(
        private OrderRepositoryInterface $orderRepository,
        private UserRepositoryInterface $userRepository,
        private CommissionRepositoryInterface $commissionRepository
    ) {}

    /**
     * Get commission report with calculated commission data
     * 
     * @param array $filters Filter criteria for orders
     * @param int $perPage Number of items per page
     * @return LengthAwarePaginator Paginated commission report data
     */
    public function getCommissionReport(array $filters = [], int $perPage = 50): LengthAwarePaginator
    {
        // Get orders with purchaser and referrer information
        $orders = $this->orderRepository->getOrdersWithPurchaserAndReferrer($filters, $perPage);

        if ($orders->isEmpty()) {
            return $orders;
        }

        // Extract order IDs for batch operations
        $orderIds = $orders->getCollection()->map(function ($order) {
            return is_array($order) ? $order['id'] : $order->id;
        })->toArray();
        $purchaserIds = $orders->getCollection()->map(function ($order) {
            return is_array($order) ? $order['purchaser_id'] : $order->purchaser_id;
        })->unique()->toArray();

        // Batch fetch data to prevent N+1 queries
        $orderTotals = $this->orderRepository->getOrderTotalsForOrders($orderIds);
        $purchaserCategories = $this->getPurchaserCategories($purchaserIds);
        $referrerData = $this->getReferrerDataForOrders($orders);

        // Calculate commission for each order
        $orders->getCollection()->transform(function ($order) use ($orderTotals, $purchaserCategories, $referrerData) {
            // Convert model to array if needed
            $orderArray = is_array($order) ? $order : $order->toArray();
            return $this->calculateCommissionForOrder(
                $orderArray,
                $orderTotals[$orderArray['id']] ?? 0.0,
                $purchaserCategories[$orderArray['purchaser_id']] ?? [],
                $referrerData
            );
        });

        return $orders;
    }

    /**
     * Calculate commission for a single order
     * 
     * @param array $order Order data with purchaser and referrer info
     * @param float $orderTotal Total amount of the order
     * @param array $purchaserCategories Categories for the purchaser
     * @param array $referrerData Pre-calculated referrer data (distributor counts, etc.)
     * @return array Order data with commission calculations
     */
    private function calculateCommissionForOrder(
        array $order,
        float $orderTotal,
        array $purchaserCategories,
        array $referrerData
    ): array {
        // Initialize commission fields
        $order['order_total'] = $orderTotal;
        $order['referred_distributors'] = 0;
        $order['commission_percentage'] = 0.0;
        $order['commission_amount'] = 0.0;

        // Rule 1: Commission = 0 if Purchaser is NOT a Customer
        if (!in_array(2, $purchaserCategories)) {
            return $order;
        }

        // Rule 2: Commission = 0 if no referrer exists
        $referrerId = $order['referrer_id'] ?? null;
        if ($referrerId === null) {
            return $order;
        }

        // Rule 3: Commission = 0 if Referrer is NOT a Distributor
        if (!isset($referrerData['distributors'][$referrerId])) {
            return $order;
        }

        // Get referred distributor count at order date
        $referredDistributorsCount = $referrerData['distributor_counts'][$referrerId] ?? 0;

        // Determine commission percentage based on tier
        $commissionPercentage = $this->getCommissionPercentage($referredDistributorsCount);

        // Calculate commission amount
        $commissionAmount = $orderTotal * $commissionPercentage;

        // Add commission data to order
        $order['referred_distributors'] = $referredDistributorsCount;
        $order['commission_percentage'] = $commissionPercentage;
        $order['commission_amount'] = round($commissionAmount, 2);

        return $order;
    }

    /**
     * Get commission percentage based on referred distributor count
     * 
     * @param int $referredDistributorsCount Number of referred distributors
     * @return float Commission percentage as decimal (e.g., 0.05 for 5%)
     */
    private function getCommissionPercentage(int $referredDistributorsCount): float
    {
        // Commission tiers:
        // 0-4 → 5%
        // 5-10 → 10%
        // 11-20 → 15%
        // 21-29 → 20%
        // 30+ → 30%

        if ($referredDistributorsCount <= 4) {
            return self::COMMISSION_TIERS[4];
        }

        if ($referredDistributorsCount <= 10) {
            return self::COMMISSION_TIERS[10];
        }

        if ($referredDistributorsCount <= 20) {
            return self::COMMISSION_TIERS[20];
        }

        if ($referredDistributorsCount <= 29) {
            return self::COMMISSION_TIERS[29];
        }

        // 30 or more
        return self::COMMISSION_TIERS[30];
    }

    /**
     * Batch get purchaser categories to prevent N+1 queries
     * 
     * @param array $purchaserIds Array of purchaser user IDs
     * @return array Associative array [purchaser_id => [category_ids]]
     */
    private function getPurchaserCategories(array $purchaserIds): array
    {
        $categories = [];

        foreach ($purchaserIds as $purchaserId) {
            $categories[$purchaserId] = $this->userRepository->getUserCategories($purchaserId);
        }

        return $categories;
    }

    /**
     * Get referrer data for orders (distributor status and counts)
     * 
     * @param LengthAwarePaginator $orders Paginated orders
     * @return array Contains 'distributors' and 'distributor_counts' arrays
     */
    private function getReferrerDataForOrders(LengthAwarePaginator $orders): array
    {
        // Extract unique referrer IDs and their corresponding order dates
        $referrerDates = [];
        $referrerIds = [];

        foreach ($orders as $order) {
            $orderArray = is_array($order) ? $order : $order->toArray();
            $referrerId = $orderArray['referrer_id'] ?? null;
            if ($referrerId === null) {
                continue;
            }

            $referrerIds[] = $referrerId;
            $referrerDates[$referrerId] = $orderArray['order_date'];
        }

        $referrerIds = array_unique($referrerIds);

        if (empty($referrerIds)) {
            return [
                'distributors' => [],
                'distributor_counts' => [],
            ];
        }

        // Batch check which referrers are distributors
        $distributors = [];
        foreach ($referrerIds as $referrerId) {
            if ($this->userRepository->isDistributor($referrerId)) {
                $distributors[$referrerId] = true;
            }
        }

        // Batch count referred distributors for each referrer at their order dates
        $distributorCounts = $this->commissionRepository->countReferredDistributorsForReferrers(
            $referrerIds,
            $referrerDates
        );

        return [
            'distributors' => $distributors,
            'distributor_counts' => $distributorCounts,
        ];
    }

    /**
     * Calculate commission for a single order by ID
     * 
     * Useful for testing or single order calculations
     * 
     * @param int $orderId Order ID
     * @return array|null Order data with commission calculations or null if not found
     */
    public function calculateCommissionForOrderById(int $orderId): ?array
    {
        $order = $this->orderRepository->getOrderById($orderId);

        if ($order === null) {
            return null;
        }

        $orderTotal = $this->orderRepository->getOrderTotal($orderId);
        $purchaserCategories = $this->userRepository->getUserCategories($order['purchaser_id']);

        // Get referrer data
        $referrerId = $order['referrer_id'] ?? null;
        $referrerData = [
            'distributors' => [],
            'distributor_counts' => [],
        ];

        if ($referrerId !== null) {
            if ($this->userRepository->isDistributor($referrerId)) {
                $referrerData['distributors'][$referrerId] = true;
                $referrerData['distributor_counts'][$referrerId] = $this->commissionRepository->countReferredDistributors(
                    $referrerId,
                    $order['order_date']
                );
            }
        }

        return $this->calculateCommissionForOrder(
            $order,
            $orderTotal,
            $purchaserCategories,
            $referrerData
        );
    }

    /**
     * Get commission percentage tiers (for display purposes)
     * 
     * @return array Commission tier information
     */
    public static function getCommissionTiers(): array
    {
        return [
            ['min' => 0, 'max' => 4, 'percentage' => 5],
            ['min' => 5, 'max' => 10, 'percentage' => 10],
            ['min' => 11, 'max' => 20, 'percentage' => 15],
            ['min' => 21, 'max' => 29, 'percentage' => 20],
            ['min' => 30, 'max' => null, 'percentage' => 30],
        ];
    }
}
