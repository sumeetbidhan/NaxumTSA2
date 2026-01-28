<?php

namespace App\Http\Controllers;

use App\Services\DistributorService;
use Illuminate\Http\Request;

class TopDistributorsController extends Controller
{
    public function __construct(
        private DistributorService $distributorService
    ) {}

    /**
     * Display the top distributors report
     */
    public function index(Request $request)
    {
        // Get pagination per page (default 25)
        $perPage = (int) $request->input('per_page', 25);
        $perPage = max(1, min(100, $perPage)); // Clamp between 1 and 100

        // Get top 200 distributors with dense ranking and pagination
        $distributors = $this->distributorService->getTopDistributors(200, $perPage);

        return view('distributors.top', [
            'distributors' => $distributors,
        ]);
    }
}
