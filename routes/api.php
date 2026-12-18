<?php

use App\Http\Controllers\LoginController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\ResetPasswordController;
use App\Http\Controllers\UserProfileController;
use App\Http\Controllers\EmailLogsController;
use App\Http\Controllers\ActivityLogController;

use App\Http\Controllers\AuthController;

use App\Http\Controllers\MoneyRequestController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\RegisterRequestController;
use App\Http\Controllers\WithdrawalRequestController;
use App\Http\Controllers\UpstoxController;
use App\Http\Controllers\MarketDataController;
use App\Http\Controllers\AnalyticsController;
use App\Http\Controllers\AdminPaymentCollectorController;
use App\Http\Controllers\AITradingController;
use App\Http\Controllers\FundAdjustController;
use App\Http\Controllers\AlphaVantageController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\PasswordResetOtpController;
use App\Http\Controllers\LeverageSettingController;
use App\Http\Controllers\SupportSettingController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\SystemSettingController;
use App\Http\Controllers\MetricsController;






/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

// Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
//     return $request->user();
// });

// Old token dump endpoint — permanently disabled (was a public secret leak)
Route::get('/auth/token', function () {
    return response()->json(['message' => 'Not found'], 404);
});

// API metrics (Prometheus text + JSON summary) — token / local only
Route::get('/metrics', [MetricsController::class, 'prometheus']);
Route::get('/metrics/summary', [MetricsController::class, 'summary']);
Route::post('/metrics/reset', [MetricsController::class, 'reset']);

// Public site branding (name + logo) for login/landing/app chrome
Route::get('/branding', [SystemSettingController::class, 'branding']);

// Auth endpoints: keep abuse protection, but allow normal retries (5/min was too strict)
Route::middleware('throttle:30,1')->group(function () {
    Route::post('/login', [LoginController::class, 'store']);
    Route::post('/login/admin-otp/verify', [LoginController::class, 'verifyAdminOtp']);
    Route::post('/login/admin-otp/resend', [LoginController::class, 'resendAdminOtp']);
    Route::post('/admin/forgot-password', [LoginController::class, 'forgotPassword']);
    Route::post('/password/send-otp', [PasswordResetOtpController::class, 'sendOtp']);
    Route::post('/password/verify-otp', [PasswordResetOtpController::class, 'verifyOtp']);
    Route::post('/password/reset', [PasswordResetOtpController::class, 'resetPassword']);
    Route::post('/resetPassword', [ResetPasswordController::class, 'reset'])->name('resetPassword');
    Route::post('/register/send-otp', [UserProfileController::class, 'sendRegisterOtp']);
    Route::post('/register', [UserProfileController::class, 'register']);
});

Route::middleware('auth:sanctum')->group(function() {
    Route::post('/logout', [LoginController::class, 'Logout']);
});

// Authenticated user profile (self only — ownership enforced in controller)
Route::middleware('auth:api')->group(function () {
    Route::get('/userprofile', [UserProfileController::class, 'getUserProfile']);
    Route::post('/update-profile/{id}', [UserProfileController::class, 'updateUserProfile']);
    Route::post('/change-password', [UserProfileController::class, 'changePassword']);
    Route::get('/user-info', [UserController::class, 'getUserInfo']);
    Route::get('/support-contacts', [SupportSettingController::class, 'publicShow']);

    // Wallet deposit / withdrawal
    Route::post('/money-requests', [MoneyRequestController::class, 'store']);
    Route::get('/money-requests', [MoneyRequestController::class, 'index']);
    Route::put('/money-requests/{id}', [MoneyRequestController::class, 'updateStatus']);
    Route::match(['patch', 'put'], '/money-requests/{id}/status', [MoneyRequestController::class, 'updateStatus']);
    Route::get('/money-requests/{id}', [MoneyRequestController::class, 'show']);

    Route::post('/withdrawal-request', [WithdrawalRequestController::class, 'store']);
    Route::get('/withdrawal-request', [WithdrawalRequestController::class, 'index']);
    Route::put('/withdrawal-request/{id}', [WithdrawalRequestController::class, 'updateStatus']);
    Route::match(['patch', 'put'], '/withdrawal-request/{id}/status', [WithdrawalRequestController::class, 'updateStatus']);
    Route::get('/withdrawal-request/{id}', [WithdrawalRequestController::class, 'show']);
    Route::get('/checkBankInfo', [WithdrawalRequestController::class, 'checkBankInfo']);
    Route::get('/withdrawal-balance', [WithdrawalRequestController::class, 'getWithdrawalBalance']);

    // Deposit QR / bank details — logged-in users only (not public)
    Route::get('/payment-collector/primary', [AdminPaymentCollectorController::class, 'getPrimary']);

    // Support tickets (ownership enforced in controller)
    Route::get('/support-tickets/my', [SupportTicketController::class, 'myIndex']);
    Route::post('/support-tickets', [SupportTicketController::class, 'store']);
    Route::get('/support-tickets/{id}', [SupportTicketController::class, 'show']);
    Route::get('/support-tickets/{id}/messages', [SupportTicketController::class, 'messages']);
    Route::post('/support-tickets/{id}/reply', [SupportTicketController::class, 'reply']);
    Route::post('/support-tickets/{id}/close', [SupportTicketController::class, 'close']);
    Route::post('/support-tickets/{id}/reopen', [SupportTicketController::class, 'reopen']);

});

