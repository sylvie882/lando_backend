<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;

class UserController extends Controller
{
    /**
     * Get user profile with all details
     */
    public function profile(Request $request)
    {
        $user = $request->user();
        
        // Load relationships based on role
        if ($user->role === 'customer') {
            $user->load(['addresses', 'cart']);
        } elseif ($user->role === 'delivery_staff') {
            // Load delivery staff specific data
            $user->load(['deliveries' => function($query) {
                $query->latest()->limit(5);
            }]);
        }
        
        // Add avatar URL if exists
        $avatarUrl = $user->avatar ? Storage::disk('public')->url($user->avatar) : null;
        
        // Get membership tier based on loyalty points
        $membershipTier = $this->getMembershipTier($user->loyalty_points ?? 0);
        
        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'avatar' => $user->avatar,
                'avatar_url' => $avatarUrl,
                'date_of_birth' => $user->date_of_birth,
                'gender' => $user->gender,
                'preferences' => $user->preferences,
                'loyalty_points' => $user->loyalty_points ?? 0,
                'is_active' => $user->is_active,
                'email_verified_at' => $user->email_verified_at,
                'last_login_at' => $user->last_login_at,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
                
                // Computed fields
                'is_admin' => $user->role === 'admin',
                'membership_tier' => $membershipTier,
                'email_verified' => !is_null($user->email_verified_at),
                
                // Delivery staff specific fields
                'vehicle_type' => $user->vehicle_type,
                'vehicle_number' => $user->vehicle_number,
                'is_online' => $user->is_online,
                'delivery_rating' => $user->delivery_rating,
                
                // Addresses relationship
                'addresses' => $user->addresses,
            ]
        ]);
    }

    /**
     * Update user profile
     */
    public function updateProfile(Request $request)
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|max:255|unique:users,email,' . $user->id,
            'phone' => 'sometimes|string|max:20|unique:users,phone,' . $user->id,
            'date_of_birth' => 'sometimes|date|before:today',
            'gender' => 'sometimes|in:male,female,other,prefer_not_to_say',
            'avatar' => 'sometimes|image|max:2048|mimes:jpeg,jpg,png,gif,webp',
            'preferences' => 'sometimes|array',
            'preferences.newsletter' => 'sometimes|boolean',
            'preferences.sms_notifications' => 'sometimes|boolean',
            'preferences.email_notifications' => 'sometimes|boolean',
            'preferences.push_notifications' => 'sometimes|boolean',
            'preferences.theme' => 'sometimes|in:light,dark,system',
            'preferences.language' => 'sometimes|string|max:5',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->only(['name', 'email', 'date_of_birth', 'gender']);
        
        // Handle phone - format it properly
        if ($request->filled('phone')) {
            $data['phone'] = $this->formatPhoneNumber($request->phone);
        }
        
        // Handle preferences - store as JSON
        if ($request->has('preferences')) {
            $currentPreferences = $user->preferences ?? [];
            $data['preferences'] = array_merge($currentPreferences, $request->preferences);
        }
        
        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            $data['avatar'] = $this->handleAvatarUpload($request->file('avatar'), $user);
        }

        // Update user
        $user->update($data);

        // If email changed, reset email verification
        if ($request->has('email') && $request->email !== $user->getOriginal('email')) {
            $user->email_verified_at = null;
            $user->save();
            
            // TODO: Send verification email here if needed
        }

        // Get updated avatar URL
        $avatarUrl = $user->avatar ? Storage::disk('public')->url($user->avatar) : null;

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'role' => $user->role,
                'avatar' => $user->avatar,
                'avatar_url' => $avatarUrl,
                'date_of_birth' => $user->date_of_birth,
                'gender' => $user->gender,
                'preferences' => $user->preferences,
                'loyalty_points' => $user->loyalty_points ?? 0,
                'is_active' => $user->is_active,
                'email_verified_at' => $user->email_verified_at,
                'updated_at' => $user->updated_at,
                'is_admin' => $user->role === 'admin',
                'email_verified' => !is_null($user->email_verified_at),
            ]
        ]);
    }

    /**
     * Handle avatar upload (private helper method)
     */
    private function handleAvatarUpload($file, $user)
    {
        // Delete old avatar if exists
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }
        
        // Generate filename
        $extension = $file->getClientOriginalExtension();
        $filename = 'avatar_' . $user->id . '_' . time() . '.' . $extension;
        
        // Store in avatars directory
        $path = $file->storeAs('avatars', $filename, 'public');
        
        return $path;
    }

    /**
     * Format phone number to international format
     */
    private function formatPhoneNumber($phone)
    {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', $phone);
        
        // Check if it's a Kenyan number and format accordingly
        if (strlen($phone) === 9 && substr($phone, 0, 1) !== '0') {
            $phone = '254' . $phone;
        } elseif (strlen($phone) === 10 && substr($phone, 0, 1) === '0') {
            $phone = '254' . substr($phone, 1);
        } elseif (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
            // Already in correct format
        }
        
        // Add + prefix for international format
        if (strlen($phone) === 12 && substr($phone, 0, 3) === '254') {
            return '+' . $phone;
        }
        
        return $phone;
    }

    /**
     * Get membership tier based on loyalty points
     */
    private function getMembershipTier($points)
    {
        if ($points >= 5000) return 'Platinum';
        if ($points >= 2000) return 'Gold';
        if ($points >= 500) return 'Silver';
        return 'Bronze';
    }

    /**
     * Change password
     */
    public function changePassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'current_password' => 'required|string',
            'new_password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'different:current_password',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]{8,}$/'
            ]
        ], [
            'new_password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number and one special character (@$!%*?&#).',
            'new_password.different' => 'New password must be different from current password.'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->current_password, $user->password)) {
            return response()->json(['message' => 'Current password is incorrect'], 400);
        }

        $user->password = Hash::make($request->new_password);
        $user->save();

        return response()->json(['message' => 'Password changed successfully']);
    }

    /**
     * Get user stats
     */
    public function getStats(Request $request)
    {
        $user = $request->user();
        
        $stats = [
            'total_orders' => $user->orders()->count(),
            'pending_orders' => $user->orders()->whereIn('status', ['pending', 'processing'])->count(),
            'completed_orders' => $user->orders()->whereIn('status', ['delivered', 'completed'])->count(),
            'wishlist_count' => $user->wishlist()->count(),
            'saved_addresses' => $user->addresses()->count(),
            'total_spent' => $user->orders()->where('status', 'delivered')->sum('total'),
            'review_count' => $user->reviews()->count(),
            'loyalty_points' => $user->loyalty_points ?? 0,
        ];
        
        return response()->json($stats);
    }

    /**
     * Get user preferences
     */
    public function getPreferences(Request $request)
    {
        $user = $request->user();
        
        $defaultPreferences = [
            'newsletter' => true,
            'sms_notifications' => true,
            'email_notifications' => true,
            'push_notifications' => true,
            'theme' => 'light',
            'language' => 'en',
        ];
        
        $preferences = array_merge($defaultPreferences, $user->preferences ?? []);
        
        return response()->json($preferences);
    }

    /**
     * Update user preferences
     */
    public function updatePreferences(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'newsletter' => 'sometimes|boolean',
            'sms_notifications' => 'sometimes|boolean',
            'email_notifications' => 'sometimes|boolean',
            'push_notifications' => 'sometimes|boolean',
            'theme' => 'sometimes|in:light,dark,system',
            'language' => 'sometimes|string|max:5',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $currentPreferences = $user->preferences ?? [];
        $newPreferences = array_merge($currentPreferences, $request->only([
            'newsletter',
            'sms_notifications',
            'email_notifications',
            'push_notifications',
            'theme',
            'language'
        ]));

        $user->preferences = $newPreferences;
        $user->save();

        return response()->json([
            'message' => 'Preferences updated successfully',
            'preferences' => $newPreferences
        ]);
    }

    /**
     * Upload profile image only (API endpoint)
     */
    public function uploadAvatarOnly(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'avatar' => 'required|image|max:2048|mimes:jpeg,jpg,png,gif,webp',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $path = $this->handleAvatarUpload($request->file('avatar'), $user);
        
        $user->avatar = $path;
        $user->save();

        $avatarUrl = Storage::disk('public')->url($path);

        return response()->json([
            'message' => 'Avatar uploaded successfully',
            'avatar_url' => $avatarUrl,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => $path,
                'avatar_url' => $avatarUrl
            ]
        ]);
    }

    /**
     * Remove avatar
     */
    public function removeAvatar(Request $request)
    {
        $user = $request->user();
        
        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
            $user->avatar = null;
            $user->save();
        }

        return response()->json([
            'message' => 'Avatar removed successfully',
            'avatar_url' => null,
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'avatar' => null,
                'avatar_url' => null
            ]
        ]);
    }

    /**
     * Permanently disable a customer account while preserving order and payment
     * records required for accounting, delivery disputes and legal retention.
     */
    public function deleteAccount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'sometimes|nullable|string',
            'confirmation' => 'required|in:DELETE',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Confirm account deletion and provide your password.',
                'errors' => $validator->errors(),
            ], 422);
        }

        /** @var User $user */
        $user = $request->user();

        if ($user->role !== 'customer') {
            return response()->json([
                'message' => 'Please contact Lando support to request deletion of this account type.',
            ], 403);
        }

        // The authenticated Sanctum session plus an explicit DELETE confirmation
        // is sufficient for accounts created with social sign-in. If a password is
        // supplied, verify it as an additional check.
        if ($request->filled('password') && (!$user->password || !Hash::check($request->input('password'), $user->password))) {
            return response()->json(['message' => 'The password you entered is incorrect.'], 422);
        }

        if ($user->avatar && Storage::disk('public')->exists($user->avatar)) {
            Storage::disk('public')->delete($user->avatar);
        }

        // Remove account-only data. Order, payment and delivery records are
        // deliberately retained for statutory/accounting and dispute purposes.
        // Stop recurring deliveries before closing the customer account.
        $user->subscriptions()->where('status', 'active')->update(['status' => 'cancelled']);

        $user->cart()->delete();
        $user->wishlist()->delete();
        $user->addresses()->whereDoesntHave('orders')->delete();
        $user->preferences()->delete();
        $user->personalizedOffers()->delete();
        $user->productViews()->delete();
        $user->notifications()->delete();
        $user->reviews()->delete();
        $user->tokens()->delete();

        $user->forceFill([
            'name' => 'Deleted account',
            'email' => 'deleted-account-' . $user->id . '@deleted.lando.invalid',
            'phone' => 'deleted-' . $user->id,
            'password' => Hash::make(bin2hex(random_bytes(32))),
            'avatar' => null,
            'date_of_birth' => null,
            'gender' => null,
            'preferences' => null,
            'google_id' => null,
            'facebook_id' => null,
            'loyalty_points' => 0,
            'is_active' => false,
        ])->save();

        $user->delete();

        return response()->json([
            'success' => true,
            'message' => 'Your Lando account has been deleted. Order and payment records may be retained where required by law.',
        ]);
    }

}
