@extends('layouts.app')

@section('title', 'Commission Report')

@section('content')
<div class="px-4 sm:px-6 lg:px-8">
    <div class="sm:flex sm:items-center">
        <div class="sm:flex-auto">
            <h1 class="text-2xl font-semibold text-gray-900">Commission Report</h1>
            <p class="mt-2 text-sm text-gray-700">View all orders with commission calculations</p>
        </div>
    </div>

    <!-- Filters -->
    <div class="mt-8 bg-white shadow rounded-lg p-6">
        <h2 class="text-lg font-medium text-gray-900 mb-4">Filters</h2>
        <form method="GET" action="{{ route('commission.report') }}" class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
            <!-- Distributor ID -->
            <div>
                <label for="distributor_id" class="block text-sm font-medium text-gray-700">Distributor ID</label>
                <input type="number" 
                       name="distributor_id" 
                       id="distributor_id"
                       value="{{ $filters['distributor_id'] ?? '' }}"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div>

            <!-- Distributor Name -->
            <div>
                <label for="distributor_name" class="block text-sm font-medium text-gray-700">Distributor Name</label>
                <input type="text" 
                       name="distributor_name" 
                       id="distributor_name"
                       value="{{ $filters['distributor_name'] ?? '' }}"
                       placeholder="First or Last Name"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div>

            <!-- Invoice Number -->
            <div>
                <label for="invoice_number" class="block text-sm font-medium text-gray-700">Invoice Number</label>
                <input type="text" 
                       name="invoice_number" 
                       id="invoice_number"
                       value="{{ $filters['invoice_number'] ?? '' }}"
                       placeholder="e.g., ABC4170"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div>

            <!-- Order Date From -->
            <div>
                <label for="order_date_from" class="block text-sm font-medium text-gray-700">Order Date From</label>
                <input type="date" 
                       name="order_date_from" 
                       id="order_date_from"
                       value="{{ $filters['order_date_from'] ?? '' }}"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div>

            <!-- Order Date To -->
            <div>
                <label for="order_date_to" class="block text-sm font-medium text-gray-700">Order Date To</label>
                <input type="date" 
                       name="order_date_to" 
                       id="order_date_to"
                       value="{{ $filters['order_date_to'] ?? '' }}"
                       class="mt-1 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div>

            <!-- Submit Button -->
            <div class="sm:col-span-2 lg:col-span-5 flex gap-2">
                <button type="submit" class="inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-md shadow-sm text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Apply Filters
                </button>
                <a href="{{ route('commission.report') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                    Clear Filters
                </a>
            </div>
        </form>
    </div>

    <!-- Results Table -->
    <div class="mt-8 flow-root">
        <div class="-mx-4 -my-2 overflow-x-auto sm:-mx-6 lg:-mx-8">
            <div class="inline-block min-w-full py-2 align-middle sm:px-6 lg:px-8">
                <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 sm:rounded-lg">
                    <table class="min-w-full divide-y divide-gray-300">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900 sm:pl-6">Invoice #</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Purchaser</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Distributor</th>
                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">Order Date</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Order Total</th>
                                <th scope="col" class="px-3 py-3.5 text-center text-sm font-semibold text-gray-900">Referred Distributors</th>
                                <th scope="col" class="px-3 py-3.5 text-center text-sm font-semibold text-gray-900">Commission %</th>
                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">Commission Amount</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @forelse($report as $order)
                                <tr>
                                    <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm font-medium text-gray-900 sm:pl-6">
                                        {{ $order['invoice_number'] }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                        {{ $order['purchaser_first_name'] }} {{ $order['purchaser_last_name'] }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                        @if($order['referrer_first_name'] && $order['referrer_last_name'])
                                            {{ $order['referrer_first_name'] }} {{ $order['referrer_last_name'] }}
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                        {{ \Carbon\Carbon::parse($order['order_date'])->format('M d, Y') }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-900 text-right">
                                        ${{ number_format($order['order_total'], 2) }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-center">
                                        {{ $order['referred_distributors'] }}
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500 text-center">
                                        @if($order['commission_percentage'] > 0)
                                            {{ number_format($order['commission_percentage'] * 100, 0) }}%
                                        @else
                                            <span class="text-gray-400">—</span>
                                        @endif
                                    </td>
                                    <td class="whitespace-nowrap px-3 py-4 text-sm font-medium text-gray-900 text-right">
                                        @if($order['commission_amount'] > 0)
                                            ${{ number_format($order['commission_amount'], 2) }}
                                        @else
                                            <span class="text-gray-400">$0.00</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-6 py-12 text-center text-sm text-gray-500">
                                        No orders found matching your filters.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Pagination -->
    @if($report->hasPages())
        <div class="mt-6">
            {{ $report->links() }}
        </div>
    @endif

    <!-- Summary Stats -->
    @if($report->count() > 0)
        @php
            $totalOrderValue = $report->sum(function($order) {
                return $order['order_total'] ?? 0;
            });
            $totalCommission = $report->sum(function($order) {
                return $order['commission_amount'] ?? 0;
            });
        @endphp
        <div class="mt-8 bg-white shadow rounded-lg p-6">
            <h2 class="text-lg font-medium text-gray-900 mb-4">Summary</h2>
            <dl class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <div class="px-4 py-5 bg-gray-50 rounded-lg">
                    <dt class="text-sm font-medium text-gray-500 truncate">Total Orders</dt>
                    <dd class="mt-1 text-2xl font-semibold text-gray-900">{{ $report->total() }}</dd>
                </div>
                <div class="px-4 py-5 bg-gray-50 rounded-lg">
                    <dt class="text-sm font-medium text-gray-500 truncate">Total Order Value</dt>
                    <dd class="mt-1 text-2xl font-semibold text-gray-900">
                        ${{ number_format($totalOrderValue, 2) }}
                    </dd>
                </div>
                <div class="px-4 py-5 bg-gray-50 rounded-lg">
                    <dt class="text-sm font-medium text-gray-500 truncate">Total Commission</dt>
                    <dd class="mt-1 text-2xl font-semibold text-gray-900">
                        ${{ number_format($totalCommission, 2) }}
                    </dd>
                </div>
            </dl>
        </div>
    @endif
</div>
@endsection
