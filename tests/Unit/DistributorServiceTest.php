<?php

use App\Repositories\Contracts\DistributorRepositoryInterface;
use App\Services\DistributorService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

beforeEach(function () {
    $this->mockRepository = Mockery::mock(DistributorRepositoryInterface::class);
    $this->service = new DistributorService($this->mockRepository);
});

afterEach(function () {
    Mockery::close();
});

test('applies dense ranking correctly when sales are different', function () {
    // Mock repository to return distributors with different sales
    $this->mockRepository
        ->shouldReceive('getTopDistributorsWithSales')
        ->with(200)
        ->andReturn([
            ['distributor_id' => 1, 'first_name' => 'John', 'last_name' => 'Doe', 'total_sales' => 1000.00],
            ['distributor_id' => 2, 'first_name' => 'Jane', 'last_name' => 'Smith', 'total_sales' => 800.00],
            ['distributor_id' => 3, 'first_name' => 'Bob', 'last_name' => 'Johnson', 'total_sales' => 500.00],
        ]);

    $result = $this->service->getTopDistributors(200, 25);

    expect($result)->toBeInstanceOf(LengthAwarePaginator::class);
    
    $items = $result->items();
    expect($items)->toHaveCount(3);
    
    // Check ranks
    expect($items[0]['rank'])->toBe(1);
    expect($items[0]['total_sales'])->toBe(1000.00);
    
    expect($items[1]['rank'])->toBe(2);
    expect($items[1]['total_sales'])->toBe(800.00);
    
    expect($items[2]['rank'])->toBe(3);
    expect($items[2]['total_sales'])->toBe(500.00);
});

test('applies dense ranking correctly when sales are equal', function () {
    // Mock repository to return distributors with equal sales
    $this->mockRepository
        ->shouldReceive('getTopDistributorsWithSales')
        ->with(200)
        ->andReturn([
            ['distributor_id' => 1, 'first_name' => 'John', 'last_name' => 'Doe', 'total_sales' => 1000.00],
            ['distributor_id' => 2, 'first_name' => 'Jane', 'last_name' => 'Smith', 'total_sales' => 800.00],
            ['distributor_id' => 3, 'first_name' => 'Bob', 'last_name' => 'Johnson', 'total_sales' => 800.00],
            ['distributor_id' => 4, 'first_name' => 'Alice', 'last_name' => 'Williams', 'total_sales' => 500.00],
        ]);

    $result = $this->service->getTopDistributors(200, 25);

    $items = $result->items();
    
    // Check ranks - distributors with equal sales should share the same rank
    expect($items[0]['rank'])->toBe(1); // 1000.00
    expect($items[1]['rank'])->toBe(2); // 800.00
    expect($items[2]['rank'])->toBe(2); // 800.00 (same rank as previous)
    expect($items[3]['rank'])->toBe(3); // 500.00
});

test('handles empty result set', function () {
    $this->mockRepository
        ->shouldReceive('getTopDistributorsWithSales')
        ->with(200)
        ->andReturn([]);

    $result = $this->service->getTopDistributors(200, 25);

    expect($result)->toBeInstanceOf(LengthAwarePaginator::class);
    expect($result->count())->toBe(0);
    expect($result->total())->toBe(0);
});

test('handles single distributor', function () {
    $this->mockRepository
        ->shouldReceive('getTopDistributorsWithSales')
        ->with(200)
        ->andReturn([
            ['distributor_id' => 1, 'first_name' => 'John', 'last_name' => 'Doe', 'total_sales' => 1000.00],
        ]);

    $result = $this->service->getTopDistributors(200, 25);

    $items = $result->items();
    expect($items)->toHaveCount(1);
    expect($items[0]['rank'])->toBe(1);
});

test('handles multiple distributors with same sales (all rank 1)', function () {
    $this->mockRepository
        ->shouldReceive('getTopDistributorsWithSales')
        ->with(200)
        ->andReturn([
            ['distributor_id' => 1, 'first_name' => 'John', 'last_name' => 'Doe', 'total_sales' => 1000.00],
            ['distributor_id' => 2, 'first_name' => 'Jane', 'last_name' => 'Smith', 'total_sales' => 1000.00],
            ['distributor_id' => 3, 'first_name' => 'Bob', 'last_name' => 'Johnson', 'total_sales' => 1000.00],
        ]);

    $result = $this->service->getTopDistributors(200, 25);

    $items = $result->items();
    
    // All should have rank 1
    expect($items[0]['rank'])->toBe(1);
    expect($items[1]['rank'])->toBe(1);
    expect($items[2]['rank'])->toBe(1);
});

test('sorts distributors by total sales descending before ranking', function () {
    // Mock repository returns unsorted data
    $this->mockRepository
        ->shouldReceive('getTopDistributorsWithSales')
        ->with(200)
        ->andReturn([
            ['distributor_id' => 2, 'first_name' => 'Jane', 'last_name' => 'Smith', 'total_sales' => 800.00],
            ['distributor_id' => 1, 'first_name' => 'John', 'last_name' => 'Doe', 'total_sales' => 1000.00],
            ['distributor_id' => 3, 'first_name' => 'Bob', 'last_name' => 'Johnson', 'total_sales' => 500.00],
        ]);

    $result = $this->service->getTopDistributors(200, 25);

    $items = $result->items();
    
    // Should be sorted by total_sales DESC
    expect($items[0]['total_sales'])->toBe(1000.00);
    expect($items[1]['total_sales'])->toBe(800.00);
    expect($items[2]['total_sales'])->toBe(500.00);
    
    // Ranks should reflect sorted order
    expect($items[0]['rank'])->toBe(1);
    expect($items[1]['rank'])->toBe(2);
    expect($items[2]['rank'])->toBe(3);
});

test('pagination works correctly', function () {
    // Create 10 distributors
    $distributors = [];
    for ($i = 1; $i <= 10; $i++) {
        $distributors[] = [
            'distributor_id' => $i,
            'first_name' => 'First' . $i,
            'last_name' => 'Last' . $i,
            'total_sales' => 1000.00 - ($i * 10),
        ];
    }

    $this->mockRepository
        ->shouldReceive('getTopDistributorsWithSales')
        ->with(200)
        ->andReturn($distributors);

    // Request page 1 with 5 per page
    $result = $this->service->getTopDistributors(200, 5, 1);

    expect($result->count())->toBe(5); // Items on current page
    expect($result->total())->toBe(10); // Total items
    expect($result->currentPage())->toBe(1);
    expect($result->perPage())->toBe(5);
    
    // Request page 2
    $result2 = $this->service->getTopDistributors(200, 5, 2);
    expect($result2->count())->toBe(5);
    expect($result2->currentPage())->toBe(2);
});
