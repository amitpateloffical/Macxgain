<?php

namespace App\Http\Controllers;

use App\Support\Branding;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class SystemSettingController extends Controller
{
    private const KEY_NAME = 'site_name';
    private const KEY_TITLE = 'site_title';
    private const KEY_LOGO = 'site_logo';

    /** Public branding for login / landing / whole app */
    public function branding(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => Branding::toArray(),
        ]);
    }

    public function show(Request $request): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return $this->forbidden();
        }

        return response()->json([
            'success' => true,
            'data' => Branding::toArray(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        if (!$this->isAdmin($request)) {
            return $this->forbidden();
        }

        $validator = Validator::make($request->all(), [
            'site_name' => ['required', 'string', 'min:2', 'max:80'],
            'site_title' => ['required', 'string', 'min:2', 'max:120'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,jpg,png,webp,gif,svg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $name = trim((string) $request->input('site_name'));
        if ($name === '') {
            $name = Branding::DEFAULT_NAME;
        }
        $this->put(self::KEY_NAME, $name);

        $title = trim((string) $request->input('site_title'));
        if ($title === '') {
            $title = Branding::DEFAULT_TITLE;
        }
        $this->put(self::KEY_TITLE, $title);

        if ($request->boolean('remove_logo')) {
            $this->deleteStoredLogo();
            $this->put(self::KEY_LOGO, '');
        }

        if ($request->hasFile('logo')) {
            $this->deleteStoredLogo();
            $file = $request->file('logo');
            $filename = 'logo_' . Str::lower(Str::random(12)) . '.' . $file->getClientOriginalExtension();
            $path = $file->storeAs('branding', $filename, 'public');
            $this->put(self::KEY_LOGO, $path);
        }

        return response()->json([
            'success' => true,
            'message' => 'System settings saved.',
            'data' => Branding::toArray(),
        ]);
    }

    private function get(string $key): string
    {
        $raw = DB::table('app_settings')->where('key', $key)->value('value');
        return $raw === null ? '' : (string) $raw;
    }

    private function put(string $key, string $value): void
    {
        $exists = DB::table('app_settings')->where('key', $key)->exists();
        if ($exists) {
            DB::table('app_settings')->where('key', $key)->update([
                'value' => $value,
                'updated_at' => now(),
            ]);
            return;
        }

        DB::table('app_settings')->insert([
            'key' => $key,
            'value' => $value,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    private function deleteStoredLogo(): void
    {
        $path = trim((string) $this->get(self::KEY_LOGO));
        if ($path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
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
