<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Promotion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class PromotionController extends Controller
{
    // Public: Get active promotions
    public function index(Request $request)
    {
        // Only explicitly public promotions are exposed to storefront clients.
        $query = Promotion::where('is_active', true)
            ->where('is_public', true)
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>=', now());

        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        $promotions = $query->orderBy('created_at', 'desc')->get();

        return response()->json($promotions->map(function ($promotion) {
            return $this->formatPromotion($promotion);
        }));
    }

    // Public: Validate promo code
    public function validateCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string',
            'order_amount' => 'required|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $promotion = Promotion::where('code', $request->code)->first();

        if (!$promotion) {
            return response()->json(['valid' => false, 'message' => 'Invalid promo code']);
        }

        if (!$promotion->is_active) {
            return response()->json(['valid' => false, 'message' => 'Promo code is inactive']);
        }

        if (now() < $promotion->valid_from || now() > $promotion->valid_until) {
            return response()->json(['valid' => false, 'message' => 'Promo code expired']);
        }

        if ($promotion->usage_limit && $promotion->used_count >= $promotion->usage_limit) {
            return response()->json(['valid' => false, 'message' => 'Promo code usage limit reached']);
        }

        if ($promotion->minimum_order_amount && $request->order_amount < $promotion->minimum_order_amount) {
            return response()->json([
                'valid' => false, 
                'message' => 'Minimum order amount not met'
            ]);
        }

        $discount = $promotion->calculateDiscount($request->order_amount);

        return response()->json([
            'valid' => true,
            'promotion' => $this->formatPromotion($promotion),
            'discount' => $discount,
            'message' => 'Promo code applied successfully'
        ]);
    }

    // Admin: Get all promotions with filters
    public function adminIndex(Request $request)
    {
        // Check admin permission - FIXED: Using isAdmin() instead of hasRole()
        if (!Auth::user() || !Auth::user()->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $query = Promotion::query();

        // Search
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                  ->orWhere('name', 'like', "%{$search}%")
                  ->orWhere('description', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status')) {
            switch ($request->status) {
                case 'active':
                    $query->where('is_active', true)
                        ->where('valid_from', '<=', now())
                        ->where('valid_until', '>=', now());
                    break;
                case 'inactive':
                    $query->where('is_active', false);
                    break;
                case 'expired':
                    $query->where('valid_until', '<', now());
                    break;
                case 'upcoming':
                    $query->where('is_active', true)
                        ->where('valid_from', '>', now());
                    break;
            }
        }

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->type);
        }

        // Pagination
        $perPage = $request->get('per_page', 20);
        $promotions = $query->orderBy('created_at', 'desc')->paginate($perPage);

        // Transform data
        $transformedData = $promotions->getCollection()->map(function ($promotion) {
            return $this->formatPromotion($promotion);
        });

        return response()->json([
            'data' => $transformedData,
            'current_page' => $promotions->currentPage(),
            'per_page' => $promotions->perPage(),
            'total' => $promotions->total(),
            'last_page' => $promotions->lastPage(),
        ]);
    }

    // Admin: Create promotion
    public function store(Request $request)
    {
        // Check admin permission - FIXED: Using isAdmin() instead of hasRole()
        if (!Auth::user() || !Auth::user()->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $validator = Validator::make($request->all(), [
            'code' => 'required|string|unique:promotions,code',
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'type' => 'required|in:percentage,fixed_amount,free_shipping,buy_one_get_one',
            'discount_value' => 'required_if:type,percentage,fixed_amount|numeric|min:0',
            'minimum_order_amount' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'valid_from' => 'required|date',
            'valid_until' => 'required|date|after:valid_from',
            'is_active' => 'boolean',
            'is_public' => 'sometimes|boolean',
            'applicable_categories' => 'nullable|array',
            'applicable_products' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $promotionData = [
            'code' => $request->code,
            'name' => $request->name,
            'description' => $request->description,
            'type' => $request->type,
            'discount_value' => $request->discount_value,
            'minimum_order_amount' => $request->minimum_order_amount,
            'max_discount_amount' => $request->max_discount_amount,
            'usage_limit' => $request->usage_limit,
            'valid_from' => $request->valid_from,
            'valid_until' => $request->valid_until,
            'is_active' => $request->is_active ?? true,
            // Private by default; admins must explicitly publish a promotion.
            'is_public' => $request->boolean('is_public', false),
            'used_count' => 0,
        ];

        if ($request->has('applicable_categories')) {
            $promotionData['applicable_categories'] = $request->applicable_categories;
        }

        if ($request->has('applicable_products')) {
            $promotionData['applicable_products'] = $request->applicable_products;
        }

        $promotion = Promotion::create($promotionData);

        return response()->json([
            'message' => 'Promotion created successfully',
            'promotion' => $this->formatPromotion($promotion)
        ], 201);
    }

    // Admin: Update promotion
    public function update(Request $request, $id)
    {
        // Check admin permission - FIXED: Using isAdmin() instead of hasRole()
        if (!Auth::user() || !Auth::user()->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $promotion = Promotion::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'code' => 'sometimes|string|unique:promotions,code,' . $promotion->id,
            'name' => 'sometimes|string|max:255',
            'description' => 'nullable|string',
            'type' => 'sometimes|in:percentage,fixed_amount,free_shipping,buy_one_get_one',
            'discount_value' => 'sometimes|numeric|min:0',
            'minimum_order_amount' => 'nullable|numeric|min:0',
            'max_discount_amount' => 'nullable|numeric|min:0',
            'usage_limit' => 'nullable|integer|min:1',
            'valid_from' => 'sometimes|date',
            'valid_until' => 'sometimes|date|after:valid_from',
            'is_active' => 'sometimes|boolean',
            'applicable_categories' => 'nullable|array',
            'applicable_products' => 'nullable|array',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Update fields
        $updateData = [];
        $fields = [
            'code', 'name', 'description', 'type', 'discount_value',
            'minimum_order_amount', 'max_discount_amount', 'usage_limit',
            'valid_from', 'valid_until', 'is_active', 'is_public'
        ];

        foreach ($fields as $field) {
            if ($request->has($field)) {
                $updateData[$field] = $request->$field;
            }
        }

        if ($request->has('applicable_categories')) {
            $updateData['applicable_categories'] = $request->applicable_categories;
        }

        if ($request->has('applicable_products')) {
            $updateData['applicable_products'] = $request->applicable_products;
        }

        $promotion->update($updateData);

        return response()->json([
            'message' => 'Promotion updated successfully',
            'promotion' => $this->formatPromotion($promotion->fresh())
        ]);
    }

    // Admin: Delete promotion
    public function destroy($id)
    {
        // Check admin permission - FIXED: Using isAdmin() instead of hasRole()
        if (!Auth::user() || !Auth::user()->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $promotion = Promotion::findOrFail($id);
        $promotion->delete();

        return response()->json([
            'message' => 'Promotion deleted successfully'
        ]);
    }

    // Admin: Get promotion statistics
    public function stats()
    {
        // Check admin permission - FIXED: Using isAdmin() instead of hasRole()
        if (!Auth::user() || !Auth::user()->isAdmin()) {
            return response()->json(['error' => 'Unauthorized'], 403);
        }

        $totalPromotions = Promotion::count();
        $activePromotions = Promotion::where('is_active', true)
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>=', now())
            ->count();
        
        $expiredPromotions = Promotion::where('valid_until', '<', now())->count();
        $upcomingPromotions = Promotion::where('is_active', true)
            ->where('valid_from', '>', now())
            ->count();
        
        $totalUsage = Promotion::sum('used_count');
        $mostUsed = Promotion::orderBy('used_count', 'desc')->first();

        // Type distribution
        $typeDistribution = Promotion::selectRaw('type, count(*) as count')
            ->groupBy('type')
            ->get();

        // Recent promotions
        $recentPromotions = Promotion::orderBy('created_at', 'desc')
            ->limit(5)
            ->get()
            ->map(function ($promotion) {
                return $this->formatPromotion($promotion);
            });

        return response()->json([
            'total_promotions' => $totalPromotions,
            'active_promotions' => $activePromotions,
            'expired_promotions' => $expiredPromotions,
            'upcoming_promotions' => $upcomingPromotions,
            'total_usage' => $totalUsage,
            'most_used_promotion' => $mostUsed ? $this->formatPromotion($mostUsed) : null,
            'type_distribution' => $typeDistribution,
            'recent_promotions' => $recentPromotions,
        ]);
    }

    // Helper method to format promotion data
    private function formatPromotion($promotion)
    {
        return [
            'id' => $promotion->id,
            'code' => $promotion->code,
            'name' => $promotion->name,
            'description' => $promotion->description,
            'type' => $promotion->type,
            'discount_type' => $promotion->type, // For frontend compatibility
            'discount_value' => (float) $promotion->discount_value,
            'minimum_order_amount' => $promotion->minimum_order_amount ? (float) $promotion->minimum_order_amount : null,
            'min_order_amount' => $promotion->minimum_order_amount ? (float) $promotion->minimum_order_amount : null, // For frontend
            'max_discount_amount' => $promotion->max_discount_amount ? (float) $promotion->max_discount_amount : null,
            'usage_limit' => $promotion->usage_limit,
            'valid_from' => $promotion->valid_from->toISOString(),
            'valid_until' => $promotion->valid_until->toISOString(),
            'start_date' => $promotion->valid_from->toISOString(), // For frontend
            'end_date' => $promotion->valid_until->toISOString(), // For frontend
            'is_active' => (bool) $promotion->is_active,
            'is_public' => (bool) $promotion->is_public,
            'used_count' => $promotion->used_count,
            'created_at' => $promotion->created_at->toISOString(),
            'updated_at' => $promotion->updated_at->toISOString(),
        ];
    }
}