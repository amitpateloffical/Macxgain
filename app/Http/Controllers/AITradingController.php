<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use App\Models\User;
use App\Support\TradingLeverage;

class AITradingController extends Controller
{
    private function leverageForOptionType(?string $optionType): float
    {
        return TradingLeverage::forOptionType($optionType);
    }

    /** Required margin = full order value ÷ leverage (rounded to paise). */
    private function requiredMargin(float $orderValue, ?string $optionType): float
    {
        return TradingLeverage::requiredMargin($orderValue, $optionType);
    }

    private function walletTotalBalance(int $userId): float
    {
        $total = DB::table('wallet_transactions')
            ->where('user_id', $userId)
            ->orderBy('created_at', 'desc')
            ->value('running_balance');

        return (float) ($total ?? 0);
    }

    /** Sum of leveraged margins locked by open (COMPLETED) positions. */
    private function blockedMarginForUser(int $userId): float
    {
        $orders = DB::table('ai_trading_orders')
            ->where('user_id', $userId)
            ->where('status', 'COMPLETED')
            ->get(['total_amount', 'option_type']);

        $sum = 0.0;
        foreach ($orders as $order) {
            $sum += $this->requiredMargin((float) $order->total_amount, $order->option_type ?? null);
        }

        return round($sum, 2);
    }

    private function availableBalanceForUser(int $userId): array
    {
        $totalBalance = $this->walletTotalBalance($userId);
        $blockedAmount = $this->blockedMarginForUser($userId);
        $availableBalance = round($totalBalance - $blockedAmount, 2);

        return [
            'total_balance' => $totalBalance,
            'blocked_amount' => $blockedAmount,
            'available_balance' => $availableBalance,
            'options_leverage' => TradingLeverage::options(),
            'cash_leverage' => TradingLeverage::cash(),
        ];
    }

    /**
     * Check if market is currently open
     */
    private function isMarketOpen(): bool
    {
        try {
            // Use the same logic as MarketStatusService for consistency
            $currentTime = now('Asia/Kolkata');
            $currentHour = $currentTime->hour;
            $currentMinute = $currentTime->minute;
            $currentTimeMinutes = $currentHour * 60 + $currentMinute;
            
            // Market hours: 9:00 AM to 3:45 PM IST
            $marketOpenTime = 9 * 60; // 9:00 AM (pre-market counts as live)
            $marketCloseTime = 15 * 60 + 45; // 3:45 PM
            
            // Check if it's a weekday (Monday to Friday)
            $isWeekday = $currentTime->dayOfWeek >= 1 && $currentTime->dayOfWeek <= 5;
            
            // Check if current time is within market hours
            $isWithinHours = $currentTimeMinutes >= $marketOpenTime && $currentTimeMinutes <= $marketCloseTime;
            
            // Market is open if: it's weekday AND within hours
            return $isWeekday && $isWithinHours;
            
        } catch (\Exception $e) {
            Log::error('Error checking market status: ' . $e->getMessage());
            return false; // Default to closed if error
        }
    }

    /**
     * Execute a trade for a user
     */
    private function checkKycApproved(int $userId): ?JsonResponse
    {
        $user = User::find($userId);
        if (!$user || $user->is_admin) {
            return null;
        }

        $status = $user->kyc_status ?? 'not_submitted';
        if ($status === 'approved') {
            return null;
        }

        $msg = match ($status) {
            'pending' => 'Your KYC verification is under review. Trading will be enabled once verified.',
            'rejected' => 'Your KYC verification failed. Please complete your KYC to start trading.',
            default => 'Please complete your KYC to start trading.',
        };

        return response()->json([
            'success' => false,
            'kyc_status' => $status,
            'message' => $msg,
        ], 403);
    }

