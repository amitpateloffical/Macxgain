<?php

namespace App\Http\Controllers;

use App\Models\MoneyRequest;
use App\Models\SupportTicket;
use App\Models\User;
use App\Models\WithdrawalRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class AdminPendingCountsController extends Controller
{
    /**
     * Lightweight pending counts for admin sidebar badges.
     */
    public function __invoke(): JsonResponse
    {
        $user = Auth::guard('api')->user() ?: Auth::user();
        if (!$user || !$user->is_admin) {
            return response()->json(['success' => false, 'message' => 'Forbidden'], 403);
        }

        $registerRequests = User::query()
            ->where('status', 'I')
            ->where(function ($q) {
                $q->where('is_admin', false)->orWhereNull('is_admin');
            })
            ->count();

        $walletDeposits = MoneyRequest::query()->where('status', 'pending')->count();
        $withdrawals = WithdrawalRequest::query()->where('status', 'pending')->count();

        $segmentRequests = 0;
        if (Schema::hasTable('segment_requests')) {
            $segmentRequests = DB::table('segment_requests')->where('status', 'pending')->count();
        }

        $supportTickets = 0;
        if (Schema::hasTable('support_tickets')) {
            $supportTickets = SupportTicket::query()
                ->whereIn('status', ['open', 'pending'])
                ->count();
        }

        $kycPending = User::query()
            ->where('kyc_status', 'pending')
            ->where(function ($q) {
                $q->where('is_admin', false)->orWhereNull('is_admin');
            })
            ->count();

        return response()->json([
            'success' => true,
            'counts' => [
                'register_requests' => $registerRequests,
                'wallet_deposits' => $walletDeposits,
                'withdrawals' => $withdrawals,
                'segment_requests' => $segmentRequests,
                'support_tickets' => $supportTickets,
                'kyc_pending' => $kycPending,
            ],
        ]);
    }
}
