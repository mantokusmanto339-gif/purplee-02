<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::prefix('admin')->group(function () {
    Route::get('/financial-report', [\App\Http\Controllers\Admin\FinancialReportController::class, 'index'])
        ->name('admin.financial-report');

    Route::get('/financial-report/export', [\App\Http\Controllers\Admin\FinancialReportController::class, 'export'])
        ->name('admin.financial-report.export');
});

