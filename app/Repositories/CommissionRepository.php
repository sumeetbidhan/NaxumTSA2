<?php

namespace App\Repositories;

use App\Repositories\Contracts\CommissionRepositoryInterface;
use Illuminate\Support\Facades\DB;

class CommissionRepository implements CommissionRepositoryInterface
{
    public function countReferredDistributors(int $referrerId, string $asOfDate): int
    {
        $result = DB::table('users as u')
            ->join('user_category as uc', 'u.id', '=', 'uc.user_id')
            ->where('u.referred_by', $referrerId)
            ->where('u.enrolled_date', '<=', $asOfDate)
            ->where('uc.category_id', 1) // Distributor
            ->selectRaw('COUNT(DISTINCT u.id) as count')
            ->first();

        return (int) ($result->count ?? 0);
    }

    public function countReferredDistributorsForReferrers(array $referrerIds, array $dates): array
    {
        if (empty($referrerIds)) {
            return [];
        }

        $results = [];

        // Since each referrer may have a different "as of" date,
        // we need to query each one individually or use a more complex query
        // For simplicity and correctness, we'll query each referrer-date combination
        foreach ($referrerIds as $referrerId) {
            if (isset($dates[$referrerId])) {
                $results[$referrerId] = $this->countReferredDistributors($referrerId, $dates[$referrerId]);
            } else {
                $results[$referrerId] = 0;
            }
        }

        return $results;
    }

    public function getReferrerForPurchaser(int $purchaserId): ?int
    {
        $user = DB::table('users')
            ->where('id', $purchaserId)
            ->select('referred_by')
            ->first();

        return $user && $user->referred_by ? (int) $user->referred_by : null;
    }

    public function getReferrersForPurchasers(array $purchaserIds): array
    {
        if (empty($purchaserIds)) {
            return [];
        }

        $users = DB::table('users')
            ->whereIn('id', $purchaserIds)
            ->select('id', 'referred_by')
            ->get();

        $results = [];
        foreach ($users as $user) {
            $results[$user->id] = $user->referred_by ? (int) $user->referred_by : null;
        }

        return $results;
    }
}
