<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Subscription;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class SubscriptionController extends Controller
{
    public function index(Request $request)
    {
        $subscriptions = $request->user()->subscriptions()
            ->orderBy('next_delivery_date')
            ->paginate(15);

        return response()->json($subscriptions);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'frequency' => 'required|in:weekly,biweekly,monthly,quarterly',
            'products' => 'required|array',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
            'start_date' => 'required|date|after_or_equal:today',
            'delivery_address_id' => 'required|exists:addresses,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        // Check product availability
        foreach ($request->products as $item) {
            $product = Product::find($item['product_id']);
            if ($product->stock_quantity < $item['quantity']) {
                return response()->json([
                    'message' => "Insufficient stock for {$product->name}"
                ], 400);
            }
        }

        $subscription = Subscription::create([
            'user_id' => $request->user()->id,
            'name' => $request->name,
            'frequency' => $request->frequency,
            'products' => $request->products,
            'start_date' => $request->start_date,
            'next_delivery_date' => $request->start_date,
            'status' => 'active'
        ]);

        return response()->json([
            'message' => 'Subscription created successfully',
            'subscription' => $subscription
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $subscription = $request->user()->subscriptions()->findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name' => 'sometimes|string|max:255',
            'frequency' => 'sometimes|in:weekly,biweekly,monthly,quarterly',
            'products' => 'sometimes|array',
            'products.*.product_id' => 'required_with:products|exists:products,id',
            'products.*.quantity' => 'required_with:products|integer|min:1',
            'status' => 'sometimes|in:active,paused,cancelled'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->has('products')) {
            // Check product availability
            foreach ($request->products as $item) {
                $product = Product::find($item['product_id']);
                if ($product->stock_quantity < $item['quantity']) {
                    return response()->json([
                        'message' => "Insufficient stock for {$product->name}"
                    ], 400);
                }
            }
        }

        $subscription->update($request->all());

        return response()->json([
            'message' => 'Subscription updated successfully',
            'subscription' => $subscription->fresh()
        ]);
    }

    public function cancel(Request $request, $id)
    {
        $subscription = $request->user()->subscriptions()->findOrFail($id);
        
        $subscription->status = 'cancelled';
        $subscription->save();

        return response()->json([
            'message' => 'Subscription cancelled',
            'subscription' => $subscription
        ]);
    }

    public function pause(Request $request, $id)
    {
        $subscription = $request->user()->subscriptions()->findOrFail($id);
        
        $subscription->status = 'paused';
        $subscription->save();

        return response()->json([
            'message' => 'Subscription paused',
            'subscription' => $subscription
        ]);
    }

    public function resume(Request $request, $id)
    {
        $subscription = $request->user()->subscriptions()->findOrFail($id);
        
        $subscription->status = 'active';
        $subscription->save();

        return response()->json([
            'message' => 'Subscription resumed',
            'subscription' => $subscription
        ]);
    }

    public function skipDelivery(Request $request, $id)
    {
        $subscription = $request->user()->subscriptions()->findOrFail($id);
        
        // Skip next delivery by advancing the date
        switch ($subscription->frequency) {
            case 'weekly':
                $subscription->next_delivery_date = $subscription->next_delivery_date->addWeek();
                break;
            case 'biweekly':
                $subscription->next_delivery_date = $subscription->next_delivery_date->addWeeks(2);
                break;
            case 'monthly':
                $subscription->next_delivery_date = $subscription->next_delivery_date->addMonth();
                break;
            case 'quarterly':
                $subscription->next_delivery_date = $subscription->next_delivery_date->addMonths(3);
                break;
        }
        
        $subscription->save();

        return response()->json([
            'message' => 'Next delivery skipped',
            'subscription' => $subscription,
            'next_delivery_date' => $subscription->next_delivery_date
        ]);
    }

    public function upcomingDeliveries(Request $request)
    {
        $subscriptions = $request->user()->subscriptions()
            ->where('status', 'active')
            ->where('next_delivery_date', '>=', now())
            ->orderBy('next_delivery_date')
            ->get();

        return response()->json($subscriptions);
    }

    public function history(Request $request, $id)
    {
        $subscription = $request->user()->subscriptions()->findOrFail($id);
        
        // Get orders from this subscription
        $orders = Order::where('subscription_id', $id)
            ->with(['items.product', 'delivery'])
            ->orderBy('created_at', 'desc')
            ->paginate(10);

        return response()->json([
            'subscription' => $subscription,
            'orders' => $orders
        ]);
    }
}