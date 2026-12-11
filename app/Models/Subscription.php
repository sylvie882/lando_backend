<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'name',
        'frequency',
        'products',
        'start_date',
        'next_delivery_date',
        'status',
        'deliveries_count'
    ];

    protected $casts = [
        'products' => 'array',
        'start_date' => 'date',
        'next_delivery_date' => 'date'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function deliver()
    {
        // Create order from subscription
        $order = Order::create([
            'user_id' => $this->user_id,
            'address_id' => $this->user->defaultAddress()->id,
            'status' => 'confirmed',
            'payment_method' => 'subscription',
            'payment_status' => 'paid',
            'is_subscription' => true,
            'subscription_id' => $this->id
        ]);

        foreach ($this->products as $productData) {
            $product = Product::find($productData['product_id']);
            
            OrderItem::create([
                'order_id' => $order->id,
                'product_id' => $product->id,
                'quantity' => $productData['quantity'],
                'price' => $product->final_price,
                'total' => $productData['quantity'] * $product->final_price
            ]);
        }

        // Calculate next delivery date
        $this->next_delivery_date = $this->calculateNextDeliveryDate();
        $this->deliveries_count++;
        $this->save();

        return $order;
    }

    private function calculateNextDeliveryDate()
    {
        $date = clone $this->next_delivery_date;
        
        switch ($this->frequency) {
            case 'weekly':
                return $date->addWeek();
            case 'biweekly':
                return $date->addWeeks(2);
            case 'monthly':
                return $date->addMonth();
            case 'quarterly':
                return $date->addMonths(3);
            default:
                return $date->addWeek();
        }
    }
}