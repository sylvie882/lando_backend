<?php

namespace App\Services;

use App\Models\User;
use App\Models\Product;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class RecommendationService
{
    public function getRecommendationsForUser($userId, $limit = 10)
    {
        $user = User::find($userId);
        
        if (!$user) {
            return $this->getPopularProducts($limit);
        }

        $recommendations = [];

        // 1. Based on purchase history
        $purchaseBased = $this->getPurchaseBasedRecommendations($user, $limit);
        $recommendations = array_merge($recommendations, $purchaseBased);

        // 2. Based on browsing history (if implemented)
        // $browsingBased = $this->getBrowsingBasedRecommendations($user, $limit);

        // 3. Based on similar users
        $collaborativeBased = $this->getCollaborativeRecommendations($user, $limit);
        $recommendations = array_merge($recommendations, $collaborativeBased);

        // 4. Fill with popular products if needed
        if (count($recommendations) < $limit) {
            $popular = $this->getPopularProducts($limit - count($recommendations));
            $recommendations = array_merge($recommendations, $popular);
        }

        // Remove duplicates and limit
        $recommendations = array_unique($recommendations);
        $recommendations = array_slice($recommendations, 0, $limit);

        // Get full product details
        $products = Product::whereIn('id', $recommendations)
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->with('category')
            ->get();

        return $products;
    }

    private function getPurchaseBasedRecommendations($user, $limit)
    {
        // Get user's purchased product categories
        $purchasedCategories = Order::where('user_id', $user->id)
            ->where('status', 'delivered')
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->select('products.category_id', DB::raw('COUNT(*) as purchase_count'))
            ->groupBy('products.category_id')
            ->orderBy('purchase_count', 'desc')
            ->limit(3)
            ->pluck('category_id')
            ->toArray();

        if (empty($purchasedCategories)) {
            return [];
        }

        // Get products from same categories that user hasn't purchased
        $purchasedProductIds = Order::where('user_id', $user->id)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->pluck('order_items.product_id')
            ->toArray();

        $recommendedProducts = Product::whereIn('category_id', $purchasedCategories)
            ->whereNotIn('id', $purchasedProductIds)
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->select('id', DB::raw('rating * sold_count as score'))
            ->orderBy('score', 'desc')
            ->limit($limit)
            ->pluck('id')
            ->toArray();

        return $recommendedProducts;
    }

    private function getCollaborativeRecommendations($user, $limit)
    {
        // Find users with similar purchase patterns
        $similarUsers = $this->findSimilarUsers($user);
        
        if (empty($similarUsers)) {
            return [];
        }

        // Get products purchased by similar users but not by current user
        $userPurchasedProducts = Order::where('user_id', $user->id)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->pluck('order_items.product_id')
            ->toArray();

        $recommendedProducts = Order::whereIn('user_id', $similarUsers)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->whereNotIn('order_items.product_id', $userPurchasedProducts)
            ->select('order_items.product_id', DB::raw('COUNT(*) as purchase_count'))
            ->groupBy('order_items.product_id')
            ->orderBy('purchase_count', 'desc')
            ->limit($limit)
            ->pluck('product_id')
            ->toArray();

        return $recommendedProducts;
    }

    private function findSimilarUsers($user, $limit = 5)
    {
        // Get user's purchased products
        $userProducts = Order::where('user_id', $user->id)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->pluck('order_items.product_id')
            ->toArray();

        if (empty($userProducts)) {
            return [];
        }

        // Find users who purchased similar products
        $similarUsers = Order::where('user_id', '!=', $user->id)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('order_items.product_id', $userProducts)
            ->select('orders.user_id', DB::raw('COUNT(*) as similarity_score'))
            ->groupBy('orders.user_id')
            ->orderBy('similarity_score', 'desc')
            ->limit($limit)
            ->pluck('user_id')
            ->toArray();

        return $similarUsers;
    }

    public function getPopularProducts($limit = 10)
    {
        return Product::where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->select('id', DB::raw('sold_count * rating as popularity'))
            ->orderBy('popularity', 'desc')
            ->limit($limit)
            ->pluck('id')
            ->toArray();
    }

    public function getFrequentlyBoughtTogether($productId, $limit = 5)
    {
        // Find orders containing this product
        $orderIds = Order::join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->where('order_items.product_id', $productId)
            ->pluck('orders.id')
            ->toArray();

        if (empty($orderIds)) {
            return [];
        }

        // Find other products frequently bought in same orders
        $frequentProducts = Order::join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.id', $orderIds)
            ->where('order_items.product_id', '!=', $productId)
            ->select('order_items.product_id', DB::raw('COUNT(*) as frequency'))
            ->groupBy('order_items.product_id')
            ->orderBy('frequency', 'desc')
            ->limit($limit)
            ->pluck('product_id')
            ->toArray();

        return $frequentProducts;
    }

    public function getTrendingProducts($limit = 10)
    {
        // Products with highest sales in last 7 days
        $sevenDaysAgo = now()->subDays(7);

        $trending = Order::where('orders.created_at', '>=', $sevenDaysAgo)
            ->where('orders.status', 'delivered')
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->select('order_items.product_id', DB::raw('SUM(order_items.quantity) as total_sold'))
            ->groupBy('order_items.product_id')
            ->orderBy('total_sold', 'desc')
            ->limit($limit)
            ->pluck('product_id')
            ->toArray();

        return $trending;
    }

    public function getPersonalizedDeals($userId)
    {
        $user = User::find($userId);
        
        if (!$user) {
            return [];
        }

        // Get user's favorite categories
        $favoriteCategories = Order::where('user_id', $user->id)
            ->join('order_items', 'orders.id', '=', 'order_items.order_id')
            ->join('products', 'order_items.product_id', '=', 'products.id')
            ->select('products.category_id', DB::raw('SUM(order_items.quantity) as total_quantity'))
            ->groupBy('products.category_id')
            ->orderBy('total_quantity', 'desc')
            ->limit(2)
            ->pluck('category_id')
            ->toArray();

        if (empty($favoriteCategories)) {
            return [];
        }

        // Get discounted products from favorite categories
        $deals = Product::whereIn('category_id', $favoriteCategories)
            ->where('discounted_price', '>', 0)
            ->where('is_active', true)
            ->where('stock_quantity', '>', 0)
            ->select('id', DB::raw('((price - discounted_price) / price * 100) as discount_percentage'))
            ->orderBy('discount_percentage', 'desc')
            ->limit(5)
            ->pluck('id')
            ->toArray();

        return $deals;
    }
}