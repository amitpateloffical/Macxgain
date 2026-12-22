<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Support\Branding;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Auth;
use DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rules\Password;

class UserProfileController extends Controller
{
    public function getUserProfile()
    {
        $userId = Auth::guard('api')->user()->id;
        $user = DB::table('users')
            ->select(
                'users.*',
            )
            ->where('users.id', $userId)
            ->first();

        if ($user) {
            return response()->json([
                'data' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'profile_image' => $user->profile_image,
                    'bank_name'=>$user->bank_name,
                    'account_no'=>$user->account_no,
                    'ifsc_code'=>$user->ifsc_code,
                    'aadhar_number'=>$user->aadhar_number,
                    'pan_number'=>$user->pan_number,
                    'address'=>$user->address,
                    'aadhar_front_image'=>$user->aadhar_front_image,
                    'aadhar_back_image'=>$user->aadhar_back_image,
                    'pan_card_image'=>$user->pan_card_image,
                    'kyc_status'=>$user->kyc_status ?? 'not_submitted',
                    'kyc_reject_reason'=>$user->kyc_reject_reason,
                ]
            ]);
        }

        return response()->json(['error' => 'User not found'], 404);
    }

    public function updateUserProfile(Request $request, $encodedId)
{
    $actor = Auth::guard('api')->user();
    if (!$actor) {
        return response()->json(['message' => 'Unauthenticated'], 401);
    }

    $id = (int) base64_decode((string) $encodedId, true);
    if ($id <= 0) {
        return response()->json(['message' => 'Invalid user id'], 400);
    }

    // Non-admins may only update their own profile (blocks URL/id swap IDOR).
    if (!(bool) ($actor->is_admin ?? false) && (int) $actor->id !== $id) {
        return response()->json(['message' => 'Unauthorized'], 403);
    }

    $user = User::find($id);

    if (!$user) {
        return response()->json(['message' => 'User not found'], 404);
    }

    // Bank fields are optional here so KYC-only saves (bank UI is on another tab) can succeed.
    // account_no must be a string — bank account numbers are not safe as PHP integers.
    $validator = Validator::make($request->all(), [
        'name'         => 'required|string|max:255',
        'email'        => 'required|string|email|max:255',
        'phone'        => 'required|numeric|digits:10',
        'profile_image'=> 'nullable|image|mimes:jpg,jpeg,png,gif,webp|max:2048',
        'bank_name'    => 'nullable|string|max:255',
        'account_no'   => 'nullable|string|max:32',
        'ifsc_code'    => 'nullable|string|max:20',
        'aadhar_number'=> 'nullable|string|size:12',
        'pan_number'   => 'nullable|string|size:10',
        'address'      => 'nullable|string|max:500',
        'aadhar_front_image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        'aadhar_back_image'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
        'pan_card_image'     => 'nullable|image|mimes:jpg,jpeg,png,webp|max:4096',
    ]);

    if ($validator->fails()) {
        return response(['errors' => $validator->errors()->messages(), 'code' => 422], 422);
    }

    $user->name = $request->name;
    $user->email = $request->email;
    $user->phone = $request->phone;
    if ($request->filled('bank_name')) {
        $user->bank_name = $request->bank_name;
    }
    if ($request->filled('account_no')) {
        $user->account_no = (string) $request->account_no;
    }
    if ($request->filled('ifsc_code')) {
        $user->ifsc_code = strtoupper((string) $request->ifsc_code);
    }
    if ($request->has('aadhar_number')) {
        $user->aadhar_number = $request->aadhar_number ?: null;
    }
    if ($request->has('pan_number')) {
        $user->pan_number = $request->pan_number
            ? strtoupper((string) $request->pan_number)
            : null;
    }
    if ($request->has('address')) {
        $user->address = $request->address ?: null;
    }

    if ($request->hasFile('profile_image')) {
        if ($user->profile_image) {
            Storage::delete($user->profile_image);
        }
        $path = $request->file('profile_image')->store('profile_images', 'public');
        $user->profile_image = $path;
    }

    // Handle Aadhar Front Image
    if ($request->hasFile('aadhar_front_image')) {
        if ($user->aadhar_front_image) {
            Storage::delete($user->aadhar_front_image);
        }
        $path = $request->file('aadhar_front_image')->store('kyc_documents', 'public');
        $user->aadhar_front_image = $path;
    }

    // Handle Aadhar Back Image
    if ($request->hasFile('aadhar_back_image')) {
        if ($user->aadhar_back_image) {
            Storage::delete($user->aadhar_back_image);
        }
        $path = $request->file('aadhar_back_image')->store('kyc_documents', 'public');
        $user->aadhar_back_image = $path;
    }

    // Handle PAN Card Image
    if ($request->hasFile('pan_card_image')) {
        if ($user->pan_card_image) {
            Storage::delete($user->pan_card_image);
        }
        $path = $request->file('pan_card_image')->store('kyc_documents', 'public');
        $user->pan_card_image = $path;
    }

    // If any KYC document was uploaded, mark KYC as pending admin approval
    if (
        $request->hasFile('aadhar_front_image') ||
        $request->hasFile('aadhar_back_image') ||
        $request->hasFile('pan_card_image')
    ) {
        $user->kyc_status = 'pending';
        $user->kyc_reject_reason = null;
        $user->kyc_verified_at = null;
        $user->kyc_verified_by = null;
    }

    $user->save();

    $safe = $user->toArray();
    unset($safe['password'], $safe['remember_token']);

    return response()->json(['message' => 'Profile updated successfully', 'data' => $safe]);
}


    public function sendRegisterOtp(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email',
                'phone' => 'required|string|max:20',
                'password' => 'required|string|min:6',
            ]);

            $email = strtolower(trim($request->email));

            if (User::where('email', $email)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Email already registered. Please use a different email.',
                    'error_type' => 'email_exists',
                ], 422);
            }

            if (User::where('phone', $request->phone)->exists()) {
                return response()->json([
                    'success' => false,
                    'message' => 'Mobile number already registered. Please use a different mobile number.',
                    'error_type' => 'phone_exists',
                ], 422);
            }

            // Per-email 2-minute rate limit for registration OTP
            $cooldownSeconds = 120;
            $cooldownKey = 'register_otp_cooldown:' . sha1($email);
            $cooldownUntil = \Illuminate\Support\Facades\Cache::get($cooldownKey);
            if ($cooldownUntil && $cooldownUntil > time()) {
                $retryAfter = (int) ($cooldownUntil - time());
                return response()->json([
                    'success' => false,
                    'message' => "Please wait {$retryAfter} seconds before requesting a new OTP.",
                    'error_type' => 'cooldown',
                    'retry_after' => $retryAfter,
                ], 429);
            }
            \Illuminate\Support\Facades\Cache::put(
                $cooldownKey,
                time() + $cooldownSeconds,
                now()->addSeconds($cooldownSeconds)
            );

            $otp = (string) random_int(100000, 999999);
            $cacheKey = 'register_otp:' . sha1($email);

            \Illuminate\Support\Facades\Cache::put($cacheKey, [
                'otp' => $otp,
                'attempts' => 0,
            ], now()->addMinutes(10));

            $name = $request->name;
            $siteName = Branding::name();
            \Illuminate\Support\Facades\Mail::send(
                ['html' => 'emails.register-otp', 'text' => 'emails.register-otp-text'],
                ['name' => $name, 'otp' => $otp],
                function ($message) use ($email, $name, $siteName) {
                    $message->from(config('mail.from.address'), $siteName)
                        ->to($email, $name)
                        ->subject($siteName . ' - Verify your email address');
                }
            );

            \Log::info('Registration OTP sent', ['email' => $email]);

            return response()->json([
                'success' => true,
                'message' => 'OTP sent to your email address. Please check your inbox.',
            ]);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Please fill all required fields properly.',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Send OTP error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Failed to send OTP email. Please try again.',
            ], 500);
        }
    }

    public function register(Request $request)
    {
        try {
            \Log::info('Registration attempt', ['email' => $request->email, 'phone' => $request->phone]);

            $email = strtolower(trim((string) $request->email));

            // Check for existing email first
            $existingEmail = User::where('email', $email)->first();
            if ($existingEmail) {
                \Log::info('Email already exists', ['email' => $email]);
                return response()->json([
                    'success' => false,
                    'message' => 'Email already registered. Please use a different email.',
                    'error_type' => 'email_exists'
                ], 422);
            }

            // Check for existing phone
            $existingPhone = User::where('phone', $request->phone)->first();
            if ($existingPhone) {
                \Log::info('Phone already exists', ['phone' => $request->phone]);
                return response()->json([
                    'success' => false,
                    'message' => 'Mobile number already registered. Please use a different mobile number.',
                    'error_type' => 'phone_exists'
                ], 422);
            }

            // Validate the request
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email',
                'phone' => 'required|string|max:20',
                'password' => 'required|string|min:6',
                // OTP temporarily disabled — re-enable when email verification is back:
                // 'otp' => 'required|digits:6',
            ]);

            /*
            // Registration email OTP (temporarily commented out)
            $cacheKey = 'register_otp:' . sha1($email);
            $cached = \Illuminate\Support\Facades\Cache::get($cacheKey);

            if (!$cached || !hash_equals((string) $cached['otp'], (string) $request->otp)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired OTP. Please check your email or resend OTP.',
                    'error_type' => 'invalid_otp',
                ], 422);
            }

            \Illuminate\Support\Facades\Cache::forget($cacheKey);
            */

            \Log::info('Creating new user; pending admin approval');
            $user = new User();
            $user->name = $request->name;
            $user->email = $email;
            $user->mobile_code = '91';
            $user->status = 'I';
            $user->phone = $request->phone;
            $user->password = Hash::make((string) $request->password);
            $user->save();
            
            \Log::info('User registration request submitted successfully', ['user_id' => $user->id]);
            
            return response()->json([
                'success' => true,
                'message' => 'Your profile is in review. Please wait for admin approval.',
                'data' => $user
            ], 201);
            
        } catch (\Illuminate\Validation\ValidationException $e) {
            \Log::error('Validation error', ['errors' => $e->errors()]);
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            \Log::error('Registration error', ['message' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'success' => false,
                'message' => 'Registration failed. Please try again.',
                'error_type' => 'general_error'
            ], 500);
        }
    }
    public function changePassword(Request $request)
{
    $user = Auth::guard('api')->user();

    $validator = Validator::make($request->all(), [
        "current_password" => "required",
        'new_password' => [
            'required',
            'string',
            Password::min(8)
                ->mixedCase()
                ->numbers()
                ->symbols()
        ],
        'new_password_confirmation' => 'required|same:new_password',
    ], [
        'current_password.required' => 'The Current Password field is required.',
        'new_password.required' => 'The New Password field is required.',
        'new_password.string' => 'The New Password must be a string.',
        'new_password.min' => 'The New Password must be at least 8 characters.',
        'new_password_confirmation.required' => 'The Confirm Password field is required.',
        'new_password_confirmation.same' => 'The Confirm Password and New Password must match.',
    ]);

    if ($validator->fails()) {
        return response(['errors' => $validator->errors()->messages(), 'code' => 422], 422);
    }

    // Check if current password matches (handle both plain text and hashed passwords)
    $currentPassword = $request->get('current_password');
    $storedPassword = $user->password;
    
    // Check if stored password is hashed (starts with $2y$)
    $isStoredPasswordHashed = str_starts_with($storedPassword, '$2y$');
    
    $passwordMatches = false;
    
    if ($isStoredPasswordHashed) {
        // If stored password is hashed, use Hash::check
        $passwordMatches = Hash::check($currentPassword, $storedPassword);
    } else {
        // If stored password is plain text, do direct comparison
        $passwordMatches = ($currentPassword === $storedPassword);
    }
    
    if (!$passwordMatches) {
        return response()->json([
            'errors' => ['Your Current Password does not match with the password you provided.']
        ], 422);
    }

    if (strcmp($request->get('current_password'), $request->get('new_password')) == 0) {
        return response()->json([
            'errors' => ['New Password cannot be the same as your Current Password.']
        ], 422);
    }
    // Store password in plain text (not hashed)
    $user->password = $request->get('new_password');
    $user->save();
    return response()->json([
        'data' => [],
        'status' => 'success',
        'message' => 'Password changed successfully!'
    ], 200);
}

    
}
