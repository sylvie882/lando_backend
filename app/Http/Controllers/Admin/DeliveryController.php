<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Delivery;
use App\Models\Order;
use App\Models\DeliveryStaff;
use App\Models\DeliveryAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

class DeliveryController extends Controller
{
    /**
     * Get all deliveries for admin
     */
    public function index(Request $request)
    {
        $query = Delivery::with(['order.user', 'deliveryStaff'])
            ->orderBy('created_at', 'desc');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('order', function ($q2) use ($search) {
                    $q2->where('order_number', 'like', "%{$search}%");
                })
                ->orWhere('delivery_address', 'like', "%{$search}%")
                ->orWhere('driver_name', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $deliveries = $query->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data'    => $deliveries,
            'stats'   => $this->getStats(),
        ]);
    }

    // ──────────────────────────────────────────────────────────────────────────
    // FIX: NEW METHOD — was missing, causing 404 on PUT /admin/deliveries/{id}/status
    // ──────────────────────────────────────────────────────────────────────────
    /**
     * Update delivery status (admin override)
     *
     * Route: PUT /api/admin/deliveries/{id}/status
     */
    public function updateStatus(Request $request, $id)
    {
        $allowed = [
            'pending', 'assigned', 'in_transit', 'out_for_delivery',
            'delivered', 'failed', 'cancelled', 'returned',
        ];

        $validator = Validator::make($request->all(), [
            'status' => 'required|string|in:' . implode(',', $allowed),
            'notes'  => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 422);
        }

        try {
            $delivery   = Delivery::with(['order', 'deliveryStaff'])->findOrFail($id);
            $oldStatus  = $delivery->status;
            $newStatus  = $request->status;

            DB::beginTransaction();

            $delivery->status = $newStatus;

            if ($newStatus === 'delivered') {
                $delivery->actual_delivery_time = now();
                // Increment staff counters if assigned
                if ($delivery->deliveryStaff) {
                    $delivery->deliveryStaff->increment('completed_deliveries');
                    $delivery->deliveryStaff->increment('total_deliveries');
                    $delivery->deliveryStaff->increment('total_earnings', $delivery->delivery_fee ?? 0);
                }
            }

            if ($request->notes) {
                $delivery->delivery_notes = $request->notes;
            }

            $delivery->save();

            // Mirror on the parent order
            if ($delivery->order) {
                $orderStatusMap = [
                    'assigned'         => 'confirmed',
                    'in_transit'       => 'shipped',
                    'out_for_delivery' => 'out_for_delivery',
                    'delivered'        => 'delivered',
                    'failed'           => 'cancelled',
                    'cancelled'        => 'cancelled',
                    'returned'         => 'returned',
                ];

                if (isset($orderStatusMap[$newStatus])) {
                    $orderNewStatus = $orderStatusMap[$newStatus];
                    $delivery->order->status = $orderNewStatus;

                    // Stamp timestamp columns on the order
                    $stampMap = [
                        'out_for_delivery' => 'out_for_delivery_at',
                        'delivered'        => 'delivered_at',
                        'shipped'          => 'shipped_at',
                    ];
                    if (isset($stampMap[$orderNewStatus]) && empty($delivery->order->{$stampMap[$orderNewStatus]})) {
                        $delivery->order->{$stampMap[$orderNewStatus]} = now();
                    }
                    if ($newStatus === 'delivered') {
                        $delivery->order->actual_delivery = now();
                    }

                    $delivery->order->save();

                    // Add tracking event
                    $delivery->order->addTrackingEvent($orderNewStatus, [
                        'title'       => 'Delivery Status Updated',
                        'description' => "Status changed from {$oldStatus} to {$newStatus}",
                        'icon'        => '🚚',
                        'location'    => 'Admin Dashboard',
                        'user_id' => $request->user() ? $request->user()->id : null,
                    ]);
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => "Delivery status updated to {$newStatus}",
                'data'    => $delivery->load(['order', 'deliveryStaff']),
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery not found',
            ], 404);
        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Admin delivery status update failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to update delivery status: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Assign delivery to staff
     */
    public function assign(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'delivery_id'       => 'required|exists:deliveries,id',
            'delivery_staff_id' => 'required|exists:delivery_staff,id',
            'assignment_type'   => 'nullable|in:auto,manual,bulk',
            'notes'             => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $delivery = Delivery::findOrFail($request->delivery_id);
        $staff    = DeliveryStaff::findOrFail($request->delivery_staff_id);

        if (!$staff->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery staff is not available for new assignments',
            ], 400);
        }

        DB::beginTransaction();

        try {
            $assignment = DeliveryAssignment::create([
                'delivery_id'       => $delivery->id,
                'delivery_staff_id' => $staff->id,
                'assignment_type'   => $request->assignment_type ?? 'manual',
                'assigned_by'       => $request->user()->id,
                'status'            => 'pending',
                'notes'             => $request->notes,
            ]);

            $delivery->delivery_staff_id = $staff->id;
            $delivery->status            = 'assigned';
            $delivery->driver_name       = $staff->name;
            $delivery->driver_phone      = $staff->phone;
            $delivery->vehicle_type      = $staff->vehicle_type;
            $delivery->vehicle_number    = $staff->vehicle_number;
            $delivery->save();

            $delivery->order->status = 'confirmed';
            $delivery->order->confirmed_at = $delivery->order->confirmed_at ?? now();
            $delivery->order->save();

            $delivery->order->addTrackingEvent('confirmed', [
                'title'       => 'Delivery Assigned',
                'description' => 'Delivery has been assigned to a driver',
                'icon'        => '👤',
                'location'    => 'Dispatch Center',
                'metadata'    => [
                    'driver_id'      => $staff->id,
                    'driver_name'    => $staff->name,
                    'vehicle_type'   => $staff->vehicle_type,
                    'vehicle_number' => $staff->vehicle_number,
                ],
            ]);

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Delivery assigned successfully',
                'data'    => [
                    'delivery'   => $delivery->load(['order', 'deliveryStaff']),
                    'assignment' => $assignment,
                ],
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            \Log::error('Delivery assignment failed: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Failed to assign delivery: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Bulk assign deliveries
     */
    public function bulkAssign(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'delivery_ids'        => 'required|array',
            'delivery_ids.*'      => 'exists:deliveries,id',
            'delivery_staff_id'   => 'required|exists:delivery_staff,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $staff = DeliveryStaff::findOrFail($request->delivery_staff_id);

        if (!$staff->isAvailable()) {
            return response()->json([
                'success' => false,
                'message' => 'Delivery staff is not available for new assignments',
            ], 400);
        }

        $assigned = [];
        $failed   = [];

        foreach ($request->delivery_ids as $deliveryId) {
            try {
                $delivery = Delivery::findOrFail($deliveryId);

                if ($delivery->status === 'pending') {
                    DeliveryAssignment::create([
                        'delivery_id'       => $delivery->id,
                        'delivery_staff_id' => $staff->id,
                        'assignment_type'   => 'bulk',
                        'assigned_by'       => $request->user()->id,
                        'status'            => 'pending',
                    ]);

                    $delivery->delivery_staff_id = $staff->id;
                    $delivery->status            = 'assigned';
                    $delivery->driver_name       = $staff->name;
                    $delivery->driver_phone      = $staff->phone;
                    $delivery->vehicle_type      = $staff->vehicle_type;
                    $delivery->vehicle_number    = $staff->vehicle_number;
                    $delivery->save();

                    $delivery->order->status = 'confirmed';
                    $delivery->order->save();

                    $assigned[] = $deliveryId;
                } else {
                    $failed[] = [
                        'delivery_id' => $deliveryId,
                        'reason'      => 'Delivery is not in pending status',
                    ];
                }
            } catch (\Exception $e) {
                $failed[] = ['delivery_id' => $deliveryId, 'reason' => $e->getMessage()];
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Bulk assignment completed',
            'data'    => [
                'assigned'       => $assigned,
                'failed'         => $failed,
                'total_assigned' => count($assigned),
                'total_failed'   => count($failed),
            ],
        ]);
    }

    /**
     * Get available delivery staff
     */
    public function availableStaff(Request $request)
    {
        $staff = DeliveryStaff::where('status', 'active')
            ->where('is_online', true)
            ->withCount(['activeDeliveries'])
            ->having('active_deliveries_count', '<', 5)
            ->orderBy('active_deliveries_count')
            ->get();

        return response()->json([
            'success' => true,
            'data'    => $staff->map(function ($s) {
                return [
                    'id'                => $s->id,
                    'name'              => $s->name,
                    'email'             => $s->email,
                    'phone'             => $s->phone,
                    'vehicle_type'      => $s->vehicle_type,
                    'vehicle_number'    => $s->vehicle_number,
                    'rating'            => $s->rating,
                    'current_location'  => $s->current_location,
                    'active_deliveries' => $s->active_deliveries_count,
                    'stats'             => $s->getStats(),
                ];
            }),
        ]);
    }

    /**
     * Get delivery statistics
     */
    public function stats()
    {
        $today     = now()->format('Y-m-d');
        $weekStart = now()->startOfWeek()->format('Y-m-d');

        $total   = Delivery::count();
        $active  = Delivery::whereIn('status', ['assigned', 'in_transit', 'out_for_delivery'])->count();
        $doneToday = Delivery::where('status', 'delivered')->whereDate('actual_delivery_time', $today)->count();
        $pending = Delivery::where('status', 'pending')->count();

        $statusDist = Delivery::select('status', DB::raw('count(*) as count'))
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $weeklyTrends = Delivery::select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('count(*) as total'),
                DB::raw("SUM(CASE WHEN status = 'delivered' THEN 1 ELSE 0 END) as completed")
            )
            ->whereDate('created_at', '>=', $weekStart)
            ->groupBy(DB::raw('DATE(created_at)'))
            ->orderBy('date')
            ->get();

        $totalStaff  = \App\Models\DeliveryStaff::count();
        $onlineStaff = \App\Models\DeliveryStaff::where('is_online', true)->count();

        return response()->json([
            'success' => true,
            'data'    => [
                'total_deliveries'    => $total,
                'active_deliveries'   => $active,
                'completed_today'     => $doneToday,
                'pending_assignments' => $pending,
                'total_staff'         => $totalStaff,
                'online_staff'        => $onlineStaff,
                'success_rate'        => $total > 0
                    ? round(($total - $pending - $active) / $total * 100, 2)
                    : 0,
                'status_distribution' => $statusDist,
                'weekly_trends'       => $weeklyTrends,
            ],
        ]);
    }

    private function getStats(): array
    {
        return [
            'total'          => Delivery::count(),
            'active'         => Delivery::whereIn('status', ['assigned', 'in_transit', 'out_for_delivery'])->count(),
            'completed_today'=> Delivery::where('status', 'delivered')->whereDate('actual_delivery_time', today())->count(),
            'pending'        => Delivery::where('status', 'pending')->count(),
        ];
    }
}
