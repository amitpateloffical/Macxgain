<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class SupportSettingController extends Controller
{
    private const KEY_EMAILS = 'support_emails';
    private const KEY_PHONES = 'support_phones';
    private const KEY_WHATSAPP = 'support_whatsapp';

    public function show(Request $request): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return $this->forbidden();
        }

        return response()->json([
            'success' => true,
            'data' => $this->current(),
        ]);
    }

    /**
     * Public (auth) read for user apps — contact support UI.
     */
    public function publicShow(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => $this->current(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'emails' => ['nullable', 'array', 'max:20'],
            'emails.*' => ['required', 'email', 'max:190'],
            'phones' => ['nullable', 'array', 'max:20'],
            'phones.*' => ['required', 'string', 'max:30'],
            'whatsapp' => ['nullable', 'array', 'max:20'],
            'whatsapp.*' => ['required', 'string', 'max:30'],
        ], [
            'emails.*.email' => 'Enter a valid support email address.',
            'phones.*.required' => 'Calling number cannot be empty.',
            'whatsapp.*.required' => 'WhatsApp number cannot be empty.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $emails = $this->cleanList($request->input('emails', []), 'email');
        $phones = $this->cleanList($request->input('phones', []), 'phone');
        $whatsapp = $this->cleanList($request->input('whatsapp', []), 'phone');

        $this->putJson(self::KEY_EMAILS, $emails);
        $this->putJson(self::KEY_PHONES, $phones);
        $this->putJson(self::KEY_WHATSAPP, $whatsapp);

        return response()->json([
            'success' => true,
            'message' => 'Support contacts saved successfully.',
            'data' => $this->current(),
        ]);
    }

    private function current(): array
    {
        return [
            'emails' => $this->getJson(self::KEY_EMAILS),
            'phones' => $this->getJson(self::KEY_PHONES),
            'whatsapp' => $this->getJson(self::KEY_WHATSAPP),
        ];
    }

    private function getJson(string $key): array
    {
        $raw = DB::table('app_settings')->where('key', $key)->value('value');
        if ($raw === null || $raw === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? array_values(array_filter(array_map('strval', $decoded))) : [];
    }

    private function putJson(string $key, array $values): void
    {
        $exists = DB::table('app_settings')->where('key', $key)->exists();
        if ($exists) {
            DB::table('app_settings')->where('key', $key)->update([
                'value' => json_encode(array_values($values)),
                'updated_at' => now(),
            ]);
            return;
        }

        DB::table('app_settings')->insert([
            'key' => $key,
            'value' => json_encode(array_values($values)),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function cleanList(array $items, string $type): array
    {
        $out = [];
        foreach ($items as $item) {
            $v = trim((string) $item);
            if ($v === '') {
                continue;
            }
            if ($type === 'email') {
                $v = strtolower($v);
            } else {
                // Keep digits, +, spaces, hyphens for phone/WhatsApp
                $v = preg_replace('/[^\d+\-\s]/', '', $v) ?? $v;
                $v = trim(preg_replace('/\s+/', ' ', $v) ?? $v);
            }
            if ($v !== '' && !in_array($v, $out, true)) {
                $out[] = $v;
            }
        }
        return $out;
    }

    private function isAdmin(Request $request): bool
    {
        $user = $request->user();
        return $user !== null && (bool) $user->is_admin;
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Unauthorized. Admin access required.',
        ], 403);
    }
}