// Admin-only: user CRUD, logs, funds, settings, approvals
Route::middleware(['auth:api', 'admin'])->group(function () {
    Route::get('/getactivity', [ActivityLogController::class, 'index']);
    Route::get('/alluser', [ActivityLogController::class, 'getuser']);
    Route::get('/getlogname', [ActivityLogController::class, 'getlogname']);
    Route::get('/email-logs', [EmailLogsController::class, 'index']);
    Route::get('/login-logs', [EmailLogsController::class, 'getLoginLogs']);

    // Register /users/search before /users/{id} so "search" is not captured as an id
    Route::get('/users/search', [FundAdjustController::class, 'searchUsers']);
    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::get('/users/{id}', [UserController::class, 'show'])->whereNumber('id');
    Route::put('/users/{id}', [UserController::class, 'update'])->whereNumber('id');
    Route::delete('/users/{id}', [UserController::class, 'destroy'])->whereNumber('id');
    Route::patch('/users/{id}/status', [UserController::class, 'updateStatus'])->whereNumber('id');
    Route::patch('/users/{id}/kyc-status', [UserController::class, 'updateKycStatus'])->whereNumber('id');
    Route::post('/total_b', [UserController::class, 'total_b']);

    Route::get('/register-requests', [RegisterRequestController::class, 'index']);
    Route::patch('/register-requests/{id}/approve', [RegisterRequestController::class, 'approve']);
    Route::patch('/register-requests/{id}/reject', [RegisterRequestController::class, 'reject']);

    Route::get('/admin/pending-counts', \App\Http\Controllers\AdminPendingCountsController::class);
    Route::get('/admin/feed-status', \App\Http\Controllers\AdminFeedStatusController::class);

    Route::post('/admin/fund-adjust', [FundAdjustController::class, 'adjustFund']);
    Route::get('/admin/fund-adjustments', [FundAdjustController::class, 'getRecentAdjustments']);

    Route::get('/admin/leverage-settings', [LeverageSettingController::class, 'show']);
    Route::put('/admin/leverage-settings', [LeverageSettingController::class, 'update']);

    Route::get('/admin/support-settings', [SupportSettingController::class, 'show']);
    Route::put('/admin/support-settings', [SupportSettingController::class, 'update']);

    Route::get('/admin/system-settings', [SystemSettingController::class, 'show']);
    Route::post('/admin/system-settings', [SystemSettingController::class, 'update']);

    Route::get('/admin/support-tickets', [SupportTicketController::class, 'adminIndex']);
});

// Market Data API Routes (using free APIs)
Route::get('/truedata/test', function() {
    return response()->json(['success' => true, 'message' => 'Free API system working']);
});
Route::get('/truedata/dashboard', [MarketDataController::class, 'getDashboardData']);
Route::get('/truedata/market-quotes', [MarketDataController::class, 'getMarketQuotes']);
Route::get('/truedata/market-status', [MarketDataController::class, 'getMarketStatus']);
Route::get('/truedata/historical-data', [MarketDataController::class, 'getHistoricalData']);
Route::get('/truedata/search-instruments', [MarketDataController::class, 'searchInstruments']);
Route::post('/truedata/search-stock', [MarketDataController::class, 'searchStock']);
Route::get('/truedata/top-gainers', [MarketDataController::class, 'getTopGainers']);
Route::get('/truedata/top-losers', [MarketDataController::class, 'getTopLosers']);
Route::get('/truedata/market-indices', [MarketDataController::class, 'getMarketIndices']);
Route::get('/truedata/live-stock-data', [MarketDataController::class, 'getLiveStockData']);
Route::post('/truedata/subscribe-symbols', [MarketDataController::class, 'subscribeToSymbols']);

// New Python-based live data routes
Route::get('/truedata/live-data', [MarketDataController::class, 'getLiveDataFromPython']);

// Market feed ingest (Python scripts push snapshots here; protected by X-Ingest-Token)
Route::post('/market-data/ingest', [\App\Http\Controllers\MarketDataIngestController::class, 'store']);

// Market history: GET /api/market-data/history/{symbol}?from=2026-12-10 09:15:00&to=...
Route::get('/market-data/history/{symbol}', [MarketDataController::class, 'getSymbolHistory']);

