<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Review;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ReviewController extends Controller
{
    public function index(Request $request)
    {
        $query = Review::with(['user', 'product', 'order'])
            ->where('is_approved', true)
            ->orderBy('created_at', 'desc');

        if ($request->has('product_id')) {
            $query->where('product_id', $request->product_id);
        }

        if ($request->has('rating')) {
            $query->where('rating', $request->rating);
        }

        $perPage = $request->get('per_page', 10);
        $reviews = $query->paginate($perPage);

        return response()->json($reviews);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'order_id' => 'required|exists:orders,id',
            'product_id' => 'required|exists:products,id',
            'rating' => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
            'images' => 'nullable|array',
            'images.*' => 'image|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check if user ordered this product
        $order = $request->user()->orders()->findOrFail($request->order_id);
        
        if (!$order->items()->where('product_id', $request->product_id)->exists()) {
            return response()->json([
                'message' => 'You did not order this product'
            ], 400);
        }

        // Check if review already exists for this order and product
        $existingReview = Review::where('user_id', $request->user()->id)
            ->where('order_id', $request->order_id)
            ->where('product_id', $request->product_id)
            ->first();

        if ($existingReview) {
            return response()->json([
                'message' => 'You have already reviewed this product from this order'
            ], 400);
        }

        $data = $request->all();
        $data['user_id'] = $request->user()->id;

        // Handle image uploads
        if ($request->hasFile('images')) {
            $imagePaths = [];
            foreach ($request->file('images') as $image) {
                $path = $image->store('reviews', 'public');
                $imagePaths[] = $path;
            }
            $data['images'] = $imagePaths;
        }

        // Auto-approve reviews from verified customers
        $data['is_approved'] = $request->user()->orders()->count() > 5; // Example condition

        $review = Review::create($data);

        return response()->json([
            'message' => 'Review submitted successfully',
            'review' => $review->load(['user', 'product'])
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $review = Review::where('user_id', $request->user()->id)->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'rating' => 'sometimes|integer|min:1|max:5',
            'comment' => 'nullable|string|max:1000',
            'images' => 'nullable|array',
            'images.*' => 'sometimes|image|max:2048'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = $request->all();

        // Handle image uploads
        if ($request->hasFile('images')) {
            $imagePaths = $review->images ?? [];
            foreach ($request->file('images') as $image) {
                $path = $image->store('reviews', 'public');
                $imagePaths[] = $path;
            }
            $data['images'] = $imagePaths;
        }

        $review->update($data);

        return response()->json([
            'message' => 'Review updated successfully',
            'review' => $review->fresh()->load(['user', 'product'])
        ]);
    }

    public function destroy(Request $request, $id)
    {
        $review = Review::where('user_id', $request->user()->id)->findOrFail($id);
        $review->delete();

        return response()->json(['message' => 'Review deleted successfully']);
    }

    public function productReviews($productId)
    {
        $product = Product::findOrFail($productId);

        $reviews = Review::with('user')
            ->where('product_id', $productId)
            ->where('is_approved', true)
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        $ratingSummary = [
            'average' => $product->rating,
            'total' => $product->review_count,
            'distribution' => [
                '5' => Review::where('product_id', $productId)->where('rating', 5)->count(),
                '4' => Review::where('product_id', $productId)->where('rating', 4)->count(),
                '3' => Review::where('product_id', $productId)->where('rating', 3)->count(),
                '2' => Review::where('product_id', $productId)->where('rating', 2)->count(),
                '1' => Review::where('product_id', $productId)->where('rating', 1)->count()
            ]
        ];

        return response()->json([
            'reviews' => $reviews,
            'summary' => $ratingSummary,
            'product' => $product->only(['id', 'name', 'rating', 'review_count'])
        ]);
    }

    public function myReviews(Request $request)
    {
        $reviews = $request->user()->reviews()
            ->with(['product', 'order'])
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return response()->json($reviews);
    }

    // Admin methods
    public function pendingReviews(Request $request)
    {
        $this->authorize('admin', Review::class);

        $reviews = Review::with(['user', 'product', 'order'])
            ->where('is_approved', false)
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return response()->json($reviews);
    }

    public function approveReview(Request $request, $id)
    {
        $this->authorize('admin', Review::class);

        $review = Review::findOrFail($id);
        $review->is_approved = true;
        $review->save();

        return response()->json([
            'message' => 'Review approved',
            'review' => $review->fresh()->load(['user', 'product'])
        ]);
    }


    public function markHelpful(Request $request, $id)
{
    $review = Review::findOrFail($id);
    
    // Check if user already upvoted
    $existingVote = $review->helpfulVotes()
        ->where('user_id', $request->user()->id)
        ->first();
    
    if ($existingVote) {
        return response()->json(['message' => 'Already marked as helpful'], 400);
    }
    
    $review->helpfulVotes()->create(['user_id' => $request->user()->id]);
    $review->increment('upvotes');
    
    return response()->json(['message' => 'Marked as helpful']);
}

    public function rejectReview(Request $request, $id)
    {
        $this->authorize('admin', Review::class);

        $review = Review::findOrFail($id);
        
        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Send notification to user
        $review->user->notifications()->create([
            'type' => 'review_rejected',
            'title' => 'Review Rejected',
            'message' => "Your review for {$review->product->name} was rejected. Reason: {$request->reason}",
            'data' => ['review_id' => $review->id, 'product_id' => $review->product_id]
        ]);

        $review->delete();

        return response()->json(['message' => 'Review rejected and deleted']);
    }
}