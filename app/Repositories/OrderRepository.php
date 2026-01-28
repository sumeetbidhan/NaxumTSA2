<?php

namespace App\Repositories;

use App\Models\Order;
use App\Models\Product;
use App\Repositories\Contracts\OrderRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class OrderRepository implements OrderRepositoryInterface
{
    public function getOrdersWithPurchaserAndReferrer(array $filters = [], int $perPage = 50): LengthAwarePaginator
    {
        $query = Order::query()
            ->select([
                'orders.id',
                'orders.invoice_number',
                'orders.order_date',
                'orders.purchaser_id',
                'purchaser.first_name as purchaser_first_name',
                'purchaser.last_name as purchaser_last_name',
                'purchaser.referred_by as referrer_id',
                'referrer.first_name as referrer_first_name',
                'referrer.last_name as referrer_last_name',
            ])
            ->join('users as purchaser', 'orders.purchaser_id', '=', 'purchaser.id')
            ->leftJoin('users as referrer', 'purchaser.referred_by', '=', 'referrer.id');

        // Apply filters
        $this->applyFilters($query, $filters);

        // Order by date descending, then by ID descending
        $query->orderBy('orders.order_date', 'desc')
              ->orderBy('orders.id', 'desc');

        return $query->paginate($perPage);
    }

    public function getOrderById(int $orderId): ?array
    {
        $order = Order::query()
            ->select([
                'orders.id',
                'orders.invoice_number',
                'orders.order_date',
                'orders.purchaser_id',
                'purchaser.first_name as purchaser_first_name',
                'purchaser.last_name as purchaser_last_name',
                'purchaser.referred_by as referrer_id',
                'referrer.first_name as referrer_first_name',
                'referrer.last_name as referrer_last_name',
            ])
            ->join('users as purchaser', 'orders.purchaser_id', '=', 'purchaser.id')
            ->leftJoin('users as referrer', 'purchaser.referred_by', '=', 'referrer.id')
            ->where('orders.id', $orderId)
            ->first();

        return $order ? $order->toArray() : null;
    }

    public function getOrderTotal(int $orderId): float
    {
        $result = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->where('order_items.order_id', $orderId)
            ->selectRaw('COALESCE(SUM(products.price * order_items.quantity), 0) as order_total')
            ->first();

        return (float) ($result->order_total ?? 0.0);
    }

    public function getOrderTotalsForOrders(array $orderIds): array
    {
        if (empty($orderIds)) {
            return [];
        }

        $results = DB::table('order_items')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->whereIn('order_items.order_id', $orderIds)
            ->selectRaw('order_items.order_id, COALESCE(SUM(products.price * order_items.quantity), 0) as order_total')
            ->groupBy('order_items.order_id')
            ->get();

        $totals = [];
        foreach ($results as $result) {
            $totals[$result->order_id] = (float) $result->order_total;
        }

        // Ensure all order IDs have a total (even if 0)
        foreach ($orderIds as $orderId) {
            if (!isset($totals[$orderId])) {
                $totals[$orderId] = 0.0;
            }
        }

        return $totals;
    }

    /**
     * Apply filters to the query
     */
    private function applyFilters($query, array $filters): void
    {
        // Filter by distributor ID
        if (!empty($filters['distributor_id'])) {
            $query->where('purchaser.referred_by', $filters['distributor_id']);
        }

        // Filter by distributor name (search in referrer's first or last name)
        if (!empty($filters['distributor_name'])) {
            $searchTerm = '%' . $filters['distributor_name'] . '%';
            $query->where(function ($q) use ($searchTerm) {
                $q->where('referrer.first_name', 'LIKE', $searchTerm)
                  ->orWhere('referrer.last_name', 'LIKE', $searchTerm);
            });
        }

        // Filter by invoice number
        if (!empty($filters['invoice_number'])) {
            $query->where('orders.invoice_number', 'LIKE', '%' . $filters['invoice_number'] . '%');
        }

        // Filter by order date from
        if (!empty($filters['order_date_from'])) {
            $query->where('orders.order_date', '>=', $filters['order_date_from']);
        }

        // Filter by order date to
        if (!empty($filters['order_date_to'])) {
            $query->where('orders.order_date', '<=', $filters['order_date_to']);
        }
    }
}
