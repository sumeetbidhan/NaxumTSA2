<?php

namespace App\Repositories;

use App\Repositories\Contracts\DistributorRepositoryInterface;
use Illuminate\Support\Facades\DB;

class DistributorRepository implements DistributorRepositoryInterface
{
    /**
     * Get top distributors with total sales aggregated from referred users' orders
     *
     * Total Sales = Sum of all orders placed by Customers and Distributors referred by this Distributor
     * Only includes sales from referred users (direct referrals)
     *
     * @param int $limit Maximum number of distributors to return
     * @return array Array of associative arrays with distributor_id, first_name, last_name, total_sales
     */
    public function getTopDistributorsWithSales(int $limit = 200): array
    {
        $results = DB::table('users as d')
            ->join('user_category as uc_d', function ($join) {
                $join->on('d.id', '=', 'uc_d.user_id')
                     ->where('uc_d.category_id', '=', 1); // Distributor only
            })
            ->join('users as referred', 'referred.referred_by', '=', 'd.id') // Referred users (Customers + Distributors)
            ->join('orders as o', 'o.purchaser_id', '=', 'referred.id')
            ->join('order_items as oi', 'oi.order_id', '=', 'o.id')
            ->join('products as p', 'p.id', '=', 'oi.product_id')
            ->select([
                'd.id as distributor_id',
                'd.first_name',
                'd.last_name',
                DB::raw('COALESCE(SUM(p.price * oi.quantity), 0) as total_sales')
            ])
            ->groupBy('d.id', 'd.first_name', 'd.last_name')
            ->having('total_sales', '>', 0) // Only include distributors with sales
            ->orderBy('total_sales', 'desc')
            ->limit($limit)
            ->get();

        $distributors = [];
        foreach ($results as $result) {
            $distributors[] = [
                'distributor_id' => (int) $result->distributor_id,
                'first_name' => $result->first_name,
                'last_name' => $result->last_name,
                'total_sales' => (float) $result->total_sales,
            ];
        }

        return $distributors;
    }
}
