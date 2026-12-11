<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryStaff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DeliveryStaffController extends Controller
{
    /**
     * Display a listing of delivery staff.
     */
    public function index(Request $request)
    {
        try {
            $query = DeliveryStaff::orderBy('created_at', 'desc');

            // Filter by status
            if ($request->has('status') && $request->status !== 'all') {
                $query->where('status', $request->status);
            }

            // Filter by online status
            if ($request->has('online_status')) {
                $query->where('is_online', $request->online_status === 'online');
            }

            // Search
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
     * Store a newly created delivery staff.
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:delivery_staff,email',
            'phone' => 'required|string|max:20',
            'password' => 'required|string|min:6',
            'vehicle_type' => 'required|string|in:bike,scooter,motorcycle,car,van,truck',
            'vehicle_number' => 'required|string|max:50',
            'address' => 'required|string',
            'license_number' => 'nullable|string|max:100',
            'id_proof' => 'nullable|string|max:100',
            'commission_rate' => 'nullable|numeric|min:0|max:100',
            'availability_schedule' => 'nullable|json'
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

            $staff = DeliveryStaff::create([
                'name' => $request->name,
                'email' => $request->email,
                'phone' => $request->phone,
                'password' => Hash::make($request->password),
                'vehicle_type' => $request->vehicle_type,
                'vehicle_number' => $request->vehicle_number,
                'address' => $request->address,
                'license_number' => $request->license_number,
                'id_proof' => $request->id_proof,
                'status' => 'active',
                'is_online' => false,
                'rating' => 0,
                'total_deliveries' => 0,
                'completed_deliveries' => 0,
                'failed_deliveries' => 0,
                'total_earnings' => 0,
                'total_distance' => 0,
                'commission_rate' => $request->commission_rate ?? 100,
                'availability_schedule' => $request->availability_schedule
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Delivery staff created successfully',
                'data' => $staff
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Failed to create delivery staff',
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
            $staff = DeliveryStaff::with(['activeDeliveries', 'recentDeliveries' => function($query) {
                $query->orderBy('created_at', 'desc')->limit(10);
            }])->findOrFail($id);

            // Get detailed stats
            $stats = [
                'total_deliveries' => $staff->total_deliveries,
                'completed_deliveries' => $staff->completed_deliveries,
                'failed_deliveries' => $staff->failed_deliveries,
                'success_rate' => $staff->total_deliveries > 0 
                    ? round($staff->completed_deliveries / $staff->total_deliveries * 100, 2)
                    : 0,
                'total_earnings' => $staff->total_earnings,
                'average_rating' => $staff->rating,
                'current_workload' => $staff->activeDeliveries()->count(),
                'weekly_earnings' => $staff->deliveries()
                    ->where('status', 'delivered')
                    ->where('actual_delivery_time', '>=', now()->startOfWeek())
                    ->sum('delivery_fee')
            ];

            return response()->json([
                'success' => true,
                'data' => [
                    'staff' => $staff,
                    'stats' => $stats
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
            $staff = DeliveryStaff::findOrFail($id);

            $validator = Validator::make($request->all(), [
                'name' => 'sometimes|string|max:255',
                'email' => 'sometimes|email|unique:delivery_staff,email,' . $id,
                'phone' => 'sometimes|string|max:20',
                'password' => 'sometimes|string|min:6',
                'vehicle_type' => 'sometimes|string|in:bike,scooter,motorcycle,car,van,truck',
                'vehicle_number' => 'sometimes|string|max:50',
                'address' => 'sometimes|string',
                'license_number' => 'nullable|string|max:100',
                'id_proof' => 'nullable|string|max:100',
                'status' => 'sometimes|string|in:active,inactive,suspended,on_leave',
                'commission_rate' => 'nullable|numeric|min:0|max:100',
                'availability_schedule' => 'nullable|json'
            ]);

            if ($validator->fails()) {
                return response()->json([
                    'success' => false,
                    'errors' => $validator->errors()
                ], 422);
            }

            $updateData = $request->except(['password']);

            if ($request->filled('password')) {
                $updateData['password'] = Hash::make($request->password);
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
                'message' => 'Failed to update delivery staff',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle online status of delivery staff.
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
            $staff = DeliveryStaff::findOrFail($id);
            
            // Check if staff is active before allowing online status
            if ($request->is_online && $staff->status !== 'active') {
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
                'data' => [
                    'is_online' => $staff->is_online,
                    'last_login_at' => $staff->last_login_at
                ]
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to update online status'
            ], 500);
        }
    }

    /**
     * Get delivery staff performance stats.
     */
    public function performance(Request $request, string $id)
    {
        try {
            $staff = DeliveryStaff::findOrFail($id);
            
            $period = $request->get('period', 'week');
            
            switch ($period) {
                case 'day':
                    $startDate = now()->startOfDay();
                    break;
                case 'week':
                    $startDate = now()->startOfWeek();
                    break;
                case 'month':
                    $startDate = now()->startOfMonth();
                    break;
                case 'year':
                    $startDate = now()->startOfYear();
                    break;
                default:
                    $startDate = now()->startOfWeek();
            }

            $deliveries = $staff->deliveries()
                ->where('created_at', '>=', $startDate)
                ->select(
                    DB::raw('DATE(created_at) as date'),
                    DB::raw('COUNT(*) as total'),
                    DB::raw("SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed"),
                    DB::raw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed"),
                    DB::raw('SUM(delivery_fee) as earnings')
                )
                ->groupBy(DB::raw('DATE(created_at)'))
                ->orderBy('date')
                ->get();

            $performance = [
                'period' => $period,
                'total_deliveries' => $deliveries->sum('total'),
                'completed_deliveries' => $deliveries->sum('completed'),
                'failed_deliveries' => $deliveries->sum('failed'),
                'total_earnings' => $deliveries->sum('earnings'),
                'daily_breakdown' => $deliveries,
                'average_rating' => $staff->rating,
                'success_rate' => $deliveries->sum('total') > 0 
                    ? round($deliveries->sum('completed') / $deliveries->sum('total') * 100, 2)
                    : 0
            ];

            return response()->json([
                'success' => true,
                'data' => $performance
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to fetch performance data'
            ], 500);
        }
    }

    /**
     * Remove the specified delivery staff.
     */
    public function destroy(string $id)
    {
        try {
            $staff = DeliveryStaff::findOrFail($id);
            
            // Check if staff has active deliveries
            $activeDeliveries = $staff->activeDeliveries()->count();
            
            if ($activeDeliveries > 0) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot delete staff with {$activeDeliveries} active deliveries. Please reassign or complete them first."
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
     * Get statistics for delivery staff dashboard.
     */
    private function getStats()
    {
        try {
            $totalStaff = DeliveryStaff::count();
            $activeStaff = DeliveryStaff::where('status', 'active')->count();
            $onlineStaff = DeliveryStaff::where('is_online', true)->count();
            $onLeave = DeliveryStaff::where('status', 'on_leave')->count();
            $suspended = DeliveryStaff::where('status', 'suspended')->count();

            // Average performance metrics
            $avgRating = DeliveryStaff::where('rating', '>', 0)->avg('rating') ?? 0;
            $avgDeliveries = DeliveryStaff::avg('total_deliveries') ?? 0;
            $totalEarnings = DeliveryStaff::sum('total_earnings') ?? 0;

            return [
                'total_staff' => $totalStaff,
                'active_staff' => $activeStaff,
                'online_staff' => $onlineStaff,
                'on_leave' => $onLeave,
                'suspended' => $suspended,
                'average_rating' => round($avgRating, 1),
                'average_deliveries' => round($avgDeliveries, 0),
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
                'average_deliveries' => 0,
                'total_earnings' => 0
            ];
        }
    }
}