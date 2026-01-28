<?php

namespace App\Repositories\Contracts;

interface DistributorRepositoryInterface
{
    /**
     * Get top distributors with total sales aggregated from referred users' orders
     *
     * @param int $limit Maximum number of distributors to return
     * @return array Array of associative arrays with distributor_id, first_name, last_name, total_sales
     */
    public function getTopDistributorsWithSales(int $limit = 200): array;
}
