<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Password;
use Laravel\Socialite\Facades\Socialite;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    /**
     * Register a new user
     * Note: Admin users cannot be registered through this endpoint
     */
    public function register(Request $request)
    {
        // Log incoming request for debugging
        \Log::info('Registration attempt:', $request->all());
        
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'phone' => 'required|string|max:20|unique:users',
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]{8,}$/'
            ],
            'role' => 'sometimes|in:customer,delivery_staff,vendor' // admin is not allowed
        ], [
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number and one special character (@$!%*?&#).',
            'role.in' => 'Invalid role. Allowed roles: customer, delivery_staff, vendor'
        ]);

        \Log::info('Validation errors:', $validator->errors()->toArray());

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Prevent admin registration through API
        $role = $request->role ?? 'customer';
        if ($role === 'admin') {
            return response()->json([
                'message' => 'Admin users cannot be registered through this endpoint'
            ], 403);
        }

        try {
            // Clean phone number (remove any non-numeric characters except +)
            $cleanPhone = preg_replace('/[^0-9+]/', '', $request->phone);
            // If no + prefix and starts with 0, convert to +254 format
            if (substr($cleanPhone, 0, 1) === '0') {
                $cleanPhone = '+254' . substr($cleanPhone, 1);
            } elseif (substr($cleanPhone, 0, 1) !== '+' && strlen($cleanPhone) === 9) {
                $cleanPhone = '+254' . $cleanPhone;
            }
            
            $user = User::create([
                'name' => trim($request->name),
                'email' => strtolower(trim($request->email)),
                'phone' => $cleanPhone,
                'password' => Hash::make($request->password),
                'role' => $role,
                'is_active' => true,
                'email_verified_at' => now() // Auto-verify for now
            ]);

            // Create cart only for customers
            if ($role === 'customer') {
                $user->cart()->create();
            }

            // Create token with role-based abilities
            $token = $user->createToken('auth_token', $this->getAbilitiesForRole($role))->plainTextToken;

            \Log::info('User registered successfully:', [
                'user_id' => $user->id,
                'role' => $user->role,
                'abilities' => $this->getAbilitiesForRole($role)
            ]);

            return response()->json([
                'message' => 'User registered successfully',
                'user' => $user->only(['id', 'name', 'email', 'phone', 'role', 'is_active']),
                'token' => $token,
                'token_type' => 'Bearer',
                'abilities' => $this->getAbilitiesForRole($role)
            ], 201);
            
        } catch (\Exception $e) {
            \Log::error('Registration error:', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return response()->json([
                'message' => 'Registration failed. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    /**
     * Login user (for regular users)
     */
    public function login(Request $request)
    {
        \Log::info('User login attempt:', $request->all());
        
        $validator = Validator::make($request->all(), [
            'email' => 'required_without:phone|email',
            'phone' => 'required_without:email|string',
            'password' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Prepare credentials
        $credentials = ['password' => $request->password];
        $loginField = '';
        
        if ($request->filled('email')) {
            $credentials['email'] = strtolower(trim($request->email));
            $loginField = 'email';
            $user = User::where('email', $credentials['email'])->first();
        } else {
            // Clean phone number for login
            $cleanPhone = preg_replace('/[^0-9+]/', '', $request->phone);
            // Convert to consistent format
            if (substr($cleanPhone, 0, 1) === '0') {
                $cleanPhone = '+254' . substr($cleanPhone, 1);
            } elseif (substr($cleanPhone, 0, 1) !== '+' && strlen($cleanPhone) === 9) {
                $cleanPhone = '+254' . $cleanPhone;
            }
            $credentials['phone'] = $cleanPhone;
            $loginField = 'phone';
            
            // Try to find user with exact phone or different formats
            $user = User::where('phone', $cleanPhone)
                ->orWhere('phone', 'like', '%' . substr($cleanPhone, -9)) // Last 9 digits
                ->orWhere('phone', '0' . substr($cleanPhone, -9)) // Kenyan format
                ->first();
        }

        \Log::info('Login debug:', [
            'login_field' => $loginField,
            'credentials' => $credentials,
            'user_found' => $user ? true : false
        ]);

        // Check if user exists
        if (!$user) {
            \Log::warning('Login failed: User not found', ['credentials' => $credentials]);
            return response()->json([
                'message' => 'Invalid credentials',
                'hint' => 'No account found with these details'
            ], 401);
        }

        // Check if password is correct
        if (!Hash::check($request->password, $user->password)) {
            \Log::warning('Login failed: Incorrect password', [
                'user_id' => $user->id,
                'email' => $user->email
            ]);
            return response()->json([
                'message' => 'Invalid credentials',
                'hint' => 'Incorrect password'
            ], 401);
        }

        // Check if account is active
        if (!$user->is_active) {
            \Log::warning('Login failed: Account inactive', [
                'user_id' => $user->id,
                'email' => $user->email
            ]);
            return response()->json([
                'message' => 'Account is deactivated',
                'details' => 'Please contact support to reactivate your account'
            ], 403);
        }

        // Log successful login attempt details
        \Log::info('Login successful:', [
            'user_id' => $user->id,
            'email' => $user->email,
            'role' => $user->role,
            'is_active' => $user->is_active
        ]);

        // Create token with role-based abilities
        $abilities = $this->getAbilitiesForRole($user->role);
        $token = $user->createToken('auth_token', $abilities)->plainTextToken;

        // Update last login time
        $user->update(['last_login_at' => now()]);

        // Return user data based on role
        $userData = $user->only(['id', 'name', 'email', 'phone', 'role', 'avatar', 'is_active']);
        
        // Don't add admin-specific data for regular login
        if ($user->isAdminPanelUser()) {
            return response()->json([
                'message' => 'Please use admin login endpoint',
                'hint' => 'Admins should use /api/admin/login'
            ], 401);
        }

        return response()->json([
            'message' => 'Login successful',
            'user' => $userData,
            'token' => $token,
            'token_type' => 'Bearer',
            'abilities' => $abilities,
            'role' => $user->role
        ]);
    }

    /**
     * ADMIN LOGIN - Separate endpoint for admin authentication
     */
    public function adminLogin(Request $request)
    {
        \Log::info('Admin login attempt:', $request->all());
        
        $validator = Validator::make($request->all(), [
            'email' => 'required|email',
            'password' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $credentials = [
            'email' => strtolower(trim($request->email)),
            'password' => $request->password
        ];

        $user = User::where('email', $credentials['email'])->first();

        // Check if user exists
        if (!$user) {
            \Log::warning('Admin login failed: User not found', ['email' => $credentials['email']]);
            return response()->json([
                'message' => 'Invalid credentials',
                'hint' => 'No account found with this email'
            ], 401);
        }

        // Check if password is correct
        if (!Hash::check($credentials['password'], $user->password)) {
            \Log::warning('Admin login failed: Incorrect password', [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role
            ]);
            return response()->json([
                'message' => 'Invalid credentials',
                'hint' => 'Incorrect password'
            ], 401);
        }

        // Check if user is admin
        if (!$user->isAdminPanelUser()) {
            \Log::warning('Admin login failed: Not an admin', [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role
            ]);
            return response()->json([
                'message' => 'Access denied',
                'hint' => 'Admin privileges required. Please use regular login.'
            ], 403);
        }

        // Check if account is active
        if (!$user->is_active) {
            \Log::warning('Admin login failed: Account inactive', [
                'user_id' => $user->id,
                'email' => $user->email
            ]);
            return response()->json([
                'message' => 'Account is deactivated',
                'details' => 'Please contact system administrator'
            ], 403);
        }

        \Log::info('Admin login successful:', [
            'admin_id' => $user->id,
            'email' => $user->email
        ]);

        // Token abilities do not replace server-side module permission checks.
        $abilities = ['admin'];
        $modulePermissions = $user->hasAdminPermission('dashboard.view') ? ($user->admin_permissions ?? ($user->role === 'admin' ? ['dashboard.view','pos.access','transactions.view','products.manage','inventory.manage','sales.view','customers.manage','purchases.manage','suppliers.manage','expenses.manage','banking.view','reports.view','staff.manage','marketing.manage','reviews.manage','support.manage','deliveries.manage','finance.view','settings.manage'] : [])) : ($user->admin_permissions ?? []);
        $token = $user->createToken('admin_token', $abilities)->plainTextToken;

        // Update last login time
        $user->update(['last_login_at' => now()]);

        return response()->json([
            'message' => 'Admin login successful',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'is_admin' => true,
                'admin_permissions' => $modulePermissions,
                'avatar' => $user->avatar,
                'last_login_at' => $user->last_login_at
            ],
            'token' => $token,
            'token_type' => 'Bearer',
            'permissions' => $modulePermissions,
            'redirect_to' => '/admin/dashboard'
        ]);
    }

    /**
     * Logout user
     */
    public function logout(Request $request)
    {
        try {
            $user = $request->user();
            \Log::info('Logout:', [
                'user_id' => $user->id,
                'email' => $user->email,
                'role' => $user->role
            ]);
            
            $request->user()->currentAccessToken()->delete();
            return response()->json(['message' => 'Logged out successfully']);
        } catch (\Exception $e) {
            \Log::error('Logout error:', ['error' => $e->getMessage()]);
            return response()->json(['message' => 'Logout failed'], 500);
        }
    }

    /**
     * Get authenticated user with related data
     */
    public function user(Request $request)
    {
        $user = $request->user();
        
        // Load relationships based on user role
        if ($user->role === 'customer') {
            $user->load([
                'addresses',
                'cart.items.product' => function ($query) {
                    $query->select('id', 'name', 'price', 'thumbnail', 'stock_quantity');
                }
            ]);
        }
        // vendorProfile / deliveryProfile relationships are not defined on User model yet
        // — skipping those loads to avoid 500 errors
        
        $userData = $user->only([
            'id', 'name', 'email', 'phone', 'role', 'avatar', 
            'date_of_birth', 'gender', 'is_active', 'last_login_at'
        ]);
        
        // Add role-specific data
        if ($user->role === 'customer') {
            $userData['addresses'] = $user->addresses;
            $userData['cart'] = $user->cart;
        }
        
        // Add admin-specific data
        if ($user->role === 'admin') {
            $userData['is_admin'] = true;
            $userData['permissions'] = $this->getAbilitiesForRole('admin');
        }
        
        return response()->json([
            'user' => $userData,
            'role' => $user->role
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
            'gender' => 'sometimes|in:male,female,other',
            'avatar' => 'sometimes|image|max:2048|mimes:jpg,jpeg,png,gif'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->only(['name', 'email', 'date_of_birth', 'gender']);
        
        // Clean phone if provided
        if ($request->filled('phone')) {
            $cleanPhone = preg_replace('/[^0-9+]/', '', $request->phone);
            // Convert to consistent format
            if (substr($cleanPhone, 0, 1) === '0') {
                $cleanPhone = '+254' . substr($cleanPhone, 1);
            } elseif (substr($cleanPhone, 0, 1) !== '+' && strlen($cleanPhone) === 9) {
                $cleanPhone = '+254' . $cleanPhone;
            }
            $data['phone'] = $cleanPhone;
        }
        
        // Handle avatar upload
        if ($request->hasFile('avatar')) {
            // Delete old avatar if exists
            if ($user->avatar && \Storage::disk('public')->exists($user->avatar)) {
                \Storage::disk('public')->delete($user->avatar);
            }
            
            $filename = 'avatar_' . $user->id . '_' . time() . '.' . $request->avatar->extension();
            $path = $request->file('avatar')->storeAs('avatars', $filename, 'public');
            $data['avatar'] = $path;
        }

        $user->update($data);

        return response()->json([
            'message' => 'Profile updated successfully',
            'user' => $user->only(['id', 'name', 'email', 'phone', 'role', 'avatar', 'date_of_birth', 'gender'])
        ]);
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

        // Revoke all tokens except current
        $user->tokens()->where('id', '!=', $request->user()->currentAccessToken()->id)->delete();

        return response()->json(['message' => 'Password changed successfully']);
    }

    /**
     * Forgot password request
     */
    public function forgotPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email'
        ], [
            'email.exists' => 'No account found with this email address.'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $status = Password::sendResetLink(
            $request->only('email'),
            function ($user, $token) {
                // Customize the reset link URL if needed
                $user->sendPasswordResetNotification($token);
            }
        );

        \Log::info('Forgot password request:', [
            'email' => $request->email,
            'status' => $status
        ]);

        return $status === Password::RESET_LINK_SENT
            ? response()->json([
                'message' => 'Password reset link has been sent to your email address.',
                'status' => 'success'
            ])
            : response()->json([
                'message' => 'Unable to send reset link. Please try again later.',
                'status' => 'error'
            ], 400);
    }

    /**
     * Reset password
     */
    public function resetPassword(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'token' => 'required',
            'email' => 'required|email|exists:users,email',
            'password' => [
                'required',
                'string',
                'min:8',
                'confirmed',
                'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[@$!%*?&#])[A-Za-z\d@$!%*?&#]{8,}$/'
            ]
        ], [
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one number and one special character (@$!%*?&#).'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $status = Password::reset(
            $request->only('email', 'password', 'password_confirmation', 'token'),
            function ($user, $password) {
                $user->forceFill([
                    'password' => Hash::make($password),
                    'remember_token' => Str::random(60),
                ])->save();

                event(new PasswordReset($user));
                
                // Revoke all existing tokens
                $user->tokens()->delete();
                
                \Log::info('Password reset successful:', ['user_id' => $user->id]);
            }
        );

        return $status === Password::PASSWORD_RESET
            ? response()->json([
                'message' => 'Password has been reset successfully. You can now login with your new password.',
                'status' => 'success'
            ])
            : response()->json([
                'message' => 'Unable to reset password. The token may be invalid or expired.',
                'status' => 'error'
            ], 400);
    }

    /**
     * Social login - Google
     */
    public function redirectToGoogle()
    {
        return Socialite::driver('google')
            ->stateless()
            ->redirect();
    }

    public function handleGoogleCallback(Request $request)
    {
        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
            
            \Log::info('Google OAuth callback:', [
                'email' => $googleUser->getEmail(),
                'name' => $googleUser->getName(),
                'id' => $googleUser->getId()
            ]);
            
            $user = User::where('email', $googleUser->getEmail())->first();
            
            if (!$user) {
                // Generate a Kenyan phone number format for the user
                $phone = '+2547' . rand(10000000, 99999999);
                
                // Create new user for Google login
                $user = User::create([
                    'name' => $googleUser->getName(),
                    'email' => $googleUser->getEmail(),
                    'phone' => $phone,
                    'password' => Hash::make(Str::random(16)), // Random secure password
                    'google_id' => $googleUser->getId(),
                    'avatar' => $googleUser->getAvatar(),
                    'email_verified_at' => now(),
                    'is_active' => true,
                    'role' => 'customer' // Default role for social login
                ]);
                
                // Create cart for customer
                $user->cart()->create();
                
                \Log::info('New user created via Google OAuth:', ['user_id' => $user->id]);
            } else {
                // Update existing user with Google ID if not set
                if (!$user->google_id) {
                    $user->update([
                        'google_id' => $googleUser->getId(),
                        'avatar' => $googleUser->getAvatar() ?? $user->avatar,
                        'email_verified_at' => now()
                    ]);
                }
                
                \Log::info('Existing user logged in via Google OAuth:', ['user_id' => $user->id]);
            }
            
            $abilities = $this->getAbilitiesForRole($user->role);
            $token = $user->createToken('auth_token', $abilities)->plainTextToken;

            // Update last login time
            $user->update(['last_login_at' => now()]);
            
            return response()->json([
                'message' => 'Login successful',
                'user' => $user->only(['id', 'name', 'email', 'phone', 'role', 'avatar', 'is_active']),
                'token' => $token,
                'token_type' => 'Bearer',
                'abilities' => $abilities,
                'is_social_login' => true
            ]);
        } catch (\Exception $e) {
            \Log::error('Google login error:', ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            return response()->json([
                'message' => 'Social login failed. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 400);
        }
    }

    /**
     * Check if email exists
     */
    public function checkEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $exists = User::where('email', strtolower(trim($request->email)))->exists();
        
        return response()->json([
            'exists' => $exists,
            'message' => $exists ? 'Email already registered' : 'Email available'
        ]);
    }

    /**
     * Check if phone exists
     */
    public function checkPhone(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'phone' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $cleanPhone = preg_replace('/[^0-9+]/', '', $request->phone);
        // Convert to consistent format
        if (substr($cleanPhone, 0, 1) === '0') {
            $cleanPhone = '+254' . substr($cleanPhone, 1);
        } elseif (substr($cleanPhone, 0, 1) !== '+' && strlen($cleanPhone) === 9) {
            $cleanPhone = '+254' . $cleanPhone;
        }
        
        $exists = User::where('phone', $cleanPhone)
            ->orWhere('phone', 'like', '%' . substr($cleanPhone, -9)) // Last 9 digits
            ->exists();
        
        return response()->json([
            'exists' => $exists,
            'message' => $exists ? 'Phone number already registered' : 'Phone number available'
        ]);
    }

    /**
     * Deactivate account
     */
    public function deactivateAccount(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'password' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();

        if (!Hash::check($request->password, $user->password)) {
            return response()->json(['message' => 'Password is incorrect'], 400);
        }

        $user->update(['is_active' => false]);
        
        // Revoke all tokens
        $user->tokens()->delete();

        return response()->json(['message' => 'Account deactivated successfully']);
    }

    /**
     * DEBUG ENDPOINT: Check login status
     */
    public function debugLogin(Request $request)
    {
        $email = $request->email;
        $phone = $request->phone;
        
        $user = null;
        
        if ($email) {
            $user = User::where('email', strtolower(trim($email)))->first();
        } elseif ($phone) {
            $cleanPhone = preg_replace('/[^0-9+]/', '', $phone);
            // Convert to consistent format
            if (substr($cleanPhone, 0, 1) === '0') {
                $cleanPhone = '+254' . substr($cleanPhone, 1);
            } elseif (substr($cleanPhone, 0, 1) !== '+' && strlen($cleanPhone) === 9) {
                $cleanPhone = '+254' . $cleanPhone;
            }
            
            $user = User::where('phone', $cleanPhone)
                ->orWhere('phone', 'like', '%' . substr($cleanPhone, -9))
                ->first();
        }
        
        if (!$user) {
            return response()->json(['message' => 'User not found'], 404);
        }
        
        return response()->json([
            'user_exists' => true,
            'user_id' => $user->id,
            'email' => $user->email,
            'phone' => $user->phone,
            'role' => $user->role,
            'is_active' => $user->is_active,
            'password_hash' => substr($user->password, 0, 20) . '...',
            'created_at' => $user->created_at,
            'abilities' => $this->getAbilitiesForRole($user->role)
        ]);
    }

    /**
     * Helper method: Get abilities for role
     */
    private function getAbilitiesForRole($role)
    {
        $abilities = [];
        
        switch ($role) {
            case 'admin':
                $abilities = ['*']; // Full access
                break;
            case 'vendor':
                $abilities = [
                    'manage-products',
                    'view-orders',
                    'update-order-status',
                    'view-analytics'
                ];
                break;
            case 'delivery_staff':
                $abilities = [
                    'view-deliveries',
                    'update-delivery-status',
                    'view-delivery-history'
                ];
                break;
            case 'customer':
                $abilities = [
                    'place-orders',
                    'view-orders',
                    'manage-address',
                    'manage-cart',
                    'write-reviews'
                ];
                break;
            default:
                $abilities = ['basic-access'];
        }
        
        return $abilities;
    }



/**
 * Check if Google user exists
 */
public function checkGoogleUser(Request $request)
{
    $validator = Validator::make($request->all(), [
        'email' => 'required|email'
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    $user = User::where('email', $request->email)
        ->whereNotNull('google_id')
        ->first();

    return response()->json([
        'exists' => $user ? true : false,
        'user' => $user ? $user->only(['id', 'name', 'email', 'role']) : null
    ]);
}

/**
 * Link Google account to existing user
 */
public function linkGoogleAccount(Request $request)
{
    $validator = Validator::make($request->all(), [
        'email' => 'required|email|exists:users,email',
        'google_id' => 'required|string'
    ]);

    if ($validator->fails()) {
        return response()->json(['errors' => $validator->errors()], 422);
    }

    $user = User::where('email', $request->email)->first();
    
    // Check if Google account is already linked to another user
    $existingGoogleUser = User::where('google_id', $request->google_id)
        ->where('id', '!=', $user->id)
        ->first();
        
    if ($existingGoogleUser) {
        return response()->json([
            'message' => 'This Google account is already linked to another user'
        ], 400);
    }

    $user->update([
        'google_id' => $request->google_id,
        'email_verified_at' => now()
    ]);

    return response()->json([
        'message' => 'Google account linked successfully',
        'user' => $user->only(['id', 'name', 'email', 'role', 'google_id'])
    ]);
}

/**
 * Unlink Google account
 */
public function unlinkGoogleAccount(Request $request)
{
    $user = $request->user();
    
    if (!$user->google_id) {
        return response()->json([
            'message' => 'No Google account is linked to this user'
        ], 400);
    }

    $user->update(['google_id' => null]);

    return response()->json([
        'message' => 'Google account unlinked successfully'
    ]);
}


    /**
     * Role check endpoint (for frontend)
     */
    public function checkRole(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json(['message' => 'Not authenticated'], 401);
        }
        
        return response()->json([
            'role' => $user->role,
            'is_admin' => $user->role === 'admin',
            'abilities' => $this->getAbilitiesForRole($user->role),
            'has_ability' => [
                'can_manage_users' => $user->role === 'admin',
                'can_manage_products' => in_array($user->role, ['admin', 'vendor']),
                'can_place_orders' => in_array($user->role, ['admin', 'customer'])
            ]
        ]);
    }

    /**
     * Verify email
     */
    public function verifyEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email',
            'token' => 'required|string'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();

        // For now, we'll auto-verify for simplicity
        // In production, you'd verify against the token
        $user->update(['email_verified_at' => now()]);

        return response()->json([
            'message' => 'Email verified successfully',
            'user' => $user->only(['id', 'email', 'email_verified_at'])
        ]);
    }

    /**
     * Resend verification email
     */
    public function resendVerificationEmail(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'required|email|exists:users,email'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::where('email', $request->email)->first();

        // In production, you'd send a verification email here
        // For now, we'll just return a success message

        return response()->json([
            'message' => 'Verification email sent successfully',
            'user_id' => $user->id
        ]);
    }

    /**
     * Get user by token (for frontend routing)
     */
    public function getUserByToken(Request $request)
    {
        $user = $request->user();
        
        if (!$user) {
            return response()->json(['message' => 'Invalid token'], 401);
        }

        // Load necessary relationships
        if ($user->role === 'customer') {
            $user->load(['cart.items.product']);
        }

        return response()->json([
            'user' => $user->only(['id', 'name', 'email', 'phone', 'role', 'avatar', 'is_active']),
            'abilities' => $this->getAbilitiesForRole($user->role),
            'redirect_to' => $user->role === 'admin' ? '/admin/dashboard' : '/'
        ]);
    }
}