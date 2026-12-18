<?php

namespace App\Http\Controllers;
use App\Models\User;
use App\Models\EmailLogs;
use App\Models\LoginLog;
use App\Support\Branding;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Mail\ForgotPassword;
use App\Jobs\SendEmailJob;
use URL;
use DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Mail;
use Log;
use Auth;
use App\Models\WalletTransaction;


class LoginController extends Controller
{
    private const ADMIN_OTP_TTL_MINUTES = 10;
    private const ADMIN_OTP_MAX_ATTEMPTS = 5;
    private const ADMIN_OTP_COOLDOWN_SECONDS = 60;

    /** Temporary demo admin: no email OTP — fixed code only */
    private const DEMO_ADMIN_EMAIL = 'admin@demo.com';
    private const DEMO_ADMIN_OTP = '735465';

    private function adminOtpKey(string $email, string $suffix): string
    {
        return 'admin_login_' . $suffix . ':' . sha1(strtolower(trim($email)));
    }

    private function isAdminUser(User $user): bool
    {
        return (bool) ($user->is_admin ?? false);
    }

    private function isDemoAdminBypass(string $email): bool
    {
        return strtolower(trim($email)) === self::DEMO_ADMIN_EMAIL;
    }

    private function issueSession(Request $request, User $user, bool $upgradePassword = false, ?string $plainPassword = null)
    {
        if ($upgradePassword && $plainPassword !== null) {
            $user->password = Hash::make($plainPassword);
            $user->save();
        }

        $token = $user->createToken('auth_token')->plainTextToken;
        $user->update(['last_login_at' => Carbon::now()]);

        LoginLog::create([
            'user_id' => $user->id,
            'ip_address' => $request->ip(),
            'user_agent' => $request->header('User-Agent'),
            'login_at' => Carbon::now(),
        ]);

        return response()->json([
            'access_token' => $token,
            'token_type' => 'Bearer',
            'user' => $user->fresh(),
        ]);
    }

    private function sendAdminLoginOtp(User $user): array
    {
        $email = strtolower(trim((string) $user->email));
        $isDemo = $this->isDemoAdminBypass($email);

        // Demo admin: fixed OTP, no email, no resend cooldown friction
        if (!$isDemo) {
            $cooldownKey = $this->adminOtpKey($email, 'cooldown');
            $cooldownUntil = Cache::get($cooldownKey);
            if ($cooldownUntil && $cooldownUntil > time()) {
                $retryAfter = (int) ($cooldownUntil - time());

                return [
                    'ok' => false,
                    'status' => 429,
                    'payload' => [
                        'requires_otp' => true,
                        'success' => false,
                        'message' => "Please wait {$retryAfter} seconds before requesting a new OTP.",
                        'error_type' => 'cooldown',
                        'retry_after' => $retryAfter,
                    ],
                ];
            }
        }

        $otp = $isDemo ? self::DEMO_ADMIN_OTP : (string) random_int(100000, 999999);
        Cache::put($this->adminOtpKey($email, 'otp'), [
            'otp' => $otp,
            'user_id' => $user->id,
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::ADMIN_OTP_TTL_MINUTES)->timestamp,
            'demo_bypass' => $isDemo,
        ], now()->addMinutes(self::ADMIN_OTP_TTL_MINUTES));

        if (!$isDemo) {
            Cache::put(
                $this->adminOtpKey($email, 'cooldown'),
                time() + self::ADMIN_OTP_COOLDOWN_SECONDS,
                now()->addSeconds(self::ADMIN_OTP_COOLDOWN_SECONDS)
            );

            try {
                $siteName = Branding::name();
                $name = $user->name ?: 'Admin';
                Mail::send(
                    ['html' => 'emails.admin-login-otp', 'text' => 'emails.admin-login-otp-text'],
                    ['name' => $name, 'otp' => $otp],
                    function ($message) use ($email, $name, $siteName) {
                        $message->from(config('mail.from.address'), $siteName)
                            ->to($email, $name)
                            ->subject($siteName . ' - Admin login OTP');
                    }
                );
                Log::info('Admin login OTP sent', ['user_id' => $user->id]);
            } catch (\Throwable $e) {
                Log::error('Admin login OTP email failed', [
                    'user_id' => $user->id,
                    'message' => $e->getMessage(),
                ]);

                return [
                    'ok' => false,
                    'status' => 500,
                    'payload' => [
                        'requires_otp' => true,
                        'success' => false,
                        'message' => 'Could not send OTP email. Please try again.',
                        'error_type' => 'mail_failed',
                    ],
                ];
            }
        } else {
            Log::info('Demo admin OTP bypass (no email)', ['user_id' => $user->id]);
        }