    /** Non-admins may only act on their own user_id / orders. */
    private function assertSameUserOrAdmin(int $targetUserId): ?JsonResponse
    {
        $actor = auth()->user();
        if (!$actor) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }
        if ((bool) ($actor->is_admin ?? false)) {
            return null;
        }
        if ((int) $actor->id !== (int) $targetUserId) {
            return response()->json([
                'success' => false,
                'message' => 'You are not allowed to access this user.',
            ], 403);
        }
        return null;
    }

    public function executeTrade(Request $request): JsonResponse
    {
        try {
            if (!$this->isMarketOpen()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Trading is only allowed during market hours (9:00 AM - 3:45 PM IST, Monday-Friday)',
                    'market_status' => 'CLOSED'
                ], 400);
            }

            $validator = Validator::make($request->all(), [
                'user_id' => 'required|integer|exists:users,id',
                'stock_symbol' => 'required|string|max:50',
                'option_type' => 'required|string|in:CALL,PUT',
                'action' => 'required|string|in:BUY,SELL',
                'strike_price' => 'required|numeric|min:0.01',
                'unit_price' => 'required|numeric|min:0.01',
                'lot_size' => 'required|integer|min:1|max:1000',
                'quantity' => 'required|integer|min:1|max:1000',
                'total_amount' => 'required|numeric|min:0.01'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            if ($kycError = $this->checkKycApproved((int) $request->user_id)) {
                return $kycError;
            }

            $userId = (int) $request->input('user_id');
            if ($deny = $this->assertSameUserOrAdmin($userId)) {
                return $deny;
            }
            $stockSymbol = $request->input('stock_symbol');
            $optionType = $request->input('option_type');
            $action = $request->input('action');
            $strikePrice = $request->input('strike_price');
            $unitPrice = $request->input('unit_price');
            $lotSize = $request->input('lot_size');
            $quantity = $request->input('quantity');
            $totalAmount = $request->input('total_amount');
            $placedBy = $this->resolveOrderPlacedBy($request, $userId);

            // Check user exists
            $user = DB::table('users')->where('id', $userId)->first();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            $balances = $this->availableBalanceForUser((int) $userId);
            $totalBalance = $balances['total_balance'];
            $blockedAmount = $balances['blocked_amount'];
            $availableBalance = $balances['available_balance'];
            $leverage = $this->leverageForOptionType($optionType);
            $marginRequired = $this->requiredMargin((float) $totalAmount, $optionType);

            if ($availableBalance < $marginRequired) {
                $shortfall = max(0, $marginRequired - $availableBalance);
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient margin. Required: ₹' . number_format($marginRequired, 2)
                        . ' (' . rtrim(rtrim(number_format($leverage, 1), '0'), '.') . 'x). Available: ₹'
                        . number_format($availableBalance, 2) . '. Please add ₹' . number_format(ceil($shortfall), 0) . '.',
                    'margin_required' => $marginRequired,
                    'available_balance' => $availableBalance,
                    'leverage' => $leverage,
                    'order_value' => (float) $totalAmount,
                ], 400);
            }

            // Start database transaction
            DB::beginTransaction();

            try {
                // Create trade order
                $orderId = DB::table('ai_trading_orders')->insertGetId([
                    'user_id' => $userId,
                    'stock_symbol' => $stockSymbol,
                    'option_type' => $optionType,
                    'action' => $action,
                    'strike_price' => $strikePrice,
                    'unit_price' => $unitPrice,
                    'lot_size' => $lotSize,
                    'quantity' => $quantity,
                    'total_amount' => $totalAmount,
                    'status' => 'COMPLETED',
                    'placed_by' => $placedBy,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                // Block leveraged margin only (full premium stays on the order for P&L)
                DB::table('wallet_transactions')->insert([
                    'user_id' => $userId,
                    'transaction_code' => 'AI_TRADE_BLOCK_' . $orderId,
                    'type' => 'block',
                    'amount' => $marginRequired,
                    'running_balance' => $totalBalance, // Balance stays same
                    'remark' => "AI Trading Block: {$action} {$quantity} {$optionType} {$stockSymbol} @ ₹{$strikePrice} (Order ₹{$totalAmount}, Margin ₹{$marginRequired} @ {$leverage}x)",
                    'approved_by' => auth()->id() ?? 1, // Admin who executed the trade
                    'approved_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                DB::commit();

                Log::info("AI Trading order executed", [
                    'order_id' => $orderId,
                    'user_id' => $userId,
                    'stock_symbol' => $stockSymbol,
                    'option_type' => $optionType,
                    'action' => $action,
                    'total_amount' => $totalAmount
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Trade executed successfully',
                    'order_id' => $orderId,
                    'data' => [
                        'order_id' => $orderId,
                        'stock_symbol' => $stockSymbol,
                        'option_type' => $optionType,
                        'action' => $action,
                        'strike_price' => $strikePrice,
                        'unit_price' => $unitPrice,
                        'lot_size' => $lotSize,
                        'quantity' => $quantity,
                        'total_amount' => $totalAmount,
                        'status' => 'COMPLETED',
                        'created_at' => now()->toISOString()
                    ]
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('Error executing AI trade: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to execute trade',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Place a stock order (direct stock purchase/sale)
     */
    public function placeStockOrder(Request $request): JsonResponse
    {
        try {
            if (!$this->isMarketOpen()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Trading is only allowed during market hours (9:00 AM - 3:45 PM IST, Monday-Friday)',
                    'market_status' => 'CLOSED'
                ], 400);
            }

            $validator = Validator::make($request->all(), [
                'stock_symbol' => 'required|string|max:50',
                'action' => 'required|string|in:BUY,SELL',
                'quantity' => 'required|integer|min:1|max:10000',
                'unit_price' => 'required|numeric|min:0.01',
                'user_id' => 'required|integer|exists:users,id'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            if ($kycError = $this->checkKycApproved((int) $request->user_id)) {
                return $kycError;
            }

            $stockSymbol = $request->input('stock_symbol');
            $action = $request->input('action');
            $quantity = $request->input('quantity');
            $unitPrice = $request->input('unit_price');
            
            // Calculate total amount from quantity * unit price
            $totalAmount = $quantity * $unitPrice;
            
            // Validate calculated total amount
            if ($totalAmount <= 0) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid total amount calculated. Please check quantity and unit price.'
                ], 400);
            }
            
            // Log the calculation for debugging
            Log::info('Stock order calculation', [
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'calculated_total' => $totalAmount,
                'stock_symbol' => $stockSymbol
            ]);

            // Get user ID from request (selected user)
            $userId = (int) $request->input('user_id');
            if ($deny = $this->assertSameUserOrAdmin($userId)) {
                return $deny;
            }

            $authenticatedUserId = auth()->id();
            if (!$authenticatedUserId) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            Log::info('User IDs for stock order', [
                'selected_user_id' => $userId,
                'authenticated_user_id' => $authenticatedUserId
            ]);

            // Check user exists
            $user = DB::table('users')->where('id', $userId)->first();
            if (!$user) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not found'
                ], 404);
            }

            $balances = $this->availableBalanceForUser($userId);
            $totalBalance = $balances['total_balance'];
            $blockedAmount = $balances['blocked_amount'];
            $availableBalance = $balances['available_balance'];
            $leverage = $this->leverageForOptionType('STOCK');
            $marginRequired = $this->requiredMargin((float) $totalAmount, 'STOCK');

            Log::info('Wallet balance (cash leverage)', [
                'user_id' => $userId,
                'total_balance' => $totalBalance,
                'blocked_margin' => $blockedAmount,
                'available_balance' => $availableBalance,
                'order_value' => $totalAmount,
                'margin_required' => $marginRequired,
                'leverage' => $leverage,
            ]);

            if ($availableBalance < $marginRequired) {
                $shortfall = max(0, $marginRequired - $availableBalance);
                return response()->json([
                    'success' => false,
                    'message' => 'Insufficient margin. Required: ₹' . number_format($marginRequired, 2)
                        . ' (' . rtrim(rtrim(number_format($leverage, 1), '0'), '.') . 'x). Available: ₹'
                        . number_format($availableBalance, 2) . '. Please add ₹' . number_format(ceil($shortfall), 0) . '.',
                    'margin_required' => $marginRequired,
                    'available_balance' => $availableBalance,
                    'leverage' => $leverage,
                    'order_value' => (float) $totalAmount,
                ], 400);
            }

            // Start database transaction
            DB::beginTransaction();

            try {
                $placedBy = $this->resolveOrderPlacedBy($request, (int) $userId);

                // Create stock order
                $orderId = DB::table('ai_trading_orders')->insertGetId([
                    'user_id' => $userId,
                    'stock_symbol' => $stockSymbol,
                    'option_type' => 'STOCK', // Mark as stock order
                    'action' => $action,
                    'strike_price' => 0, // No strike price for stocks
                    'unit_price' => $unitPrice,
                    'lot_size' => 1, // 1 share per lot for stocks
                    'quantity' => $quantity,
                    'total_amount' => $totalAmount,
                    'status' => 'COMPLETED',
                    'placed_by' => $placedBy,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                // Block leveraged margin only (order value stays on the order for P&L)
                DB::table('wallet_transactions')->insert([
                    'user_id' => $userId,
                    'transaction_code' => 'STOCK_ORDER_' . $orderId,
                    'type' => 'block',
                    'amount' => $marginRequired,
                    'running_balance' => $totalBalance, // Balance stays same
                    'remark' => "Stock Order: {$action} {$quantity} shares of {$stockSymbol} @ ₹{$unitPrice} (Order ₹{$totalAmount}, Margin ₹{$marginRequired} @ {$leverage}x)",
                    'approved_by' => $userId, // Self-approved for stock orders
                    'approved_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                DB::commit();

                Log::info("Stock order placed", [
                    'order_id' => $orderId,
                    'user_id' => $userId,
                    'stock_symbol' => $stockSymbol,
                    'action' => $action,
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total_amount' => $totalAmount
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Stock order placed successfully',
                    'order_id' => $orderId,
                    'data' => [
                        'order_id' => $orderId,
                        'stock_symbol' => $stockSymbol,
                        'action' => $action,
                        'quantity' => $quantity,
                        'unit_price' => $unitPrice,
                        'total_amount' => $totalAmount,
                        'calculation' => "{$quantity} shares × ₹{$unitPrice} = ₹{$totalAmount}",
                        'status' => 'COMPLETED',
                        'created_at' => now()->toISOString()
                    ]
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('Error placing stock order: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to place stock order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Add initial funds for testing purposes (admin only)
     */
    public function addInitialFunds(Request $request): JsonResponse
    {
        try {
            $actor = auth()->user();
            if (!$actor) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }
            if (!(bool) ($actor->is_admin ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized'
                ], 403);
            }

            $validator = Validator::make($request->all(), [
                'amount' => 'required|numeric|min:100|max:100000'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Validation failed',
                    'errors' => $validator->errors()
                ], 400);
            }

            $userId = (int) $actor->id;
            if ($kycError = $this->checkKycApproved($userId)) {
                return $kycError;
            }

            $amount = $request->input('amount');

            // Check if user already has wallet transactions
            $existingTransaction = DB::table('wallet_transactions')
                ->where('user_id', $userId)
                ->exists();

            if ($existingTransaction) {
                return response()->json([
                    'success' => false,
                    'message' => 'User already has wallet transactions. Use fund adjustment instead.'
                ], 400);
            }

            // Start database transaction
            DB::beginTransaction();

            try {
                // Create initial wallet transaction
                DB::table('wallet_transactions')->insert([
                    'user_id' => $userId,
                    'transaction_code' => 'INITIAL_FUNDS_' . time() . '_' . $userId,
                    'type' => 'credit',
                    'amount' => $amount,
                    'running_balance' => $amount,
                    'remark' => "Initial funds added for testing - ₹{$amount}",
                    'approved_by' => $userId,
                    'approved_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                // Note: User's total_balance is calculated dynamically from wallet_transactions
                // No need to update users table as it's handled by the User model's getTotalBalanceAttribute()

                DB::commit();

                Log::info("Initial funds added", [
                    'user_id' => $userId,
                    'amount' => $amount
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Initial funds added successfully',
                    'data' => [
                        'amount' => $amount,
                        'new_balance' => $amount
                    ]
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('Error adding initial funds: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to add initial funds',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Debug balance information
     */
    public function debugBalance(): JsonResponse
    {
        try {
            $userId = auth()->id();
            if (!$userId) {
                return response()->json([
                    'success' => false,
                    'message' => 'User not authenticated'
                ], 401);
            }

            // Never expose password hashes or full PII dumps from debug
            $walletTransactions = DB::table('wallet_transactions')
                ->where('user_id', $userId)
                ->orderByDesc('id')
                ->limit(50)
                ->get(['id', 'type', 'amount', 'running_balance', 'remark', 'transaction_code', 'created_at']);

            $user = DB::table('users')->where('id', $userId)->first([
                'id', 'name', 'email', 'phone', 'status', 'kyc_status', 'is_admin',
            ]);

            $activeTrades = DB::table('ai_trading_orders')
                ->where('user_id', $userId)
                ->where('status', 'COMPLETED')
                ->get(['id', 'stock_symbol', 'option_type', 'action', 'total_amount', 'unit_price', 'status', 'created_at']);

            $balances = $this->availableBalanceForUser((int) $userId);
            $totalBalance = $balances['total_balance'];
            $blockedAmount = $balances['blocked_amount'];
            $availableBalance = $balances['available_balance'];

            return response()->json([
                'success' => true,
                'debug_info' => [
                    'user_id' => $userId,
                    'user_info' => $user,
                    'wallet_transactions_count' => $walletTransactions->count(),
                    'wallet_transactions' => $walletTransactions->toArray(),
                    'total_balance_from_wallet' => $totalBalance,
                    'active_trades_count' => $activeTrades->count(),
                    'active_trades' => $activeTrades->toArray(),
                    'blocked_amount' => $blockedAmount,
                    'available_balance' => $availableBalance,
                    'options_leverage' => $balances['options_leverage'],
                    'cash_leverage' => $balances['cash_leverage'],
                    'calculation' => "Total: ₹{$totalBalance} - Blocked margin: ₹{$blockedAmount} = Available: ₹{$availableBalance}"
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error in debug balance: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to debug balance',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's trading orders
     */
    public function getUserOrders($userId): JsonResponse
    {
        try {
            if ($deny = $this->assertSameUserOrAdmin((int) $userId)) {
                return $deny;
            }

            $orders = DB::table('ai_trading_orders')
            ->select(
                'ai_trading_orders.*',
            )
                ->where('user_id', $userId)
                ->orderBy('created_at', 'desc')
                ->get();

            return response()->json([
                'success' => true,
                'orders' => $orders,
                'total' => $orders->count()
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching user orders: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get all trading orders (admin view)
     */
    public function getAllOrders(Request $request): JsonResponse
    {
        try {
            $actor = auth()->user();
            if (!$actor || !(bool) ($actor->is_admin ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            $page = $request->input('page', 1);
            $limit = $request->input('limit', 20);
            $userId = $request->input('user_id');
            $status = $request->input('status');

            $query = DB::table('ai_trading_orders')
                ->join('users', 'ai_trading_orders.user_id', '=', 'users.id')
                ->select(
                    'ai_trading_orders.*',
                    'users.name as user_name',
                    'users.email as user_email'
                );

            if ($userId) {
                $query->where('ai_trading_orders.user_id', $userId);
            }

            if ($status) {
                $query->where('ai_trading_orders.status', $status);
            }

            $total = $query->count();
            $orders = $query->orderBy('ai_trading_orders.created_at', 'desc')
                ->offset(($page - 1) * $limit)
                ->limit($limit)
                ->get();

            return response()->json([
                'success' => true,
                'orders' => $orders,
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $limit,
                    'total' => $total,
                    'last_page' => ceil($total / $limit)
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching all orders: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch orders',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Cancel a trading order
     */
    public function cancelOrder($orderId): JsonResponse
    {
        try {
            $order = DB::table('ai_trading_orders')->where('id', $orderId)->first();
            
            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found'
                ], 404);
            }

            if ($deny = $this->assertSameUserOrAdmin((int) $order->user_id)) {
                return $deny;
            }

            if ($order->status !== 'PENDING') {
                return response()->json([
                    'success' => false,
                    'message' => 'Order cannot be cancelled'
                ], 400);
            }

            DB::beginTransaction();

            try {
                // Update order status
                DB::table('ai_trading_orders')
                    ->where('id', $orderId)
                    ->update([
                        'status' => 'CANCELLED',
                        'updated_at' => now()
                    ]);

                // Refund user balance
                DB::table('users')
                    ->where('id', $order->user_id)
                    ->increment('balance', $order->total_amount);

                // Create refund transaction
                DB::table('transactions')->insert([
                    'user_id' => $order->user_id,
                    'type' => 'AI_TRADING_REFUND',
                    'amount' => $order->total_amount,
                    'description' => "AI Trading Order Cancelled: #{$orderId}",
                    'status' => 'COMPLETED',
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                DB::commit();

                return response()->json([
                    'success' => true,
                    'message' => 'Order cancelled successfully'
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('Error cancelling order: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to cancel order',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get user's current wallet balance (excluding blocked amounts)
     */
    public function getUserBalance($userId): JsonResponse
    {
        try {
            if ($deny = $this->assertSameUserOrAdmin((int) $userId)) {
                return $deny;
            }

            Log::info('Getting balance for user', [
                'requested_user_id' => $userId,
                'authenticated_user_id' => auth()->id()
            ]);

            $balances = $this->availableBalanceForUser((int) $userId);
            $availableBalance = $balances['available_balance'];
            $totalBalance = $balances['total_balance'];
            $blockedAmount = $balances['blocked_amount'];

            return response()->json([
                'success' => true,
                'balance' => floatval($availableBalance),
                'total_balance' => floatval($totalBalance),
                'blocked_amount' => floatval($blockedAmount),
                'options_leverage' => $balances['options_leverage'],
                'cash_leverage' => $balances['cash_leverage'],
                'formatted_balance' => '₹' . number_format($availableBalance, 2),
                'formatted_total_balance' => '₹' . number_format($totalBalance, 2),
                'formatted_blocked_amount' => '₹' . number_format($blockedAmount, 2)
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching user balance: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch user balance',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Exit/Close a trade
     */
    public function exitTrade(Request $request, $orderId): JsonResponse
    {
        try {
            if (!$this->isMarketOpen()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Trade exit is only allowed during market hours (9:00 AM - 3:45 PM IST, Monday-Friday)',
                    'market_status' => 'CLOSED'
                ], 400);
            }

            $order = DB::table('ai_trading_orders')
                ->where('id', $orderId)
                ->where('status', 'COMPLETED')
                ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found or already closed'
                ], 404);
            }

            $actor = auth()->user();
            $isAdminActor = $actor && (bool) ($actor->is_admin ?? false);

            // AI-managed positions: only AI desk (admin) may exit — never show/allow user exit
            if (strtolower((string) ($order->placed_by ?? 'user')) === 'ai' && !$isAdminActor) {
                return response()->json([
                    'success' => false,
                    'message' => 'This order was placed by AI. Manual exit is unavailable. The position will be closed automatically once the AI strategy books a profit.',
                    'placed_by' => 'ai',
                ], 403);
            }

            if ($actor && !$isAdminActor && (int) $actor->id !== (int) $order->user_id) {
                return response()->json([
                    'success' => false,
                    'message' => 'You are not allowed to exit this order.',
                ], 403);
            }

            // exit_unit_price = premium/share (or stock LTP); exit_price = unit × lot_size (per qty)
            $lotSize = max(1, (int) ($order->lot_size ?? 1));
            $exitUnitPrice = $request->input('exit_unit_price');
            $exitPrice = $request->input('exit_price');
            $optionType = strtoupper(trim((string) ($order->option_type ?? '')));
            $isStock = in_array($optionType, ['STOCK', 'EQ', ''], true);

            if ($exitUnitPrice !== null && $exitUnitPrice !== '' && ($exitPrice === null || $exitPrice === '')) {
                $exitPrice = (float) $exitUnitPrice * $lotSize;
            } elseif (($exitUnitPrice === null || $exitUnitPrice === '') && $exitPrice !== null && $exitPrice !== '') {
                $exitUnitPrice = (float) $exitPrice / $lotSize;
            }

            if ($exitUnitPrice !== null && $exitUnitPrice !== '' && $exitPrice !== null && $exitPrice !== '') {
                $currentPrice = (float) $exitPrice;
                Log::info('Using provided exit prices', [
                    'order_id' => $orderId,
                    'exit_unit_price' => $exitUnitPrice,
                    'exit_price' => $exitPrice,
                ]);
            } else {
                // Live mark: stock LTP or option premium from option_chains
                if ($isStock) {
                    $markUnit = $this->getCurrentMarketPrice($order->stock_symbol);
                } else {
                    $markUnit = $this->resolveOptionPremiumLtp(
                        (string) $order->stock_symbol,
                        (float) $order->strike_price,
                        $optionType
                    );
                }

                if ($markUnit === null || (float) $markUnit <= 0) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Unable to fetch current market price. Please provide exit unit price.',
                    ], 400);
                }

                $exitUnitPrice = (float) $markUnit;
                $exitPrice = $exitUnitPrice * $lotSize;
                $currentPrice = (float) $exitPrice;
            }

            // exit_price is per-lot total (unit × lot_size); order total_amount = entry unit × lot_size × quantity
            $exitUnitPrice = round((float) $exitUnitPrice, 4);
            $exitPrice = round((float) $exitPrice, 4);
            $currentPrice = round((float) $currentPrice, 4);
            $pnl = round(((float) $exitPrice * (int) $order->quantity) - (float) $order->total_amount, 2);
            
            // Start database transaction
            DB::beginTransaction();

            try {
                // Update order status to closed and store exit_unit_price
                DB::table('ai_trading_orders')
                    ->where('id', $orderId)
                    ->update([
                        'status' => 'CLOSED',
                        'exit_price' => $currentPrice,
                        'exit_unit_price' => $exitUnitPrice ?? null,
                        'pnl' => $pnl,
                        'closed_at' => now(),
                        'updated_at' => now()
                    ]);

                // Get user's current total balance
                $currentTotalBalance = DB::table('wallet_transactions')
                    ->where('user_id', $order->user_id)
                    ->orderByDesc('id')
                    ->value('running_balance');

                // Calculate final balance: unblocked amount is exit_amount; for options, use provided exit_price if any
                $blockedAmount = (float) $order->total_amount; // Amount that was blocked
                $effectiveExitPrice = (float) ($exitPrice ?? $currentPrice); // total exit per qty unit
                $exitAmount = round($effectiveExitPrice * (int) $order->quantity, 2);
                $finalBalance = round(((float) $currentTotalBalance - $blockedAmount) + $exitAmount, 2);

                // Create wallet transaction for trade exit (unblock + P&L)
                DB::table('wallet_transactions')->insert([
                    'user_id' => $order->user_id,
                    'transaction_code' => 'AI_TRADE_EXIT_' . $orderId,
                    'type' => 'unblock',
                    'amount' => $exitAmount, // Return actual exit proceeds
                    'running_balance' => $finalBalance,
                    'remark' => "AI Trading Exit: Order #{$orderId} - Exit @ ₹{$effectiveExitPrice} × {$order->quantity} = ₹{$exitAmount}",
                    'approved_by' => auth()->id() ?? 1,
                    'approved_at' => now(),
                    'created_at' => now(),
                    'updated_at' => now()
                ]);

                DB::commit();

                Log::info("AI Trading order exited", [
                    'order_id' => $orderId,
                    'user_id' => $order->user_id,
                    'exit_price' => $currentPrice,
                    'pnl' => $pnl,
                    'new_balance' => $finalBalance
                ]);

                return response()->json([
                    'success' => true,
                    'message' => 'Trade exited successfully',
                    'data' => [
                        'order_id' => $orderId,
                        'exit_price' => $currentPrice,
                        'exit_unit_price' => $exitUnitPrice ?? null,
                        'pnl' => $pnl,
                        'new_balance' => $finalBalance,
                        'pnl_type' => $pnl >= 0 ? 'profit' : 'loss'
                    ]
                ]);

            } catch (\Exception $e) {
                DB::rollBack();
                throw $e;
            }

        } catch (\Exception $e) {
            Log::error('Error exiting trade: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to exit trade',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get current market price for a stock
     */
    private function getCurrentMarketPrice($symbol)
    {
        try {
            $symbol = trim((string) $symbol);
            $aliases = array_values(array_unique(array_filter([
                $symbol,
                strtoupper($symbol),
                $this->normalizeOptionUnderlying($symbol),
            ])));

            // Cache first
            $cachedData = Cache::get('truedata_live_data', []);
            foreach ($aliases as $key) {
                if (isset($cachedData[$key]['ltp']) && (float) $cachedData[$key]['ltp'] > 0) {
                    return (float) $cachedData[$key]['ltp'];
                }
            }

            // Local market_data table (same source as live P&L)
            $row = DB::table('market_data')
                ->whereIn('symbol', $aliases)
                ->orderByDesc('updated_at')
                ->first(['ltp']);
            if ($row && (float) ($row->ltp ?? 0) > 0) {
                return (float) $row->ltp;
            }

            Log::warning("No price found for symbol: {$symbol}");
            return null;
        } catch (\Exception $e) {
            Log::error('Error fetching market price for ' . $symbol . ': ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Calculate P&L for an option trade using real option chain prices
     */
    private function calculatePnL($order, $currentPrice)
    {
        try {
            $strikePrice = $order->strike_price;
            $quantity = $order->quantity;
            $optionType = $order->option_type;
            $action = $order->action;
            $entryPremium = $order->total_amount / $quantity; // Premium per share at entry
            $stockSymbol = $order->stock_symbol;

            // Try to get current option price from option chain data
            $currentOptionPrice = $this->getCurrentOptionPrice($stockSymbol, $strikePrice, $optionType, $currentPrice);
            
            if ($currentOptionPrice !== null && $currentOptionPrice > 0) {
                // Use real option price for calculation
                Log::info("Using real option price for P&L calculation", [
                    'symbol' => $stockSymbol,
                    'strike' => $strikePrice,
                    'type' => $optionType,
                    'action' => $action,
                    'entry_premium' => $entryPremium,
                    'current_option_price' => $currentOptionPrice,
                    'quantity' => $quantity
                ]);
                
                $netPnL = $this->calculatePnLWithOptionPrice($order, $currentOptionPrice);
                
                Log::info("Real-time P&L calculation result", [
                    'symbol' => $stockSymbol,
                    'strike' => $strikePrice,
                    'type' => $optionType,
                    'action' => $action,
                    'entry_premium' => $entryPremium,
                    'current_option_price' => $currentOptionPrice,
                    'quantity' => $quantity,
                    'pnl' => $netPnL
                ]);

                return round($netPnL, 2);
            } else {
                // Fallback to intrinsic value calculation if option price not available
                Log::info("Option price not available, using intrinsic value calculation");
                return $this->calculateIntrinsicPnL($order, $currentPrice);
            }

        } catch (\Exception $e) {
            Log::error("Error in P&L calculation: " . $e->getMessage());
            // Fallback to intrinsic value calculation
            return $this->calculateIntrinsicPnL($order, $currentPrice);
        }
    }

    /**
     * Get current option price from option chain data
     */
    private function getCurrentOptionPrice($stockSymbol, $strikePrice, $optionType, $currentPrice)
    {
        try {
            $ltp = $this->resolveOptionPremiumLtp((string) $stockSymbol, (float) $strikePrice, (string) $optionType);
            if ($ltp !== null && $ltp > 0) {
                return $ltp;
            }
            Log::warning("Option premium not found for {$optionType} strike {$strikePrice} ({$stockSymbol})");
            return null;
        } catch (\Exception $e) {
            Log::error("Error getting current option price: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Calculate P&L using real option prices
     */
    private function calculatePnLWithOptionPrice($order, $currentOptionPrice)
    {
        $strikePrice = $order->strike_price;
        $quantity = $order->quantity;
        $optionType = $order->option_type;
        $action = $order->action;
        $entryPremium = $order->total_amount / $quantity; // Premium per share at entry
        
        if ($action === 'BUY') {
            // Bought option: P&L = (Current Option Price - Entry Premium) * Quantity
            $pnlPerShare = $currentOptionPrice - $entryPremium;
            $netPnL = $pnlPerShare * $quantity;
        } else {
            // Sold option: P&L = (Entry Premium - Current Option Price) * Quantity
            $pnlPerShare = $entryPremium - $currentOptionPrice;
            $netPnL = $pnlPerShare * $quantity;
        }
        
        return $netPnL;
    }

    /**
     * Fallback P&L calculation using intrinsic value (old method)
     */
    private function calculateIntrinsicPnL($order, $currentPrice)
    {
        $strikePrice = $order->strike_price;
        $quantity = $order->quantity;
        $optionType = $order->option_type;
        $action = $order->action;
        $premiumPaid = $order->total_amount; // Total amount paid/received for the option

        // For CALL options
        if ($optionType === 'CALL') {
            if ($action === 'BUY') {
                // Bought CALL: Profit if current price > strike price
                $intrinsicValue = max(0, $currentPrice - $strikePrice);
                $grossPnL = $intrinsicValue * $quantity;
                $netPnL = $grossPnL - $premiumPaid; // Subtract premium paid
            } else {
                // Sold CALL: Profit if current price < strike price
                $intrinsicValue = max(0, $currentPrice - $strikePrice);
                $grossPnL = $intrinsicValue * $quantity;
                $netPnL = $premiumPaid - $grossPnL; // Premium received minus loss
            }
        }
        // For PUT options
        else {
            if ($action === 'BUY') {
                // Bought PUT: Profit if current price < strike price
                $intrinsicValue = max(0, $strikePrice - $currentPrice);
                $grossPnL = $intrinsicValue * $quantity;
                $netPnL = $grossPnL - $premiumPaid; // Subtract premium paid
            } else {
                // Sold PUT: Profit if current price > strike price
                $intrinsicValue = max(0, $strikePrice - $currentPrice);
                $grossPnL = $intrinsicValue * $quantity;
                $netPnL = $premiumPaid - $grossPnL; // Premium received minus loss
            }
        }

        return round($netPnL, 2);
    }

    /**
     * Get detailed trade information with live P&L
     */
    public function getTradeDetails($orderId): JsonResponse
    {
        try {
            $order = DB::table('ai_trading_orders')
                ->where('id', $orderId)
                ->first();

            if (!$order) {
                return response()->json([
                    'success' => false,
                    'message' => 'Order not found'
                ], 404);
            }

            if ($deny = $this->assertSameUserOrAdmin((int) $order->user_id)) {
                return $deny;
            }

            $lotSize = max(1, (int) ($order->lot_size ?? 1));
            $quantity = max(1, (int) ($order->quantity ?? 1));
            $optionType = strtoupper(trim((string) ($order->option_type ?? '')));
            $isStock = in_array($optionType, ['STOCK', 'EQ', ''], true);

            $currentPrice = $this->getCurrentMarketPrice($order->stock_symbol);

            // Mark price: stock LTP or option premium from option_chains (CALL/PUT → CE/PE)
            if ($isStock) {
                $currentOptionPrice = $currentPrice;
            } else {
                $currentOptionPrice = $this->resolveOptionPremiumLtp(
                    (string) $order->stock_symbol,
                    (float) $order->strike_price,
                    $optionType
                );
            }

            $entryUnit = (float) ($order->unit_price ?? 0);
            if ($entryUnit <= 0 && $order->total_amount > 0) {
                $entryUnit = (float) $order->total_amount / ($lotSize * $quantity);
            }
            $entryPremium = $entryUnit;

            $livePnL = 0;
            if ($order->status === 'COMPLETED' && $currentOptionPrice !== null && $currentOptionPrice > 0 && $entryUnit > 0) {
                $diff = strtoupper((string) $order->action) === 'SELL'
                    ? ($entryUnit - (float) $currentOptionPrice)
                    : ((float) $currentOptionPrice - $entryUnit);
                $livePnL = $diff * $lotSize * $quantity;
            }

            $pnlPercentage = 0;
            if ($order->total_amount > 0) {
                $pnlPercentage = ($livePnL / $order->total_amount) * 100;
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'order_id' => $order->id,
                    'stock_symbol' => $order->stock_symbol,
                    'option_type' => $order->option_type,
                    'strike_price' => $order->strike_price,
                    'action' => $order->action,
                    'quantity' => $order->quantity,
                    'entry_premium' => round($entryPremium, 2),
                    'total_amount' => $order->total_amount,
                    'current_stock_price' => $currentPrice,
                    'current_option_price' => $currentOptionPrice,
                    'live_pnl' => round($livePnL, 2),
                    'pnl_percentage' => round($pnlPercentage, 2),
                    'status' => $order->status,
                    'created_at' => $order->created_at,
                    'closed_at' => $order->closed_at ?? null,
                    'exit_price' => $order->exit_price ?? null,
                    'final_pnl' => $order->pnl ?? null,
                    'exit_unit_price' => $order->exit_unit_price ?? null
                ]
            ]);

        } catch (\Exception $e) {
            Log::error("Error getting trade details: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get trade details'
            ], 500);
        }
    }

    /**
     * Get live P&L for all active trades of a user
     */
    public function getLivePnL($userId): JsonResponse
    {
        try {
            if ($deny = $this->assertSameUserOrAdmin((int) $userId)) {
                return $deny;
            }

            $activeTrades = DB::table('ai_trading_orders')
                ->where('user_id', $userId)
                ->where('status', 'COMPLETED')
                ->get();

            $totalLivePnL = 0;
            $tradeDetails = [];

            // Load latest local market prices once (zero external HTTP calls so polling never blocks)
            $cachedLive = Cache::get('truedata_live_data', []);
            $symbols = $activeTrades->pluck('stock_symbol')->unique()->values()->all();
            $dbPrices = !empty($symbols)
                ? DB::table('market_data')
                    ->whereIn('symbol', $symbols)
                    ->orderByDesc('updated_at')
                    ->get(['symbol', 'ltp'])
                    ->unique('symbol')
                    ->pluck('ltp', 'symbol')
                    ->toArray()
                : [];

            foreach ($activeTrades as $order) {
                $symbol = $order->stock_symbol;
                $currentSpot = isset($cachedLive[$symbol]['ltp'])
                    ? (float) $cachedLive[$symbol]['ltp']
                    : (isset($dbPrices[$symbol]) ? (float) $dbPrices[$symbol] : null);

                $currentUnitPrice = null;
                $optionType = strtoupper(trim((string) $order->option_type));

                if ($optionType === 'STOCK' || $optionType === '' || $optionType === 'EQ') {
                    $currentUnitPrice = $currentSpot;
                } else {
                    // Option premium from option_chains — NEVER use index/spot LTP
                    $currentUnitPrice = $this->resolveOptionPremiumLtp(
                        (string) $symbol,
                        (float) $order->strike_price,
                        $optionType
                    );
                }

                // Calculate live P&L cleanly without external network stalls
                $livePnL = 0;
                $lotSize = max(1, (int) ($order->lot_size ?? 1));
                $quantity = max(1, (int) ($order->quantity ?? 1));
                $entryUnit = (float) ($order->unit_price ?? 0);
                if ($entryUnit <= 0 && $order->total_amount > 0) {
                    $entryUnit = (float) $order->total_amount / ($lotSize * $quantity);
                }

                if ($currentUnitPrice !== null && $currentUnitPrice > 0 && $entryUnit > 0) {
                    $diff = strtoupper((string) $order->action) === 'SELL'
                        ? ($entryUnit - $currentUnitPrice)
                        : ($currentUnitPrice - $entryUnit);
                    $livePnL = $diff * $lotSize * $quantity;
                }

                $totalLivePnL += $livePnL;

                $tradeDetails[] = [
                    'order_id' => $order->id,
                    'stock_symbol' => $symbol,
                    'option_type' => $order->option_type,
                    'strike_price' => $order->strike_price,
                    'action' => $order->action,
                    'quantity' => $quantity,
                    'entry_premium' => round($entryUnit, 2),
                    'current_option_price' => $currentUnitPrice,
                    'live_pnl' => round($livePnL, 2),
                    'pnl_percentage' => $order->total_amount > 0 ? round(($livePnL / $order->total_amount) * 100, 2) : 0
                ];
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'total_live_pnl' => round($totalLivePnL, 2),
                    'active_trades_count' => count($activeTrades),
                    'trades' => $tradeDetails
                ]
            ]);

        } catch (\Exception $e) {
            Log::error("Error getting live P&L: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to get live P&L'
            ], 500);
        }
    }

    /**
     * Get market status
     */
    public function getMarketStatus(): JsonResponse
    {
        try {
            $isOpen = $this->isMarketOpen();
            $marketStatus = Cache::get('truedata_market_status', 'CLOSED');
            
            // Get current time info
            $currentTime = now('Asia/Kolkata');
            $currentTimeFormatted = $currentTime->format('H:i:s');
            $currentDate = $currentTime->format('Y-m-d');
            $dayOfWeek = $currentTime->format('l');
            
            // Calculate next market open time
            $nextOpenTime = null;
            if (!$isOpen) {
                $marketOpenTime = $currentTime->copy()->setTime(9, 0, 0);
                
                // If it's weekend or past market hours today, get next weekday
                if ($currentTime->dayOfWeek >= 6 || $currentTime->hour >= 16 || ($currentTime->hour == 15 && $currentTime->minute > 45)) {
                    $marketOpenTime = $currentTime->copy()->nextWeekday()->setTime(9, 0, 0);
                }
                
                $nextOpenTime = $marketOpenTime->format('Y-m-d H:i:s');
            }
            
            return response()->json([
                'success' => true,
                'data' => [
                    'is_open' => $isOpen,
                    'status' => $isOpen ? 'OPEN' : 'CLOSED',
                    'current_time' => $currentTimeFormatted,
                    'current_date' => $currentDate,
                    'day_of_week' => $dayOfWeek,
                    'market_status_from_cache' => $marketStatus,
                    'next_open_time' => $nextOpenTime,
                    'market_hours' => [
                        'open' => '09:00',
                        'close' => '15:45',
                        'timezone' => 'Asia/Kolkata',
                        'days' => 'Monday to Friday'
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error getting market status: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to get market status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get trading statistics
     */
    public function getTradingStats(): JsonResponse
    {
        try {
            $actor = auth()->user();
            if (!$actor || !(bool) ($actor->is_admin ?? false)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Unauthorized',
                ], 403);
            }

            $stats = [
                'total_orders' => DB::table('ai_trading_orders')->count(),
                'total_volume' => DB::table('ai_trading_orders')->sum('total_amount'),
                'completed_orders' => DB::table('ai_trading_orders')->where('status', 'COMPLETED')->count(),
                'pending_orders' => DB::table('ai_trading_orders')->where('status', 'PENDING')->count(),
                'cancelled_orders' => DB::table('ai_trading_orders')->where('status', 'CANCELLED')->count(),
                'active_traders' => DB::table('ai_trading_orders')->distinct('user_id')->count('user_id'),
                'top_stocks' => DB::table('ai_trading_orders')
                    ->select('stock_symbol', DB::raw('COUNT(*) as trade_count'), DB::raw('SUM(total_amount) as total_volume'))
                    ->groupBy('stock_symbol')
                    ->orderBy('trade_count', 'desc')
                    ->limit(10)
                    ->get()
            ];

            return response()->json([
                'success' => true,
                'stats' => $stats
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching trading stats: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch trading statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Who initiated the order: 'ai' (desk/session for a client) or 'user' (self-serve).
     * Never expose admin identity to the client UI — label as AI only.
     */
    private function resolveOrderPlacedBy(Request $request, int $targetUserId): string
    {
        $explicit = strtolower(trim((string) $request->input('placed_by', '')));
        $actor = auth()->user();
        $isAdmin = $actor && (bool) ($actor->is_admin ?? false);

        if ($explicit === 'ai' && $isAdmin) {
            return 'ai';
        }
        if ($explicit === 'user') {
            return 'user';
        }

        // Admin placing for another account → AI-managed order
        if ($isAdmin && (int) $actor->id !== $targetUserId) {
            return 'ai';
        }

        return 'user';
    }

    /**
     * Map UI symbols (NIFTY 50) to option_chains symbols (NIFTY).
     */
    private function normalizeOptionUnderlying(string $symbol): string
    {
        $s = strtoupper(trim($symbol));
        $map = [
            'NIFTY 50' => 'NIFTY',
            'NIFTY50' => 'NIFTY',
            'NIFTY BANK' => 'BANKNIFTY',
            'BANK NIFTY' => 'BANKNIFTY',
            'BANKNIFTY' => 'BANKNIFTY',
            'NIFTY FIN SERVICE' => 'FINNIFTY',
            'FINNIFTY' => 'FINNIFTY',
            'SENSEX' => 'SENSEX',
        ];
        return $map[$s] ?? $s;
    }

    /**
     * Normalize CALL/PUT/CE/PE to CE|PE for option_chains rows.
     */
    private function normalizeOptionTypeCode(string $optionType): string
    {
        $t = strtoupper(trim($optionType));
        if (in_array($t, ['CALL', 'CE', 'C'], true)) {
            return 'CE';
        }
        if (in_array($t, ['PUT', 'PE', 'P'], true)) {
            return 'PE';
        }
        return $t;
    }

    /**
     * Latest option premium (ltp) for strike+type from local option_chains table.
     */
    private function resolveOptionPremiumLtp(string $stockSymbol, float $strikePrice, string $optionType): ?float
    {
        try {
            $apiSymbol = $this->normalizeOptionUnderlying($stockSymbol);
            $typeCode = $this->normalizeOptionTypeCode($optionType);

            $row = DB::table('option_chains')
                ->where('symbol', $apiSymbol)
                ->where('option_type', $typeCode)
                ->whereRaw('ABS(strike_price - ?) < 0.01', [$strikePrice])
                ->orderByDesc('expiry_date')
                ->orderByDesc('data_timestamp')
                ->first(['ltp', 'bid', 'ask']);

            if (!$row) {
                return null;
            }

            $ltp = (float) ($row->ltp ?? 0);
            if ($ltp > 0) {
                return $ltp;
            }

            // Fallback mid of bid/ask if LTP missing
            $bid = (float) ($row->bid ?? 0);
            $ask = (float) ($row->ask ?? 0);
            if ($bid > 0 && $ask > 0) {
                return round(($bid + $ask) / 2, 2);
            }
            return $bid > 0 ? $bid : ($ask > 0 ? $ask : null);
        } catch (\Exception $e) {
            Log::warning('resolveOptionPremiumLtp failed: ' . $e->getMessage());
            return null;
        }
    }
}