Route::get('/truedata/market-stats', [MarketDataController::class, 'getMarketDataStats']);

// Admin-only market maintenance
Route::middleware(['auth:api', 'admin'])->group(function () {
    Route::post('/truedata/trigger-fetch', [MarketDataController::class, 'triggerDataFetch']);
    Route::post('/truedata/update-market-data', [MarketDataController::class, 'updateMarketData']);
});

// Options API Routes
Route::get('/truedata/options/valid-symbols', [MarketDataController::class, 'getValidOptionSymbols']);
Route::get('/truedata/options/chain/{symbol}', [MarketDataController::class, 'getOptionChain']);
Route::get('/market-data/candles/{symbol}', [\App\Http\Controllers\UpstoxAnalyticsController::class, 'chartCandles']);
Route::get('/truedata/options/expiries/{symbol}', [MarketDataController::class, 'getOptionExpiries']);
// Test route for debugging
Route::get('/truedata/test', function() {
    return response()->json(['success' => true, 'message' => 'Test route working']);
});
Route::get('/truedata/test-option/{symbol}', [MarketDataController::class, 'testOptionChain']);
Route::get('/truedata/simple-option/{symbol}', function($symbol) {
    try {
        // Use free market data service
        $freeMarketDataService = new \App\Services\FreeMarketDataService();
        $result = $freeMarketDataService->getOptionChain($symbol);
        
        return response()->json([
            'success' => $result['success'],
            'symbol' => $symbol,
            'data_source' => $result['source'] ?? 'Free API',
            'total_options' => count($result['data'] ?? []),
            'sample_option' => ($result['data'][0] ?? null),
            'message' => $result['message'] ?? 'Option chain data retrieved'
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
});
Route::get('/truedata/options/dashboard', [MarketDataController::class, 'getOptionsDashboard']);
Route::get('/truedata/options/popular', [MarketDataController::class, 'getPopularOptions']);
Route::get('/truedata/options/current-price', [MarketDataController::class, 'getCurrentOptionPrice']);
// Batch option premiums for WebSocket fan-out (DB-only, fast)
Route::match(['get', 'post'], '/truedata/options/premiums', [MarketDataController::class, 'getOptionPremiumsBatch']);

// Alpha Vantage API Routes
Route::prefix('alphavantage')->group(function() {
    // Stock Data Routes
    Route::get('/stocks/popular', [AlphaVantageController::class, 'getPopularStocks']);
    Route::get('/stocks/categories', [AlphaVantageController::class, 'getStockCategories']);
    Route::get('/stocks/by-category', [AlphaVantageController::class, 'getStocksByCategory']);
    Route::get('/stocks/search', [AlphaVantageController::class, 'searchSymbols']);
    Route::get('/stocks/{symbol}/quote', [AlphaVantageController::class, 'getQuote']);
    Route::get('/stocks/{symbol}/intraday', [AlphaVantageController::class, 'getIntradayData']);
    Route::get('/stocks/{symbol}/daily', [AlphaVantageController::class, 'getDailyData']);
    Route::get('/stocks/{symbol}/overview', [AlphaVantageController::class, 'getCompanyOverview']);
    Route::get('/stocks/{symbol}/data', [AlphaVantageController::class, 'getStockData']);
    Route::get('/stocks/{symbol}/dashboard', [AlphaVantageController::class, 'getStockDashboardData']);
    
    // Options Routes
    Route::get('/options/{symbol}', [AlphaVantageController::class, 'getOptionsData']);
    
    // Market Data Routes
    Route::get('/market/status', [AlphaVantageController::class, 'getMarketStatus']);
    Route::get('/market/top-gainers-losers', [AlphaVantageController::class, 'getTopGainersLosers']);
    
    // Technical Indicators Routes
    Route::get('/indicators/{symbol}/sma', [AlphaVantageController::class, 'getSMA']);
    Route::get('/indicators/{symbol}/rsi', [AlphaVantageController::class, 'getRSI']);
});

// Legacy Upstox / analytics (authenticated users)
Route::middleware('auth:api')->group(function() {
    Route::get('/upstox/test', [UpstoxController::class, 'testConnection']);
    Route::get('/upstox/dashboard', [UpstoxController::class, 'getDashboardData']);
    Route::get('/upstox/market-quotes', [UpstoxController::class, 'getMarketQuotes']);
    Route::get('/upstox/market-status', [UpstoxController::class, 'getMarketStatus']);
    Route::get('/upstox/historical-data', [UpstoxController::class, 'getHistoricalData']);
    Route::get('/upstox/search-instruments', [UpstoxController::class, 'searchInstruments']);
    Route::get('/upstox/top-gainers', [UpstoxController::class, 'getTopGainers']);
    Route::get('/upstox/top-losers', [UpstoxController::class, 'getTopLosers']);
    Route::get('/upstox/market-indices', [UpstoxController::class, 'getMarketIndices']);
    Route::get('/upstox/live-stock-data', [UpstoxController::class, 'getLiveStockData']);

    Route::get('/upstox/v3/health', [\App\Http\Controllers\UpstoxAnalyticsController::class, 'health']);
    Route::get('/upstox/v3/quotes', [\App\Http\Controllers\UpstoxAnalyticsController::class, 'quotes']);
    Route::get('/upstox/v3/option-chain/{symbol}', [\App\Http\Controllers\UpstoxAnalyticsController::class, 'optionChain']);
    Route::get('/upstox/v3/option-contracts/{symbol}', [\App\Http\Controllers\UpstoxAnalyticsController::class, 'optionContracts']);
    Route::get('/upstox/v3/candles/intraday/{symbol}', [\App\Http\Controllers\UpstoxAnalyticsController::class, 'intradayCandles']);
    Route::get('/upstox/v3/candles/historical/{symbol}', [\App\Http\Controllers\UpstoxAnalyticsController::class, 'historicalCandles']);
});

// Admin-only: analytics, payment collectors, backups
Route::middleware(['auth:api', 'admin'])->group(function () {
    Route::get('/analytics', [AnalyticsController::class, 'getAnalyticsData']);

    Route::apiResource('admin-payment-collectors', AdminPaymentCollectorController::class);
    Route::patch('/admin-payment-collectors/{id}/primary', [AdminPaymentCollectorController::class, 'markAsPrimary']);
    Route::patch('/admin-payment-collectors/{id}/toggle-status', [AdminPaymentCollectorController::class, 'toggleStatus']);

    Route::get('/backups', [BackupController::class, 'index']);
    Route::post('/backups/create', [BackupController::class, 'create']);
    Route::get('/backups/{backupId}/download', [BackupController::class, 'download']);
    Route::post('/backups/{backupId}/restore', [BackupController::class, 'restore']);
    Route::delete('/backups/{backupId}', [BackupController::class, 'delete']);
});

// AI Trading API Routes (auth + ownership checks in controller)
Route::middleware('auth:api')->group(function() {
    Route::get('/ai-predictions/today', [\App\Http\Controllers\AiPredictionController::class, 'today']);

    Route::post('/ai-trading/execute-trade', [AITradingController::class, 'executeTrade']);
    Route::post('/ai-trading/place-stock-order', [AITradingController::class, 'placeStockOrder']);
    Route::get('/ai-trading/debug-balance', [AITradingController::class, 'debugBalance']);
    Route::get('/ai-trading/user-orders/{userId}', [AITradingController::class, 'getUserOrders']);
    Route::get('/ai-trading/user-balance/{userId}', [AITradingController::class, 'getUserBalance']);
    Route::patch('/ai-trading/orders/{orderId}/cancel', [AITradingController::class, 'cancelOrder']);
    Route::post('/ai-trading/orders/{orderId}/exit', [AITradingController::class, 'exitTrade']);
    Route::get('/ai-trading/orders/{orderId}/details', [AITradingController::class, 'getTradeDetails']);
    Route::get('/ai-trading/users/{userId}/live-pnl', [AITradingController::class, 'getLivePnL']);
    Route::get('/ai-trading/market-status', [AITradingController::class, 'getMarketStatus']);

    Route::get('/segment-requests/my', [\App\Http\Controllers\SegmentRequestController::class, 'mySegments']);
    Route::post('/segment-requests', [\App\Http\Controllers\SegmentRequestController::class, 'requestActivation']);
});

// AI Trading / segments — admin only
Route::middleware(['auth:api', 'admin'])->group(function () {
    Route::get('/ai-predictions/admin', [\App\Http\Controllers\AiPredictionController::class, 'adminIndex']);
    Route::post('/ai-predictions/generate', [\App\Http\Controllers\AiPredictionController::class, 'generate']);

    Route::post('/ai-trading/add-initial-funds', [AITradingController::class, 'addInitialFunds']);
    Route::get('/ai-trading/orders', [AITradingController::class, 'getAllOrders']);
    Route::get('/ai-trading/stats', [AITradingController::class, 'getTradingStats']);

    Route::get('/admin/segment-requests', [\App\Http\Controllers\SegmentRequestController::class, 'adminIndex']);
    Route::get('/admin/segment-requests/{id}/statement', [\App\Http\Controllers\SegmentRequestController::class, 'viewStatement']);
    Route::post('/admin/segment-requests/{id}/approve', [\App\Http\Controllers\SegmentRequestController::class, 'approve']);
    Route::post('/admin/segment-requests/{id}/reject', [\App\Http\Controllers\SegmentRequestController::class, 'reject']);
});






