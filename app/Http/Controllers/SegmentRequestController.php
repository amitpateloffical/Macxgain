<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SegmentRequestController extends Controller
{
    private const ALLOWED_SEGMENTS = ['EQUITY', 'FNO', 'COMMODITY', 'CURRENCY'];

    public function mySegments(Request $request)
    {
        $user = $request->user();
        $rows = DB::table('segment_requests')
            ->where('user_id', $user->id)
            ->get()
            ->keyBy('segment');

        $segments = collect(self::ALLOWED_SEGMENTS)->map(function ($seg) use ($rows) {
            $row = $rows->get($seg);
            return [
                'segment' => $seg,
                'status' => $row ? $row->status : 'inactive',
                'reject_reason' => $row->reject_reason ?? null,
                'updated_at' => $row->updated_at ?? null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'data' => $segments,
        ]);
    }

    public function requestActivation(Request $request)
    {
        $user = $request->user();
        $segment = strtoupper(trim((string) $request->input('segment', '')));
        if (!in_array($segment, self::ALLOWED_SEGMENTS, true)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid trading segment.',
            ], 422);
        }

        $existing = DB::table('segment_requests')
            ->where('user_id', $user->id)
            ->where('segment', $segment)
            ->first();

        if ($existing && $existing->status === 'approved') {
            return response()->json([
                'success' => true,
                'message' => "{$segment} segment is already active.",
            ]);
        }

        if ($existing) {
            DB::table('segment_requests')
                ->where('id', $existing->id)
                ->update([
                    'status' => 'pending',
                    'reject_reason' => null,
                    'updated_at' => now(),
                ]);
        } else {
            DB::table('segment_requests')->insert([
                'user_id' => $user->id,
                'segment' => $segment,
                'status' => 'pending',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "{$segment} activation request submitted.",
        ]);
    }

    public function adminIndex(Request $request)
    {
        $status = $request->query('status');
        $query = DB::table('segment_requests as sr')
            ->join('users as u', 'u.id', '=', 'sr.user_id')
            ->select(
                'sr.id',
                'sr.user_id',
                'u.name as user_name',
                'u.email as user_email',
                'u.phone as user_phone',
                'sr.segment',
                'sr.status',
                'sr.reject_reason',
                'sr.approved_at',
                'sr.created_at',
                'sr.updated_at'
            )
            ->orderByRaw("CASE WHEN sr.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('sr.updated_at');

        if ($status && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('sr.status', $status);
        }

        return response()->json([
            'success' => true,
            'data' => $query->get(),
        ]);
    }

    public function approve(Request $request, int $id)
    {
        $updated = DB::table('segment_requests')
            ->where('id', $id)
            ->update([
                'status' => 'approved',
                'reject_reason' => null,
                'approved_by' => optional($request->user())->id,
                'approved_at' => now(),
                'updated_at' => now(),
            ]);

        if (!$updated) {
            return response()->json(['success' => false, 'message' => 'Request not found'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Segment approved successfully.',
        ]);
    }

    public function reject(Request $request, int $id)
    {
        $reason = trim((string) $request->input('reason', ''));
        $updated = DB::table('segment_requests')
            ->where('id', $id)
            ->update([
                'status' => 'rejected',
                'reject_reason' => $reason ?: 'Rejected by admin',
                'approved_by' => optional($request->user())->id,
                'approved_at' => now(),
                'updated_at' => now(),
            ]);

        if (!$updated) {
            return response()->json(['success' => false, 'message' => 'Request not found'], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Segment request rejected.',
        ]);
    }
}
