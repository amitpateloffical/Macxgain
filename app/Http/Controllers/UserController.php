<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Get current authenticated user info
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getUserInfo()
    {
        $user = Auth::guard('api')->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated'], 401);
        }

        return response()->json([
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'is_admin' => $user->is_admin,
            'ai_predictions_enabled' => (bool) $user->ai_predictions_enabled,
        ]);
    }

    /**
     * Display a listing of users
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function index()
    {
        try {
            $users = User::select([
                'id',
                'name',
                'email',
                'phone',
                'is_admin',
                'status',
                'ai_predictions_enabled',
                'created_at',
                'last_login_at',
                'bank_name',
                'account_no',
                'ifsc_code',
                'profile_image'
            ])->orderBy('id', 'desc')->get();

            return response()->json([
                'success' => true,
                'data' => $users,
                'message' => 'Users retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve users: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created user
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(Request $request)
    {
        try {
            $request->validate([
                'name' => 'required|string|max:255',
                'email' => 'required|email|unique:users',
                'phone' => 'required|string|max:20|unique:users',
                'password' => 'required|string|min:6|confirmed',
                'is_admin' => 'boolean',
                'status' => 'required|in:A,I,D',
                'profile_image' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048'
            ]);

            $userData = [
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => $request->password, // Store password in plain text
                'is_admin' => $request->is_admin ? 1 : 0,
                'status' => 'I', // Set new users as inactive by default
                'total_balance' => 0,
                'mobile_code'   => 91, // ✅ Default mobile code
            ];

            // Handle profile image upload
            if ($request->hasFile('profile_image')) {
                $image = $request->file('profile_image');
                $imageName = time() . '_' . $image->getClientOriginalName();
                $image->storeAs('public/profile_images', $imageName);
                $userData['profile_image'] = 'storage/profile_images/' . $imageName;
            }

            $user = User::create($userData);

            return response()->json([
                'success' => true,
                'data' => $user,
                'message' => 'User created successfully'
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to create user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified user
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function show($id)
    {
        try {
            $actor = Auth::guard('api')->user();
            if (!$actor) {
                return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
            }

            $targetId = (int) $id;
            $isAdmin = (bool) ($actor->is_admin ?? false);
            if (!$isAdmin && (int) $actor->id !== $targetId) {
                return response()->json(['success' => false, 'message' => 'Unauthorized'], 403);
            }

            $user = User::findOrFail($targetId);
            $userData = $user->toArray();
            // Never return password / secrets over the API
            unset($userData['password'], $userData['remember_token']);

            // Non-admins only get their own safe profile slice (no other users' bank/KYC).
            if (!$isAdmin) {
                $userData = array_intersect_key($userData, array_flip([
                    'id', 'name', 'email', 'phone', 'profile_image', 'status',
                    'bank_name', 'account_no', 'ifsc_code',
                    'aadhar_number', 'pan_number', 'address',
                    'aadhar_front_image', 'aadhar_back_image', 'pan_card_image',
                    'kyc_status', 'kyc_reject_reason', 'ai_predictions_enabled',
                    'created_at', 'updated_at', 'last_login_at',
                ]));
            }

            return response()->json([
                'success' => true,
                'data' => $userData,
                'message' => 'User retrieved successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'User not found'
            ], 404);
        }
    }

    /**
     * Update the specified user
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function update(Request $request, $id)
    {
        try {
            $user = User::findOrFail($id);

            $request->validate([
                'name' => 'required|string|max:255',
                'email' => ['required', 'email', Rule::unique('users')->ignore($id)],
                'phone' => 'nullable|string|max:20',
                'is_admin' => 'boolean',
                'status' => 'required|in:A,I,D', // Add status validation
                'ai_predictions_enabled' => 'sometimes|boolean',
                'password' => 'nullable|string|min:6|confirmed'
            ]);

            $updateData = [
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'is_admin' => $request->is_admin ? 1 : 0,
                'status' => $request->status // Add status to update data
            ];

            if ($request->has('ai_predictions_enabled')) {
                $updateData['ai_predictions_enabled'] = $request->boolean('ai_predictions_enabled');
            }

            // Only update password if provided
            if ($request->filled('password')) {
                $updateData['password'] = $request->password; // Store password in plain text
            }

            $user->update($updateData);

            return response()->json([
                'success' => true,
                'data' => $user,
                'message' => 'User updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified user
     *
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function destroy($id)
    {
        try {
            $user = User::findOrFail($id);
            $user->delete();

            return response()->json([
                'success' => true,
                'message' => 'User deleted successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete user: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update user status
     *
     * @param Request $request
     * @param int $id
     * @return \Illuminate\Http\JsonResponse
     */
    public function updateStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'status' => 'required|in:A,I,D,active,inactive,suspended'
            ]);

            $statusMap = [
                'active' => 'A',
                'inactive' => 'I',
                'suspended' => 'D',
                'A' => 'A',
                'I' => 'I',
                'D' => 'D',
            ];

            $user = User::findOrFail($id);
            $user->status = $statusMap[$request->status] ?? 'A';
            $user->save();

            return response()->json([
                'success' => true,
                'data' => $user,
                'message' => 'User status updated successfully'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update user status: ' . $e->getMessage()
            ], 500);
        }
    }

    public function updateKycStatus(Request $request, $id)
    {
        try {
            $request->validate([
                'kyc_status' => 'required|in:approved,rejected,pending',
                'reject_reason' => 'nullable|string|max:500',
            ]);

            $user = User::findOrFail($id);
            $user->kyc_status = $request->kyc_status;
            $user->kyc_reject_reason = $request->kyc_status === 'rejected'
                ? ($request->reject_reason ?: 'Documents not clear / invalid')
                : null;
            $user->kyc_verified_at = $request->kyc_status === 'approved' ? now() : null;
            $user->kyc_verified_by = auth()->id();
            $user->save();

            return response()->json([
                'success' => true,
                'data' => $user,
                'message' => 'KYC status updated to ' . $user->kyc_status,
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update KYC status: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function total_b(Request $request)
    {
        $id = $request->input('id');
        $user = User::find($id);

        if (!$user) {
            return response()->json(['error' => 'User not found'], 404);
        }

        return response()->json([
            'total_balance' => $user->total_balance
        ]);
    }
}
