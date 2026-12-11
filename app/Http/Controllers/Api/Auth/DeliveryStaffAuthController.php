<?php

namespace App\Http\Controllers\Api\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;  // Change this - use User model, not DeliveryStaff
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class DeliveryStaffAuthController extends Controller
{
    /**
     * Login for delivery staff
     */
    public function login(Request $request)
    {
        // Log the attempt
        \Log::info('Delivery staff login attempt', ['email' => $request->email]);

        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Find staff by email in USERS table with role delivery_staff
        $staff = User::where('email', $request->email)
            ->where('role', 'delivery_staff')
            ->first();

        if (!$staff) {
            \Log::warning('Delivery staff not found in users table', ['email' => $request->email]);
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Check if staff is active
        if (!$staff->is_active) {
            return response()->json([
                'success' => false,
                'message' => 'Account is not active.'
            ], 403);
        }

        // Verify password
        if (!Hash::check($request->password, $staff->password)) {
            \Log::warning('Invalid password for delivery staff', ['email' => $request->email]);
            return response()->json([
                'success' => false,
                'message' => 'Invalid credentials'
            ], 401);
        }

        // Delete existing tokens
        $staff->tokens()->where('name', 'delivery-staff-token')->delete();

        // Create new token
        $token = $staff->createToken('delivery-staff-token', ['delivery'])->plainTextToken;

        // Update last login and online status
        $staff->last_login_at = now();
        $staff->is_online = true;
        $staff->save();

        \Log::info('Delivery staff logged in successfully', ['email' => $request->email, 'id' => $staff->id]);

        return response()->json([
            'success' => true,
            'message' => 'Login successful',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
                'phone' => $staff->phone,
                'vehicle_type' => $staff->vehicle_type ?? 'bike',
                'vehicle_number' => $staff->vehicle_number ?? 'N/A',
                'role' => $staff->role,
                'is_online' => $staff->is_online ?? true,
                'rating' => $staff->delivery_rating ?? 5.0,
                'total_deliveries' => 0,
                'completed_deliveries' => 0,
                'total_earnings' => 0,
                'created_at' => $staff->created_at,
            ]
        ]);
    }

    /**
     * Logout delivery staff
     */
    public function logout(Request $request)
    {
        $staff = $request->user();
        
        if ($staff) {
            $staff->is_online = false;
            $staff->save();
            $staff->currentAccessToken()->delete();
        }

        return response()->json([
            'success' => true,
            'message' => 'Successfully logged out'
        ]);
    }

    /**
     * Get delivery staff profile
     */
    public function profile(Request $request)
    {
        $staff = $request->user();
        
        return response()->json([
            'success' => true,
            'data' => [
                'id' => $staff->id,
                'name' => $staff->name,
                'email' => $staff->email,
                'phone' => $staff->phone,
                'vehicle_type' => $staff->vehicle_type,
                'vehicle_number' => $staff->vehicle_number,
                'status' => $staff->is_active ? 'active' : 'inactive',
                'is_online' => $staff->is_online ?? false,
                'rating' => $staff->delivery_rating ?? 5.0,
                'total_deliveries' => 0,
                'completed_deliveries' => 0,
                'total_earnings' => 0,
                'created_at' => $staff->created_at,
            ]
        ]);
    }
}