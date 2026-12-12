<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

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
                'has_bank_statement' => !empty($row->bank_statement_path ?? null),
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

        // F&O requires a bank statement PDF (Angel One / Groww style activation)
        if ($segment === 'FNO') {
            $validator = Validator::make($request->all(), [
                'bank_statement' => 'required|file|mimes:pdf|max:5120',
            ], [
                'bank_statement.required' => 'Please upload your bank statement PDF to activate F&O.',
                'bank_statement.mimes' => 'Bank statement must be a PDF file.',
                'bank_statement.max' => 'Bank statement PDF must be under 5 MB.',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'message' => $validator->errors()->first(),
                ], 422);
            }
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

        $path = null;
        $originalName = null;
        if ($segment === 'FNO' && $request->hasFile('bank_statement')) {
            if ($existing && !empty($existing->bank_statement_path)) {
                Storage::disk('local')->delete($existing->bank_statement_path);
            }
            $path = $request->file('bank_statement')->store(
                'segment_statements/' . $user->id,
                'local'
            );
            $originalName = $request->file('bank_statement')->getClientOriginalName();
        }

        $payload = [
            'status' => 'pending',
            'reject_reason' => null,
            'updated_at' => now(),
        ];
        if ($path) {
            $payload['bank_statement_path'] = $path;
            $payload['bank_statement_name'] = $originalName;
        }

        if ($existing) {
            DB::table('segment_requests')
                ->where('id', $existing->id)
                ->update($payload);
        } else {
            DB::table('segment_requests')->insert(array_merge([
                'user_id' => $user->id,
                'segment' => $segment,
                'created_at' => now(),
            ], $payload));
        }

        $msg = $segment === 'FNO'
            ? 'F&O activation request submitted with bank statement. Pending admin review.'
            : "{$segment} activation request submitted.";

        return response()->json([
            'success' => true,
            'message' => $msg,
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
                'sr.bank_statement_path',
                'sr.bank_statement_name',
                'sr.approved_at',
                'sr.created_at',
                'sr.updated_at'
            )
            ->orderByRaw("CASE WHEN sr.status = 'pending' THEN 0 ELSE 1 END")
            ->orderByDesc('sr.updated_at');

        if ($status && in_array($status, ['pending', 'approved', 'rejected'], true)) {
            $query->where('sr.status', $status);
        }

        $rows = $query->get()->map(function ($row) {
            $row->has_bank_statement = !empty($row->bank_statement_path);
            unset($row->bank_statement_path); // never expose storage path to frontend
            return $row;
        });

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    public function viewStatement(Request $request, int $id)
    {
        $row = DB::table('segment_requests')->where('id', $id)->first();
        if (!$row || empty($row->bank_statement_path)) {
            return response()->json(['success' => false, 'message' => 'Bank statement not found'], 404);
        }

        if (!Storage::disk('local')->exists($row->bank_statement_path)) {
            return response()->json(['success' => false, 'message' => 'Bank statement file missing'], 404);
        }

        $filename = $row->bank_statement_name ?: ('bank-statement-' . $row->id . '.pdf');

        return Storage::disk('local')->response(
            $row->bank_statement_path,
            $filename,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="' . addslashes($filename) . '"',
            ]
        );
    }

    public function approve(Request $request, int $id)
    {
        $row = DB::table('segment_requests')->where('id', $id)->first();
        if (!$row) {
            return response()->json(['success' => false, 'message' => 'Request not found'], 404);
        }

        if ($row->segment === 'FNO' && empty($row->bank_statement_path)) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot approve F&O without a bank statement PDF. Ask the user to re-apply with statement.',
            ], 422);
        }

        DB::table('segment_requests')
            ->where('id', $id)
            ->update([
                'status' => 'approved',
                'reject_reason' => null,
                'approved_by' => optional($request->user())->id,
                'approved_at' => now(),
                'updated_at' => now(),
            ]);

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
