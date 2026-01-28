<?php

namespace App\Repositories\Contracts;

interface CommissionRepositoryInterface
{
    /**
     * Count referred distributors for a referrer at a specific date
     *
     * @param int $referrerId
     * @param string $asOfDate Date in Y-m-d format
     * @return int
     */
    public function countReferredDistributors(int $referrerId, string $asOfDate): int;

    /**
     * Batch count referred distributors for multiple referrers
     * Each referrer may have a different "as of" date
     *
     * @param array $referrerIds
     * @param array $dates Associative array [referrer_id => date]
     * @return array Associative array [referrer_id => count]
     */
    public function countReferredDistributorsForReferrers(array $referrerIds, array $dates): array;

    /**
     * Get referrer ID for a purchaser
     *
     * @param int $purchaserId
     * @return int|null
     */
    public function getReferrerForPurchaser(int $purchaserId): ?int;

    /**
     * Batch get referrers for multiple purchasers
     *
     * @param array $purchaserIds
     * @return array Associative array [purchaser_id => referrer_id]
     */
    public function getReferrersForPurchasers(array $purchaserIds): array;
}
