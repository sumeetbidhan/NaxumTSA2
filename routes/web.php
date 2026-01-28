<?php

use App\Http\Controllers\CommissionReportController;
use App\Http\Controllers\TopDistributorsController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('commission.report');
});

Route::get('/commission-report', [CommissionReportController::class, 'index'])
    ->name('commission.report');

Route::get('/top-distributors', [TopDistributorsController::class, 'index'])
    ->name('distributors.top');
