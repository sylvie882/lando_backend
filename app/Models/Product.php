<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'vendor_id',
        'name',
        'slug',
        'description',
        'price',
        'discounted_price',
        'stock_quantity',
        'min_stock_threshold',
        'sku',
        'barcode',
        'thumbnail',
        'gallery',
        'attributes',
        'weight',
        'unit',
        'rating',
        'review_count',
        'sold_count',
        'views',
        'is_featured',
        'is_active'
    ];

    protected $casts = [
        'thumbnail' => 'string',
        'gallery' => 'array',
        'attributes' => 'array',
        'price' => 'decimal:2',
        'discounted_price' => 'decimal:2',
        'rating' => 'decimal:2',
        'is_featured' => 'boolean',
        'is_active' => 'boolean'
    ];

    protected $appends = ['final_price', 'is_in_stock', 'main_image', 'gallery_urls'];

    public function getFinalPriceAttribute()
    {
        return $this->discounted_price ?? $this->price;
    }

    public function getIsInStockAttribute()
    {
        return $this->stock_quantity > 0;
    }


public function getMainImageAttribute()
{
    if (!$this->thumbnail) {
        return config('app.url') . '/storage/default-product.jpg';
    }

    // If it's already a full URL, return it
    if (filter_var($this->thumbnail, FILTER_VALIDATE_URL)) {
        return $this->thumbnail;
    }

    // Remove 'storage/' prefix if present
    $cleanPath = str_starts_with($this->thumbnail, 'storage/')
        ? substr($this->thumbnail, 8)
        : $this->thumbnail;

    // Build the URL directly from the stored path — no disk I/O here.
    // This used to call Storage::disk('public')->exists() up to twice
    // per product on every request (a full listing page could trigger
    // dozens of filesystem/S3 checks just to render). Uploads should
    // write a resolvable path; fix bad data at upload/import time
    // instead of checking on every read.
    return config('app.url') . '/storage/' . $cleanPath;
}

public function getGalleryUrlsAttribute()
{
    if (!$this->gallery || !is_array($this->gallery)) {
        return [];
    }
    
    $urls = [];
    
    foreach ($this->gallery as $image) {
        if (!$image) continue;
        
        if (filter_var($image, FILTER_VALIDATE_URL)) {
            $urls[] = $image;
        } else {
            $cleanPath = str_replace('storage/', '', $image);
            $urls[] = config('app.url') . '/storage/' . $cleanPath;
        }
    }
    
    return $urls;
}

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function vendor()
    {
        return $this->belongsTo(User::class, 'vendor_id');
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function wishlists()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function orderItems()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function cartItems()
    {
        return $this->hasMany(CartItem::class);
    }

    public function inventoryLogs()
    {
        return $this->hasMany(InventoryLog::class);
    }

    public function updateStock($quantity, $type, $reason = null, $userId = null)
    {
        $oldQuantity = $this->stock_quantity;
        
        if ($type === 'sale') {
            $this->stock_quantity -= $quantity;
        } elseif ($type === 'purchase' || $type === 'return') {
            $this->stock_quantity += $quantity;
        } elseif ($type === 'adjustment') {
            $this->stock_quantity = $quantity;
        }
        
        $this->save();

        InventoryLog::create([
            'product_id' => $this->id,
            'type' => $type,
            'quantity_change' => $this->stock_quantity - $oldQuantity,
            'new_quantity' => $this->stock_quantity,
            'reason' => $reason,
            'user_id' => $userId
        ]);
    }
}