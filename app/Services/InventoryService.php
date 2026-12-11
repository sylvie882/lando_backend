<?php

namespace App\Services;

use App\Models\Product;
use App\Models\InventoryLog;
use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function updateStock($productId, $quantity, $type, $reason = null, $userId = null)
    {
        DB::beginTransaction();

        try {
            $product = Product::findOrFail($productId);
            $oldQuantity = $product->stock_quantity;

            switch ($type) {
                case 'sale':
                    if ($product->stock_quantity < $quantity) {
                        throw new \Exception('Insufficient stock');
                    }
                    $product->stock_quantity -= $quantity;
                    break;
                
                case 'purchase':
                case 'return':
                    $product->stock_quantity += $quantity;
                    break;
                
                case 'adjustment':
                    $product->stock_quantity = $quantity;
                    break;
                
                case 'damage':
                    if ($product->stock_quantity < $quantity) {
                        throw new \Exception('Insufficient stock to mark as damaged');
                    }
                    $product->stock_quantity -= $quantity;
                    break;
                
                default:
                    throw new \Exception('Invalid inventory operation type');
            }

            $product->save();

            // Log the inventory change
            InventoryLog::create([
                'product_id' => $product->id,
                'type' => $type,
                'quantity_change' => $product->stock_quantity - $oldQuantity,
                'new_quantity' => $product->stock_quantity,
                'reason' => $reason,
                'user_id' => $userId
            ]);

            // Check if stock is below threshold
            if ($product->stock_quantity <= $product->min_stock_threshold) {
                $this->sendLowStockAlert($product);
            }

            DB::commit();

            return [
                'success' => true,
                'product' => $product,
                'old_quantity' => $oldQuantity,
                'new_quantity' => $product->stock_quantity
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    public function bulkUpdateStock($updates)
    {
        DB::beginTransaction();

        try {
            $results = [];
            
            foreach ($updates as $update) {
                $result = $this->updateStock(
                    $update['product_id'],
                    $update['quantity'],
                    $update['type'],
                    $update['reason'] ?? null,
                    $update['user_id'] ?? null
                );
                
                $results[] = [
                    'product_id' => $update['product_id'],
                    'success' => $result['success'],
                    'error' => $result['error'] ?? null
                ];
            }

            DB::commit();
            return ['success' => true, 'results' => $results];
        } catch (\Exception $e) {
            DB::rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }

    public function getInventoryReport($filters = [])
    {
        $query = Product::with(['category', 'inventoryLogs' => function($q) {
            $q->orderBy('created_at', 'desc')->take(10);
        }]);

        if (isset($filters['low_stock'])) {
            $query->whereRaw('stock_quantity <= min_stock_threshold');
        }

        if (isset($filters['out_of_stock'])) {
            $query->where('stock_quantity', 0);
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['search'])) {
            $query->where(function($q) use ($filters) {
                $q->where('name', 'like', "%{$filters['search']}%")
                  ->orWhere('sku', 'like', "%{$filters['search']}%");
            });
        }

        $products = $query->orderBy('stock_quantity')->paginate(20);

        $summary = [
            'total_products' => Product::count(),
            'total_value' => Product::sum(DB::raw('stock_quantity * price')),
            'low_stock_count' => Product::whereRaw('stock_quantity <= min_stock_threshold')->count(),
            'out_of_stock_count' => Product::where('stock_quantity', 0)->count(),
            'overstock_count' => Product::where('stock_quantity', '>', 100)->count() // Example threshold
        ];

        return [
            'summary' => $summary,
            'products' => $products
        ];
    }

    public function getStockHistory($productId, $limit = 50)
    {
        $product = Product::findOrFail($productId);
        
        $history = InventoryLog::where('product_id', $productId)
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        $summary = [
            'current_stock' => $product->stock_quantity,
            'total_purchased' => InventoryLog::where('product_id', $productId)
                ->where('type', 'purchase')
                ->sum('quantity_change'),
            'total_sold' => InventoryLog::where('product_id', $productId)
                ->where('type', 'sale')
                ->sum(DB::raw('ABS(quantity_change)')),
            'average_monthly_sales' => $this->calculateAverageMonthlySales($productId)
        ];

        return [
            'product' => $product,
            'summary' => $summary,
            'history' => $history
        ];
    }

    private function calculateAverageMonthlySales($productId)
    {
        $sixMonthsAgo = now()->subMonths(6);
        
        $totalSales = InventoryLog::where('product_id', $productId)
            ->where('type', 'sale')
            ->where('created_at', '>=', $sixMonthsAgo)
            ->sum(DB::raw('ABS(quantity_change)'));

        return round($totalSales / 6, 2);
    }

    public function predictRestockDate($productId, $dailySalesRate = null)
    {
        $product = Product::findOrFail($productId);
        
        if (!$dailySalesRate) {
            $dailySalesRate = $this->calculateDailySalesRate($productId);
        }

        if ($dailySalesRate <= 0) {
            return null;
        }

        $daysUntilOutOfStock = floor($product->stock_quantity / $dailySalesRate);
        
        if ($daysUntilOutOfStock <= $product->min_stock_threshold / $dailySalesRate) {
            return now()->addDays($daysUntilOutOfStock);
        }

        return null;
    }

    private function calculateDailySalesRate($productId)
    {
        $thirtyDaysAgo = now()->subDays(30);
        
        $totalSales = InventoryLog::where('product_id', $productId)
            ->where('type', 'sale')
            ->where('created_at', '>=', $thirtyDaysAgo)
            ->sum(DB::raw('ABS(quantity_change)'));

        return $totalSales / 30;
    }

    private function sendLowStockAlert($product)
    {
        // Send notification to admin/vendor
        // This could be an email, push notification, or in-app notification
        
        $admins = User::where('role', 'admin')->get();
        
        foreach ($admins as $admin) {
            $admin->notifications()->create([
                'type' => 'low_stock_alert',
                'title' => 'Low Stock Alert',
                'message' => "Product {$product->name} (SKU: {$product->sku}) is low on stock. Current: {$product->stock_quantity}, Threshold: {$product->min_stock_threshold}",
                'data' => ['product_id' => $product->id]
            ]);
        }

        // Also notify vendor if product belongs to a vendor
        if ($product->vendor_id) {
            $product->vendor->notifications()->create([
                'type' => 'low_stock_alert',
                'title' => 'Low Stock Alert',
                'message' => "Your product {$product->name} is low on stock. Current: {$product->stock_quantity}",
                'data' => ['product_id' => $product->id]
            ]);
        }
    }

    public function performStockTake($data)
    {
        DB::beginTransaction();

        try {
            $adjustments = [];
            
            foreach ($data as $item) {
                $product = Product::find($item['product_id']);
                
                if ($product) {
                    $oldQuantity = $product->stock_quantity;
                    $newQuantity = $item['counted_quantity'];
                    
                    if ($oldQuantity != $newQuantity) {
                        $product->stock_quantity = $newQuantity;
                        $product->save();

                        InventoryLog::create([
                            'product_id' => $product->id,
                            'type' => 'adjustment',
                            'quantity_change' => $newQuantity - $oldQuantity,
                            'new_quantity' => $newQuantity,
                            'reason' => 'Stock take adjustment',
                            'user_id' => auth()->id()
                        ]);

                        $adjustments[] = [
                            'product_id' => $product->id,
                            'product_name' => $product->name,
                            'old_quantity' => $oldQuantity,
                            'new_quantity' => $newQuantity,
                            'difference' => $newQuantity - $oldQuantity
                        ];
                    }
                }
            }

            DB::commit();

            return [
                'success' => true,
                'adjustments' => $adjustments,
                'total_adjusted' => count($adjustments)
            ];
        } catch (\Exception $e) {
            DB::rollBack();
            return ['success' => false, 'error' => $e->getMessage()];
        }
    }
}