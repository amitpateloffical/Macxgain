<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Branding;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

/**
 * Email OTP based password reset:
 *   1. sendOtp      -> emails a 6-digit OTP (generic response, no account enumeration)
 *   2. verifyOtp    -> checks OTP (max attempts), returns a one-time reset token
 *   3. resetPassword-> sets the new hashed password, revokes all API tokens
 */
class PasswordResetOtpController extends Controller
{
    private const OTP_TTL_MINUTES = 10;
    private const RESET_TOKEN_TTL_MINUTES = 15;
    private const MAX_OTP_ATTEMPTS = 5;
    private const RESEND_COOLDOWN_SECONDS = 120;

    private function key(string $email, string $suffix): string
    {
        return 'pwd_reset_' . $suffix . ':' . sha1(strtolower(trim($email)));
    }

    public function sendOtp(Request $request)
    {
        $request->validate(['email' => 'required|email|max:255']);
        $email = strtolower(trim($request->email));

        // Per-email 2-minute cooldown (applied whether or not the account exists)
        $cooldownKey = $this->key($email, 'cooldown');
        $cooldownUntil = Cache::get($cooldownKey);
        if ($cooldownUntil && $cooldownUntil > time()) {
            $retryAfter = (int) ($cooldownUntil - time());
            return response()->json([
                'success' => false,
                'message' => "Please wait {$retryAfter} seconds before requesting a new OTP.",
                'error_type' => 'cooldown',
                'retry_after' => $retryAfter,
            ], 429);
        }
        Cache::put(
            $cooldownKey,
            time() + self::RESEND_COOLDOWN_SECONDS,
            now()->addSeconds(self::RESEND_COOLDOWN_SECONDS)
        );

        $genericResponse = response()->json([
            'success' => true,
            'message' => 'If this email is registered, a 6-digit OTP has been sent to it.',
        ]);

        $user = User::where('email', $email)->first();
        if (!$user) {
            // Same response as a real account to avoid revealing which emails exist
            return $genericResponse;
        }

        $otp = (string) random_int(100000, 999999);
        Cache::put($this->key($email, 'otp'), [
            'otp' => $otp,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::OTP_TTL_MINUTES)->timestamp,
        ], now()->addMinutes(self::OTP_TTL_MINUTES));
        Cache::forget($this->key($email, 'token'));

        try {
            $siteName = Branding::name();
            Mail::send(
                ['html' => 'emails.password-reset-otp', 'text' => 'emails.password-reset-otp-text'],
                ['name' => $user->name ?: 'there', 'otp' => $otp],
                function ($message) use ($email, $user, $siteName) {
                    $message->from(config('mail.from.address'), $siteName)
                        ->to($email, $user->name)
                        ->subject($siteName . ' - Password reset code');
                }
            );
            Log::info('Password reset OTP sent', ['user_id' => $user->id]);
        } catch (\Throwable $e) {
            Log::error('Password reset OTP email failed', ['message' => $e->getMessage()]);
        }

        return $genericResponse;
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
            'otp' => 'required|digits:6',
        ]);
        $email = strtolower(trim($request->email));
        $otpKey = $this->key($email, 'otp');
        $data = Cache::get($otpKey);

        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'OTP has expired or was not requested. Please request a new one.',
                'error_type' => 'otp_expired',
            ], 422);
        }

        if ($data['attempts'] >= self::MAX_OTP_ATTEMPTS) {
            Cache::forget($otpKey);
            return response()->json([
                'success' => false,
                'message' => 'Too many wrong attempts. Please request a new OTP.',
                'error_type' => 'too_many_attempts',
            ], 429);
        }

        if (!hash_equals((string) $data['otp'], (string) $request->otp)) {
            $data['attempts']++;
            Cache::put($otpKey, $data, Carbon::createFromTimestamp($data['expires_at']));
            $left = self::MAX_OTP_ATTEMPTS - $data['attempts'];

            return response()->json([
                'success' => false,
                'message' => "Incorrect OTP. {$left} attempt(s) remaining.",
                'error_type' => 'invalid_otp',
            ], 422);
        }

        // OTP correct: consume it and issue a one-time reset token (stored hashed)
        Cache::forget($otpKey);
        $resetToken = Str::random(64);
        Cache::put(
            $this->key($email, 'token'),
            ['token' => hash('sha256', $resetToken)],
            now()->addMinutes(self::RESET_TOKEN_TTL_MINUTES)
        );

        return response()->json([
            'success' => true,
            'message' => 'OTP verified.',
            'reset_token' => $resetToken,
        ]);
    }

    public function resetPassword(Request $request)
    {
        $request->validate([
            'email' => 'required|email|max:255',
            'reset_token' => 'required|string|size:64',
            'password' => 'required|string|min:6|confirmed',
        ]);
        $email = strtolower(trim($request->email));
        $tokenKey = $this->key($email, 'token');
        $stored = Cache::get($tokenKey);

        if (!$stored || !hash_equals($stored['token'], hash('sha256', $request->reset_token))) {
            return response()->json([
                'success' => false,
                'message' => 'Your reset session is invalid or has expired. Please start again.',
                'error_type' => 'invalid_reset_token',
            ], 422);
        }

        $user = User::where('email', $email)->first();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Your reset session is invalid or has expired. Please start again.',
                'error_type' => 'invalid_reset_token',
            ], 422);
        }

        $user->password = Hash::make($request->password);
        $user->save();

        // Revoke all existing API sessions so old logins stop working
        $user->tokens()->delete();
        Cache::forget($tokenKey);

        Log::info('Password reset completed', ['user_id' => $user->id]);

        return response()->json([
            'success' => true,
            'message' => 'Your password has been reset successfully. Please sign in with your new password.',
        ]);
    }
}
