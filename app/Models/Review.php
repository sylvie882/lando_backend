<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Review extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'order_id',
        'rating',
        'comment',
        'images',
        'is_approved'
    ];

    protected $casts = [
        'rating' => 'integer',
        'images' => 'array',
        'is_approved' => 'boolean'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    protected static function boot()
    {
        parent::boot();

        static::created(function ($review) {
            // Update product rating
            $product = $review->product;
            $averageRating = Review::where('product_id', $product->id)
                ->where('is_approved', true)
                ->avg('rating');
            
            $product->rating = round($averageRating, 2);
            $product->review_count = Review::where('product_id', $product->id)
                ->where('is_approved', true)
                ->count();
            $product->save();
        });
    }
}