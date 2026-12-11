<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * DeliveryStaffApiController
 *
 * Self-service endpoints consumed by the delivery staff mobile dashboard.
 * All routes require Sanctum auth with the 'delivery' ability guard.
 *
 * Routes to register in routes/api.php (inside the delivery-staff sanctum guard group):
 *
 *   Route::middleware(['auth:sanctum'])->prefix('delivery-staff')->group(function () {
 *       Route::get('stats',                             [DeliveryStaffApiController::class, 'stats']);
 *       Route::get('deliveries',                        [DeliveryStaffApiController::class, 'deliveries']);
 *       Route::put('online-status',                     [DeliveryStaffApiController::class, 'onlineStatus']);
 *       Route::put('deliveries/{id}/status',            [DeliveryStaffApiController::class, 'updateStatus']);
 *       Route::post('deliveries/{id}/verify',           [DeliveryStaffApiController::class, 'verifyOtp']);
 *       Route::post('deliveries/{id}/location',         [DeliveryStaffApiController::class, 'updateLocation']);
 *   });
 */
class DeliveryStaffApiController extends Controller
{
    /**
     * Guard: only DeliveryStaff models may use these routes.
     */
    private function staff(Request $request)
    {
        return $request->user();
    }

    // ------------------------------------------------------------------
    // GET /api/delivery-staff/stats
    // ------------------------------------------------------------------
    public function stats(Request $request)
    {
        try {
            $staff = $this->staff($request);

            $today = Carbon::today();
            $weekStart = Carbon::now()->startOfWeek();

            $todayEarnings = Delivery::where('delivery_staff_id', $staff->id)
                ->where('status', 'delivered')
                ->whereDate('actual_delivery_time', $today)
                ->sum('delivery_fee');

            $weekEarnings = Delivery::where('delivery_staff_id', $staff->id)
                ->where('status', 'delivered')
                ->where('actual_delivery_time', '>=', $weekStart)
                ->sum('delivery_fee');

            $activeCount = Delivery::where('delivery_staff_id', $staff->id)
                ->whereIn('status', ['assigned', 'in_transit', 'out_for_delivery'])
                ->count();

            $pendingCount = Delivery::where('delivery_staff_id', $staff->id)
                ->where('status', 'pending')
                ->count();

            // On-time = delivered within 10 min of estimated time
            $onTimeCount = Delivery::where('delivery_staff_id', $staff->id)
                ->where('status', 'delivered')
                ->whereNotNull('estimated_delivery_time')
                ->whereNotNull('actual_delivery_time')
                ->whereRaw('actual_delivery_time <= DATE_ADD(estimated_delivery_time, INTERVAL 10 MINUTE)')
                ->count();

            return response()->json([
                'success' => true,
                'data' => [
                    'user'  => $staff,
                    'stats' => [
                        'total_deliveries'     => $staff->total_deliveries ?? 0,
                        'completed_deliveries' => $staff->completed_deliveries ?? 0,
                        'pending_deliveries'   => $pendingCount,
                        'active_deliveries'    => $activeCount,
                        'total_earnings'       => $staff->total_earnings ?? 0,
                        'today_earnings'       => round($todayEarnings, 2),
                        'week_earnings'        => round($weekEarnings, 2),
                        'average_rating'       => $staff->rating ?? 0,
                        'on_time_deliveries'   => $onTimeCount,
                    ],
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Delivery staff stats error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to load stats'], 500);
        }
    }

    // ------------------------------------------------------------------
    // GET /api/delivery-staff/deliveries?per_page=50&status=active
    // ------------------------------------------------------------------
    public function deliveries(Request $request)
    {
        try {
            $staff = $this->staff($request);
            $perPage = min((int) $request->get('per_page', 20), 100);

            $query = Delivery::with(['order.address', 'order.user'])
                ->where('delivery_staff_id', $staff->id)
                ->orderByRaw("FIELD(status,'in_transit','out_for_delivery','assigned','pending') DESC")
                ->orderBy('created_at', 'desc');

            if ($request->has('status')) {
                $statusMap = [
                    'active'  => ['assigned', 'in_transit', 'out_for_delivery'],
                    'pending' => ['pending'],
                    'history' => ['delivered', 'failed', 'cancelled', 'returned'],
                ];
                $statuses = $statusMap[$request->status] ?? [$request->status];
                $query->whereIn('status', $statuses);
            }

            $paginated = $query->paginate($perPage);

            $items = $paginated->map(function (Delivery $d) {
                return $this->formatDelivery($d);
            });

            return response()->json([
                'success' => true,
                'data'    => [
                    'data'         => $items,
                    'current_page' => $paginated->currentPage(),
                    'last_page'    => $paginated->lastPage(),
                    'total'        => $paginated->total(),
                ],
            ]);
        } catch (\Exception $e) {
            \Log::error('Delivery staff deliveries error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to load deliveries'], 500);
        }
    }

    // ------------------------------------------------------------------
    // PUT /api/delivery-staff/online-status  { is_online: true|false }
    // ------------------------------------------------------------------
    public function onlineStatus(Request $request)
    {
        $v = Validator::make($request->all(), [
            'is_online' => 'required|boolean',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);
        }

        try {
            $staff = $this->staff($request);
            $staff->is_online = $request->boolean('is_online');
            $staff->save();

            return response()->json([
                'success'   => true,
                'message'   => $staff->is_online ? 'You are now online' : 'You are now offline',
                'is_online' => $staff->is_online,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Failed to update status'], 500);
        }
    }

    // ------------------------------------------------------------------
    // PUT /api/delivery-staff/deliveries/{id}/status
    //     { status: 'in_transit'|'out_for_delivery'|'delivered'|'failed' }
    // ------------------------------------------------------------------
    public function updateStatus(Request $request, $id)
    {
        $allowed = ['in_transit', 'out_for_delivery', 'delivered', 'failed', 'cancelled', 'returned'];

        $v = Validator::make($request->all(), [
            'status' => 'required|string|in:' . implode(',', $allowed),
            'notes'  => 'nullable|string|max:500',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);
        }

        try {
            $staff    = $this->staff($request);
            $delivery = Delivery::where('id', $id)
                ->where('delivery_staff_id', $staff->id)
                ->firstOrFail();

            DB::beginTransaction();

            $delivery->status = $request->status;

            if ($request->status === 'delivered') {
                $delivery->actual_delivery_time = now();

                // Update staff counters
                $staff->increment('completed_deliveries');
                $staff->increment('total_deliveries');
                $staff->increment('total_earnings', $delivery->delivery_fee ?? 0);

                // Mirror status on the parent order
                if ($delivery->order) {
                    $delivery->order->update([
                        'status'       => 'delivered',
                        'delivered_at' => now(),
                        'actual_delivery' => now(),
                    ]);
                }
            } elseif (in_array($request->status, ['failed', 'cancelled'])) {
                $staff->increment('failed_deliveries');
                $staff->increment('total_deliveries');
            }

            if ($request->notes) {
                $delivery->delivery_notes = $request->notes;
            }

            $delivery->save();
            DB::commit();

            return response()->json([
                'success'  => true,
                'message'  => 'Status updated to ' . $request->status,
                'delivery' => $this->formatDelivery($delivery),
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Delivery not found'], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Update delivery status error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to update status'], 500);
        }
    }

    // ------------------------------------------------------------------
    // POST /api/delivery-staff/deliveries/{id}/verify  { otp: 'ABC123' }
    // ------------------------------------------------------------------
    public function verifyOtp(Request $request, $id)
    {
        $v = Validator::make($request->all(), [
            'otp' => 'required|string|min:4|max:10',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);
        }

        try {
            $staff    = $this->staff($request);
            $delivery = Delivery::where('id', $id)
                ->where('delivery_staff_id', $staff->id)
                ->firstOrFail();

            if (!$delivery->verifyOTP($request->otp)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid or expired OTP',
                ], 422);
            }

            // Mark delivered after OTP verification
            $delivery->status              = 'delivered';
            $delivery->actual_delivery_time = now();
            $delivery->delivery_otp        = null; // consume the OTP
            $delivery->save();

            $staff->increment('completed_deliveries');
            $staff->increment('total_earnings', $delivery->delivery_fee ?? 0);

            if ($delivery->order) {
                $delivery->order->update([
                    'status'          => 'delivered',
                    'delivered_at'    => now(),
                    'actual_delivery' => now(),
                ]);
            }

            return response()->json([
                'success' => true,
                'message' => 'Delivery confirmed successfully',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Delivery not found'], 404);
        } catch (\Exception $e) {
            \Log::error('OTP verify error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to verify OTP'], 500);
        }
    }



/**
 * Logout delivery staff
 */
public function logout(Request $request)
{
    $request->user()->currentAccessToken()->delete();
    
    return response()->json([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);
}

/**
 * Get delivery staff profile
 */
public function profile(Request $request)
{
    $staff = $request->user();
    
    return response()->json([
        'id' => $staff->id,
        'name' => $staff->name,
        'email' => $staff->email,
        'phone' => $staff->phone,
        'vehicle_type' => $staff->vehicle_type,
        'vehicle_number' => $staff->vehicle_number,
        'is_online' => $staff->is_online,
        'rating' => $staff->rating,
        'total_deliveries' => $staff->total_deliveries,
        'joined_at' => $staff->created_at
    ]);
}

/**
 * Update delivery staff profile
 */
public function updateProfile(Request $request)
{
    $staff = $request->user();
    
    $validated = $request->validate([
        'name' => 'sometimes|string|max:255',
        'phone' => 'sometimes|string|max:20',
        'vehicle_type' => 'sometimes|string|in:bike,car,van,truck',
        'vehicle_number' => 'sometimes|string|max:50'
    ]);
    
    $staff->update($validated);
    
    return response()->json([
        'success' => true,
        'message' => 'Profile updated successfully',
        'data' => $staff
    ]);
}

/**
 * Get optimized route for a delivery
 */
public function getRoute($id)
{
    $delivery = Delivery::with(['order', 'pickupLocation', 'dropoffLocation'])
        ->where('delivery_staff_id', auth()->id())
        ->findOrFail($id);
    
    // Calculate route between pickup and dropoff
    $route = [
        'pickup' => [
            'address' => $delivery->pickupLocation->address,
            'latitude' => $delivery->pickupLocation->lat,
            'longitude' => $delivery->pickupLocation->lng,
            'eta' => $delivery->pickup_eta
        ],
        'dropoff' => [
            'address' => $delivery->dropoffLocation->address,
            'latitude' => $delivery->dropoffLocation->lat,
            'longitude' => $delivery->dropoffLocation->lng,
            'eta' => $delivery->dropoff_eta
        ],
        'distance' => $delivery->distance_km,
        'duration' => $delivery->estimated_minutes,
        'waypoints' => $delivery->getOptimizedWaypoints()
    ];
    
    return response()->json($route);
}



    // ------------------------------------------------------------------
    // POST /api/delivery-staff/deliveries/{id}/location
    //      { latitude: float, longitude: float }
    // ------------------------------------------------------------------
    public function updateLocation(Request $request, $id)
    {
        $v = Validator::make($request->all(), [
            'latitude'  => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'errors' => $v->errors()], 422);
        }

        try {
            $staff    = $this->staff($request);
            $delivery = Delivery::where('id', $id)
                ->where('delivery_staff_id', $staff->id)
                ->firstOrFail();

            $delivery->updateLocation($request->latitude, $request->longitude);

            // Also keep staff's own location current
            $staff->updateLocation($request->latitude, $request->longitude);

            return response()->json([
                'success' => true,
                'message' => 'Location updated',
            ]);
        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json(['success' => false, 'message' => 'Delivery not found'], 404);
        } catch (\Exception $e) {
            \Log::error('Update location error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Failed to update location'], 500);
        }
    }

    // ------------------------------------------------------------------
    // Helper
    // ------------------------------------------------------------------
   private function formatDelivery(Delivery $d): array
{
    $order = $d->relationLoaded('order') ? $d->order : $d->order()->with('address', 'user')->first();
    
    // Fix: Replace nullsafe operators with null checks
    return [
        'id'                      => $d->id,
        'order_id'                => $d->order_id,
        'order_number'            => $order ? $order->order_number : null,
        'status'                  => $d->status,
        'delivery_address'        => $d->delivery_address,
        'customer_name'           => ($order && $order->user) ? $order->user->name : null,
        'customer_phone'          => ($order && $order->user) ? $order->user->phone : null,
        'estimated_delivery_time' => $d->estimated_delivery_time ? $d->estimated_delivery_time->toDateTimeString() : null,
        'actual_delivery_time'    => $d->actual_delivery_time ? $d->actual_delivery_time->toDateTimeString() : null,
        'delivery_fee'            => $d->delivery_fee ?? 0,
        'delivery_notes'          => $d->delivery_notes,
        'created_at'              => $d->created_at->toDateTimeString(),
        'current_latitude'        => $d->current_latitude,
        'current_longitude'       => $d->current_longitude,
        'latitude'                => $d->latitude,
        'longitude'               => $d->longitude,
    ];
}
}
