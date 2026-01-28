<?php

namespace App\Services;

use App\Repositories\Contracts\DistributorRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\Support\Collection;

/**
 * Distributor Service
 * 
 * Handles business logic for Top Distributors Report (Task 2).
 * Applies dense ranking to distributors based on total sales.
 */
class DistributorService
{
    public function __construct(
        private DistributorRepositoryInterface $distributorRepository
    ) {}

    /**
     * Get top distributors with dense ranking applied
     *
     * @param int $limit Maximum number of distributors to consider (Top N)
     * @param int $perPage Number of items per page for pagination
     * @param int|null $page Current page number (null = auto-detect from request)
     * @return LengthAwarePaginator Paginated distributors with ranks
     */
    public function getTopDistributors(int $limit = 200, int $perPage = 25, ?int $page = null): LengthAwarePaginator
    {
        // Get distributors with total sales from repository
        $distributors = $this->distributorRepository->getTopDistributorsWithSales($limit);

        if (empty($distributors)) {
            return $this->createEmptyPaginator($perPage, $page);
        }

        // Ensure sorted by total_sales DESC (repository should already do this, but ensure it)
        usort($distributors, function ($a, $b) {
            return $b['total_sales'] <=> $a['total_sales'];
        });

        // Apply dense ranking
        $rankedDistributors = $this->applyDenseRanking($distributors);

        // Get current page
        $currentPage = $page ?? request()->input('page', 1);
        $currentPage = max(1, (int) $currentPage);

        // Slice for current page
        $offset = ($currentPage - 1) * $perPage;
        $pageItems = array_slice($rankedDistributors, $offset, $perPage);

        // Create paginator
        return new Paginator(
            $pageItems,
            count($rankedDistributors),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }

    /**
     * Apply dense ranking to distributors
     * 
     * Dense ranking: distributors with equal total_sales share the same rank
     * Example: [1000, 800, 800, 500] → ranks [1, 2, 2, 3]
     *
     * @param array $distributors Array of distributor data sorted by total_sales DESC
     * @return array Distributors with 'rank' field added
     */
    private function applyDenseRanking(array $distributors): array
    {
        if (empty($distributors)) {
            return [];
        }

        $currentRank = 0;
        $lastSales = null;

        foreach ($distributors as &$distributor) {
            // If this is the first item or sales are different from last, increment rank
            if ($lastSales === null || $distributor['total_sales'] < $lastSales) {
                $currentRank++;
                $lastSales = $distributor['total_sales'];
            }

            // Assign rank (same rank for equal sales)
            $distributor['rank'] = $currentRank;
        }

        return $distributors;
    }

    /**
     * Create an empty paginator
     *
     * @param int $perPage
     * @param int|null $page
     * @return LengthAwarePaginator
     */
    private function createEmptyPaginator(int $perPage, ?int $page): LengthAwarePaginator
    {
        $currentPage = $page ?? request()->input('page', 1);
        $currentPage = max(1, (int) $currentPage);

        return new Paginator(
            [],
            0,
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }
}
