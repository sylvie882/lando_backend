<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;  // Changed from DeliveryStaff to User
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DeliveryStaffController extends Controller
{
    /**
     * Display a listing of delivery staff from users table.
     */
    public function index(Request $request)
    {
        try {
            $query = User::where('role', 'delivery_staff')
                ->orderBy('created_at', 'desc');

            if ($request->has('status') && $request->status !== 'all') {
                $query->where('is_active', $request->status === 'active');
            }

            if ($request->has('online_status')) {
                $query->where('is_online', $request->online_status === 'online');
            }

            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('vehicle_number', 'like', "%{$search}%");
                });
            }

            $staff = $query->paginate($request->per_page ?? 20);

            // Transform data to match frontend expectations
            $staff->getCollection()->transform(function($item) {
                return [
                    'id' => $item->id,
                    'name' => $item->name,
                    'email' => $item->email,
                    'phone' => $item->phone,
                    'vehicle_type' => $item->vehicle_type,
                    'vehicle_number' => $item->vehicle_number,
                    'address' => $item->address,
                    'status' => $item->is_active ? 'active' : 'inactive',
                    'is_online' => $item->is_online ?? false,
                    'rating' => $item->delivery_rating ?? 5.0,
                    'total_deliveries' => $item->total_deliveries ?? 0,
                    'completed_deliveries' => $item->completed_deliveries ?? 0,
                    'total_earnings' => $item->total_earnings ?? 0,
                    'commission_rate' => 15.00,
                    'created_at' => $item->created_at,
                    'updated_at' => $item->updated_at,
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $staff,
                'stats' => $this->getStats()
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch delivery staff',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created delivery staff in users table.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'required|string|max:255|unique:users,phone',
            'password' => 'required|string|min:6',
            'vehicle_type' => 'required|string|in:bike,car,scooter,motorcycle,van,truck',
            'vehicle_number' => 'required|string|max:255',
            'address' => 'nullable|string',
            'license_number' => 'nullable|string|max:255',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Create delivery staff in users table
            $staff = User::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'role' => 'delivery_staff',
                'vehicle_type' => $request->vehicle_type,
                'vehicle_number' => $request->vehicle_number,
                'address' => $request->address,
                'license_number' => $request->license_number,
                'is_active' => true,
                'is_online' => false,
                'delivery_rating' => 5.00,
                'total_deliveries' => 0,
                'completed_deliveries' => 0,
                'total_earnings' => 0,
                'email_verified_at' => now(),
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Delivery staff created successfully',
                'data' => [
                    'id' => $staff->id,
                    'name' => $staff->name,
                    'email' => $staff->email,
                    'phone' => $staff->phone,
                    'vehicle_type' => $staff->vehicle_type,
                    'vehicle_number' => $staff->vehicle_number,
                    'status' => 'active',
                    'is_online' => false,
                ]
            ], 201);

        } catch (\Illuminate\Database\QueryException $e) {
            DB::rollBack();
            
            $errorMessage = 'Failed to create delivery staff: ';
            if (str_contains($e->getMessage(), 'Duplicate entry')) {
                if (str_contains($e->getMessage(), 'email')) {
                    $errorMessage .= 'Email address already exists.';
                } elseif (str_contains($e->getMessage(), 'phone')) {
                    $errorMessage .= 'Phone number already exists.';
                } else {
                    $errorMessage .= 'Duplicate entry detected.';
                }
            } else {
                $errorMessage .= $e->getMessage();
            }
            
            return response()->json([
                'success' => false,
                'message' => $errorMessage,
                'error' => $e->getMessage()
            ], 500);
        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create delivery staff: ' . $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified delivery staff.
     */
    public function show(string $id)
    {
        try {
            $staff = User::where('role', 'delivery_staff')->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => [
                    'id' => $staff->id,
                    'name' => $staff->name,
                    'email' => $staff->email,
                    'phone' => $staff->phone,
                    'vehicle_type' => $staff->vehicle_type,
                    'vehicle_number' => $staff->vehicle_number,
                    'address' => $staff->address,
                    'license_number' => $staff->license_number,
                    'status' => $staff->is_active ? 'active' : 'inactive',
                    'is_online' => $staff->is_online ?? false,
                    'rating' => $staff->delivery_rating ?? 5.0,
                    'total_deliveries' => $staff->total_deliveries ?? 0,
                    'completed_deliveries' => $staff->completed_deliveries ?? 0,
                    'total_earnings' => $staff->total_earnings ?? 0,
                    'created_at' => $staff->created_at,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery staff not found'
            ], 404);
        }
    }

    /**
     * Update the specified delivery staff.
     */
    public function update(Request $request, string $id)
    {
        try {
            $staff = User::where('role', 'delivery_staff')->findOrFail($id);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|unique:users,email,' . $id,
                'phone' => 'sometimes|string|max:255|unique:users,phone,' . $id,
                'password' => 'sometimes|string|min:6',
                'vehicle_type' => 'sometimes|string|in:bike,car,scooter,motorcycle,van,truck',
                'vehicle_number' => 'sometimes|string|max:255',
                'address' => 'sometimes|string',
                'license_number' => 'nullable|string|max:255',
                'is_active' => 'sometimes|boolean',
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $updateData = $request->except(['password', 'role']);

            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
            }

            // Map status to is_active
            if ($request->has('status')) {
                $updateData['is_active'] = $request->status === 'active';
            }

            $staff->update($updateData);

            return response()->json([
                'success' => true,
                'message' => 'Delivery staff updated successfully',
                'data' => $staff
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update delivery staff: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle online status.
     */
    public function toggleOnline(Request $request, string $id)
    {
        $validator = Validator::make($request->all(), [
            'is_online' => 'required|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            $staff = User::where('role', 'delivery_staff')->findOrFail($id);
            
            if ($request->is_online && !$staff->is_active) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cannot set online status for inactive staff'
                ], 400);
            }

            $staff->is_online = $request->is_online;
            $staff->last_login_at = $request->is_online ? now() : $staff->last_login_at;
            $staff->save();

            return response()->json([
                'success' => true,
                'message' => $request->is_online ? 'Staff is now online' : 'Staff is now offline',
                'data' => ['is_online' => $staff->is_online]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update online status'
            ], 500);
        }
    }

    /**
     * Remove the specified delivery staff.
     */
    public function destroy(string $id)
    {
        try {
            $staff = User::where('role', 'delivery_staff')->findOrFail($id);
            
            // Check if staff has active deliveries
            $activeDeliveries = \App\Models\Delivery::where('delivery_staff_id', $id)
                ->whereIn('status', ['assigned', 'in_transit', 'out_for_delivery'])
                ->count();
            
            if ($activeDeliveries > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot delete staff with {$activeDeliveries} active deliveries"
                ], 400);
            }

            $staff->delete();

            return response()->json([
                'success' => true,
                'message' => 'Delivery staff deleted successfully'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete delivery staff'
            ], 500);
        }
    }

    /**
     * Get staff performance stats.
     */
    public function performance(Request $request, string $id)
    {
        try {
            $staff = User::where('role', 'delivery_staff')->findOrFail($id);
            
            $totalDeliveries = $staff->total_deliveries ?? 0;
            $completedDeliveries = $staff->completed_deliveries ?? 0;
            
            return response()->json([
                'success' => true,
                'data' => [
                    'total_deliveries' => $totalDeliveries,
                    'completed_deliveries' => $completedDeliveries,
                    'failed_deliveries' => $staff->failed_deliveries ?? 0,
                    'success_rate' => $totalDeliveries > 0 
                        ? round($completedDeliveries / $totalDeliveries * 100, 2)
                        : 0,
                    'total_earnings' => $staff->total_earnings ?? 0,
                    'average_rating' => $staff->delivery_rating ?? 5.0,
                    'commission_rate' => 15.00
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch performance data'
            ], 500);
        }
    }

    private function getStats()
    {
        try {
            $totalStaff = User::where('role', 'delivery_staff')->count();
            $activeStaff = User::where('role', 'delivery_staff')->where('is_active', true)->count();
            $onlineStaff = User::where('role', 'delivery_staff')->where('is_online', true)->count();
            $avgRating = User::where('role', 'delivery_staff')->avg('delivery_rating') ?? 0;
            $totalEarnings = User::where('role', 'delivery_staff')->sum('total_earnings') ?? 0;

            return [
                'total_staff' => $totalStaff,
                'active_staff' => $activeStaff,
                'online_staff' => $onlineStaff,
                'on_leave' => 0,
                'suspended' => $totalStaff - $activeStaff,
                'average_rating' => round($avgRating, 1),
                'total_earnings' => $totalEarnings
            ];
        } catch (\Exception $e) {
            return [
                'total_staff' => 0,
                'active_staff' => 0,
                'online_staff' => 0,
                'on_leave' => 0,
                'suspended' => 0,
                'average_rating' => 0,
                'total_earnings' => 0
            ];
        }
    }
}