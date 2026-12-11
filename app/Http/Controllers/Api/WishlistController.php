<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Wishlist;
use App\Models\Product;
use Illuminate\Http\Request;

class WishlistController extends Controller
{
    public function index(Request $request)
    {
        $wishlist = $request->user()->wishlist()
            ->with('product.category')
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($wishlist);
    }
    
    
    public function show($id)
{
    $item = auth()->user()->wishlist()->where('product_id', $id)->first();

    if (!$item) {
        return response()->json(['message' => 'Item not found in wishlist'], 404);
    }

    return response()->json($item);
}




    public function add(Request $request, $productId)
    {
        $product = Product::findOrFail($productId);

        // Check if already in wishlist
        $exists = $request->user()->wishlist()
            ->where('product_id', $productId)
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Product already in wishlist']);
        }

        $wishlistItem = Wishlist::create([
            'user_id' => $request->user()->id,
            'product_id' => $productId
        ]);

        return response()->json([
            'message' => 'Added to wishlist',
            'item' => $wishlistItem->load('product')
        ], 201);
    }

    public function remove(Request $request, $productId)
    {
        $deleted = $request->user()->wishlist()
            ->where('product_id', $productId)
            ->delete();

        if ($deleted) {
            return response()->json(['message' => 'Removed from wishlist']);
        }

        return response()->json(['message' => 'Item not found in wishlist'], 404);
    }

    public function check(Request $request, $productId)
    {
        $exists = $request->user()->wishlist()
            ->where('product_id', $productId)
            ->exists();

        return response()->json(['in_wishlist' => $exists]);
    }

    public function count(Request $request)
    {
        $count = $request->user()->wishlist()->count();
        
        return response()->json(['count' => $count]);
    }

    public function moveToCart(Request $request, $productId)
    {
        $wishlistItem = $request->user()->wishlist()
            ->where('product_id', $productId)
            ->first();

        if (!$wishlistItem) {
            return response()->json(['message' => 'Item not found in wishlist'], 404);
        }

        // Add to cart
        $cart = $request->user()->cart;
        if (!$cart) {
            $cart = $request->user()->cart()->create();
        }

        try {
            $cart->addItem($productId, 1);
            
            // Remove from wishlist
            $wishlistItem->delete();

            return response()->json([
                'message' => 'Moved to cart',
                'cart' => $cart->fresh()->load('items.product')
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 400);
        }
    }
}