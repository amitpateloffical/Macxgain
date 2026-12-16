<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\MetricsController;

// Prometheus scrape (must be before SPA catch-all)
Route::get('/metrics', [MetricsController::class, 'prometheus']);

Route::view('/{any}', 'app')->where('any', '.*');
