<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DeliveryAssignment;
use Illuminate\Http\Request;

class AssignmentController extends Controller
{
    /**
     * Get all assignments
     */
    public function index(Request $request)
    {
        $query = DeliveryAssignment::with(['delivery.order', 'staff', 'assignedBy'])
            ->orderBy('created_at', 'desc');

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by staff
        if ($request->has('delivery_staff_id')) {
            $query->where('delivery_staff_id', $request->delivery_staff_id);
        }

        // Filter by assignment type
        if ($request->has('assignment_type')) {
            $query->where('assignment_type', $request->assignment_type);
        }

        $assignments = $query->paginate($request->per_page ?? 20);

        return response()->json([
            'success' => true,
            'data' => $assignments
        ]);
    }

    /**
     * Get assignment history
     */
    public function history(Request $request)
    {
        $query = DeliveryAssignment::with(['delivery.order', 'staff', 'assignedBy'])
            ->where('status', '!=', 'pending')
            ->orderBy('created_at', 'desc');

        // Date range filter
        if ($request->has('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }

        if ($request->has('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        $assignments = $query->paginate($request->per_page ?? 50);

        // Statistics
        $stats = [
            'total_assignments' => $assignments->total(),
            'accepted' => DeliveryAssignment::where('status', 'accepted')->count(),
            'rejected' => DeliveryAssignment::where('status', 'rejected')->count(),
            'cancelled' => DeliveryAssignment::where('status', 'cancelled')->count(),
            'acceptance_rate' => DeliveryAssignment::where('status', '!=', 'pending')->count() > 0 
                ? round(DeliveryAssignment::where('status', 'accepted')->count() / 
                       DeliveryAssignment::where('status', '!=', 'pending')->count() * 100, 2)
                : 0
        ];

        return response()->json([
            'success' => true,
            'data' => $assignments,
            'stats' => $stats
        ]);
    }
}