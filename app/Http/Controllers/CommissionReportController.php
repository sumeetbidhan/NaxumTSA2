<?php

namespace App\Http\Controllers;

use App\Services\CommissionService;
use Illuminate\Http\Request;

class CommissionReportController extends Controller
{
    public function __construct(
        private CommissionService $commissionService
    ) {}

    /**
     * Display the commission report
     */
    public function index(Request $request)
    {
        // Build filters from request
        $filters = [];

        // Distributor filter (ID or name)
        if ($request->filled('distributor_id')) {
            $filters['distributor_id'] = (int) $request->input('distributor_id');
        } elseif ($request->filled('distributor_name')) {
            $filters['distributor_name'] = $request->input('distributor_name');
        }

        // Invoice number filter
        if ($request->filled('invoice_number')) {
            $filters['invoice_number'] = $request->input('invoice_number');
        }

        // Date range filters
        if ($request->filled('order_date_from')) {
            $filters['order_date_from'] = $request->input('order_date_from');
        }

        if ($request->filled('order_date_to')) {
            $filters['order_date_to'] = $request->input('order_date_to');
        }

        // Get pagination per page
        $perPage = (int) $request->input('per_page', 50);

        // Get commission report
        $report = $this->commissionService->getCommissionReport($filters, $perPage);

        // Pass filters back to view for form persistence
        return view('commission.report', [
            'report' => $report,
            'filters' => $request->only([
                'distributor_id',
                'distributor_name',
                'invoice_number',
                'order_date_from',
                'order_date_to',
            ]),
        ]);
    }
}
