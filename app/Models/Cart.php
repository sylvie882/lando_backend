<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cart extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'session_id'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function items()
    {
        return $this->hasMany(CartItem::class);
    }

    public function getTotalAttribute()
    {
        return $this->items->sum(function ($item) {
            return $item->quantity * $item->price;
        });
    }

    public function getItemCountAttribute()
    {
        return $this->items->sum('quantity');
    }

    public function addItem($productId, $quantity = 1)
    {
        $product = Product::findOrFail($productId);
        
        if ($product->stock_quantity < $quantity) {
            throw new \Exception('Insufficient stock');
        }

        $existingItem = $this->items()->where('product_id', $productId)->first();

        if ($existingItem) {
            $existingItem->quantity += $quantity;
            $existingItem->save();
        } else {
            $this->items()->create([
                'product_id' => $productId,
                'quantity' => $quantity,
                'price' => $product->final_price
            ]);
        }
    }

    public function removeItem($productId, $quantity = null)
    {
        $item = $this->items()->where('product_id', $productId)->first();
        
        if (!$item) {
            return false;
        }

        if ($quantity && $item->quantity > $quantity) {
            $item->quantity -= $quantity;
            $item->save();
        } else {
            $item->delete();
        }

        return true;
    }

    public function clear()
    {
        $this->items()->delete();
    }
}