        return [
            'ok' => true,
            'status' => 200,
            'payload' => [
                'requires_otp' => true,
                'success' => true,
                'message' => $isDemo
                    ? 'Enter OTP to complete login.'
                    : 'OTP sent to your admin email. Enter it to complete login.',
                'email' => $email,
                'otp_expires_in' => self::ADMIN_OTP_TTL_MINUTES * 60,
                'demo_otp' => $isDemo,
            ],
        ];
    }
    
    public function index()
    {
       
    }
    public function create()
    {
        
    }
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);

        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors()], 422);
        }
        $user = User::where('email', $request->email)->first();
        if (!$user) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        // Support both hashed passwords (new) and legacy plain-text rows
        $storedPassword = (string) $user->password;
        $isHashed = str_starts_with($storedPassword, '$2y$');
        $passwordOk = $isHashed
            ? Hash::check((string) $request->password, $storedPassword)
            : hash_equals($storedPassword, (string) $request->password);

        if (!$passwordOk) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        if ($user->status === 'I') {
            return response()->json(['error' => 'User is inactive'], 403); // 403 Forbidden or another code you prefer
        }

        // Admin: email+password OK → OTP challenge (no token yet)
        if ($this->isAdminUser($user)) {
            if (!$isHashed) {
                // Keep pending upgrade until OTP succeeds
                Cache::put(
                    $this->adminOtpKey(strtolower(trim((string) $user->email)), 'pwd_upgrade'),
                    (string) $request->password,
                    now()->addMinutes(self::ADMIN_OTP_TTL_MINUTES)
                );
            }
            $sent = $this->sendAdminLoginOtp($user);

            return response()->json($sent['payload'], $sent['status']);
        }

        return $this->issueSession(
            $request,
            $user,
            !$isHashed,
            !$isHashed ? (string) $request->password : null
        );
    }

    /**
     * Complete admin login after email OTP verification.
     */
    public function verifyAdminOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'otp' => 'required|digits:6',
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors(), 'success' => false], 422);
        }

        $email = strtolower(trim((string) $request->email));
        $otpKey = $this->adminOtpKey($email, 'otp');
        $data = Cache::get($otpKey);
        $submittedOtp = (string) $request->otp;

        // Demo admin: accept fixed OTP even if cache expired (still must be admin user)
        if ($this->isDemoAdminBypass($email) && hash_equals(self::DEMO_ADMIN_OTP, $submittedOtp)) {
            $user = User::where('email', $email)->first();
            if (!$user || !$this->isAdminUser($user) || $user->status === 'I') {
                return response()->json([
                    'success' => false,
                    'message' => 'Admin account not available. Please sign in again.',
                    'error_type' => 'invalid_user',
                ], 403);
            }
            Cache::forget($otpKey);
            $upgradePlain = Cache::pull($this->adminOtpKey($email, 'pwd_upgrade'));

            return $this->issueSession(
                $request,
                $user,
                is_string($upgradePlain) && $upgradePlain !== '',
                is_string($upgradePlain) ? $upgradePlain : null
            );
        }

        if (!$data) {
            return response()->json([
                'success' => false,
                'message' => 'OTP expired or not requested. Please sign in again.',
                'error_type' => 'otp_expired',
            ], 422);
        }

        if (($data['attempts'] ?? 0) >= self::ADMIN_OTP_MAX_ATTEMPTS) {
            Cache::forget($otpKey);
            return response()->json([
                'success' => false,
                'message' => 'Too many wrong attempts. Please sign in again for a new OTP.',
                'error_type' => 'too_many_attempts',
            ], 429);
        }

        if (!hash_equals((string) ($data['otp'] ?? ''), $submittedOtp)) {
            $data['attempts'] = (int) ($data['attempts'] ?? 0) + 1;
            Cache::put($otpKey, $data, now()->addMinutes(self::ADMIN_OTP_TTL_MINUTES));
            $left = self::ADMIN_OTP_MAX_ATTEMPTS - $data['attempts'];

            return response()->json([
                'success' => false,
                'message' => $left > 0
                    ? "Incorrect OTP. {$left} attempt(s) left."
                    : 'Incorrect OTP. Please sign in again for a new code.',
                'error_type' => 'invalid_otp',
            ], 422);
        }

        $user = User::find($data['user_id'] ?? 0);
        if (!$user || !$this->isAdminUser($user) || $user->status === 'I') {
            Cache::forget($otpKey);
            return response()->json([
                'success' => false,
                'message' => 'Admin account not available. Please sign in again.',
                'error_type' => 'invalid_user',
            ], 403);
        }

        Cache::forget($otpKey);
        $upgradePlain = Cache::pull($this->adminOtpKey($email, 'pwd_upgrade'));

        return $this->issueSession(
            $request,
            $user,
            is_string($upgradePlain) && $upgradePlain !== '',
            is_string($upgradePlain) ? $upgradePlain : null
        );
    }

    /**
     * Resend admin login OTP (after email+password already validated once).
     */
    public function resendAdminOtp(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required',
        ]);
        if ($validator->fails()) {
            return response()->json(['error' => $validator->errors(), 'success' => false], 422);
        }

        $user = User::where('email', $request->email)->first();
        if (!$user || !$this->isAdminUser($user)) {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        $storedPassword = (string) $user->password;
        $isHashed = str_starts_with($storedPassword, '$2y$');
        $passwordOk = $isHashed
            ? Hash::check((string) $request->password, $storedPassword)
            : hash_equals($storedPassword, (string) $request->password);

        if (!$passwordOk || $user->status === 'I') {
            return response()->json(['error' => 'Invalid credentials'], 401);
        }

        $sent = $this->sendAdminLoginOtp($user);

        return response()->json($sent['payload'], $sent['status']);
    }
    public function show(string $id)
    {
        
    }
    public function edit(string $id)
    {
       
    }
    public function update(Request $request, string $id)
    {
       
    }
    public function destroy(string $id)
    {
        
    }
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email'=>'required|string|email|max:255',
        ]);

        if ($validator->fails()) {
            return response(['errors' => $validator->errors()->messages(), 'code' => 422], 422);
        }
        $error=[];
         $user =User::where('email', $request->email)->first();
        if ($user) {
            $email=encrypt($user->email);
            $resetLink = URL::temporarySignedRoute('resetPassword', Carbon::now()->addMinutes(30), ['email' => $email]);
            $emailLog = EmailLogs::create([
                'email' => $user->email,
                'subject' => 'Password Reset Request',
                'content' => 'Reset your password using the following link: ' . $resetLink,
                'status' => 'pending'
            ]);
            $consultantdetails = [];
            $consultantdetails['email'] = $user->email;
            $consultantdetails['mailable_data'] = new ForgotPassword($user->name, $resetLink);
            if (dispatch(new SendEmailjob($consultantdetails))) {
                $emailLog->update(['status' => 'sent']);
                return response(['data'=>'Reset Password Mail Sent Successfully.','status'=>'success'], 200);
            } else {
                $emailLog->update(['status' => 'failed', 'error_message' => 'Failed to dispatch email job']);
                return response(['data'=>'Something Went Wrong','status'=>'success'], 422);
            }
        } else {
            $error = array_merge($error, ['email' => ['This User name does not exist']]);
            return response(['errors' => $error, 'code' => 422], 422);
        }
    }
    public function Logout(Request $request)
    {
        $extra_message = '';
    
        if (Auth::guard('api')->check()) {
            $user = Auth::guard('api')->user();
        if ($user && $user->currentAccessToken()) {
                $user->currentAccessToken()->delete();
                $loginLog = LoginLog::where('user_id', auth()->id())->latest()->first();
                if ($loginLog) {
                    $loginLog->update([
                        'logout_at' => Carbon::now(),
                        'login_duration' => Carbon::now()->diffForHumans($loginLog->login_at, true),
                    ]);
                }    
                $extra_message = 'Auth Guard Authenticated';
            } else {
                return response(['status' => false, 'message' => 'No active session found.'], 400);
            }
        } else {
            $extra_message = 'Auth Guard Check Failed';
            return response(['status' => false, 'message' => 'Unauthorized.'], 401);
        }
    
        return response(['status' => true, 'is_login' => false, 'data' => [], 'message' => 'Logout Successfully', 'extra_message' => $extra_message], 200);
    }
}
