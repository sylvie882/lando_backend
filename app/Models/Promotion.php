<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Promotion extends Model
{
    use HasFactory;

    protected $fillable = [
        'code',
        'name',
        'description',
        'type',
        'discount_value',
        'minimum_order_amount',
        'max_discount_amount',
        'usage_limit',
        'valid_from',
        'valid_until',
        'is_active',
        'is_public',
        'used_count',
        'applicable_categories',
        'applicable_products',
    ];

    protected $casts = [
        'valid_from' => 'datetime',
        'valid_until' => 'datetime',
        'is_active' => 'boolean',
        'is_public' => 'boolean',
        'minimum_order_amount' => 'decimal:2',
        'discount_value' => 'decimal:2',
        'max_discount_amount' => 'decimal:2',
        'usage_limit' => 'integer',
        'used_count' => 'integer',
        'applicable_categories' => 'array',
        'applicable_products' => 'array',
    ];

    // Calculate discount based on type
    public function calculateDiscount($orderAmount)
    {
        if ($this->type === 'percentage') {
            $discount = ($orderAmount * $this->discount_value) / 100;
            
            // Apply max discount limit if set
            if ($this->max_discount_amount && $discount > $this->max_discount_amount) {
                return $this->max_discount_amount;
            }
            
            return $discount;
        } elseif ($this->type === 'fixed_amount') {
            return min($this->discount_value, $orderAmount);
        } elseif ($this->type === 'free_shipping') {
            // Return shipping discount amount (you need to calculate shipping cost elsewhere)
            return 0; // You'll need to modify this based on your shipping logic
        } elseif ($this->type === 'buy_one_get_one') {
            // BOGO logic depends on your product structure
            return 0; // You'll need to implement specific BOGO logic
        }
        
        return 0;
    }

    // Check whether a promotion can be applied to this order.
    public function isApplicable($orderAmount = null)
    {
        return $this->isValid($orderAmount);
    }

    // Check if promotion is valid
    public function isValid($orderAmount = null)
    {
        if (!$this->is_active) {
            return false;
        }

        $now = now();
        if ($now < $this->valid_from || $now > $this->valid_until) {
            return false;
        }

        if ($this->usage_limit && $this->used_count >= $this->usage_limit) {
            return false;
        }

        if ($orderAmount && $this->minimum_order_amount && $orderAmount < $this->minimum_order_amount) {
            return false;
        }

        return true;
    }

    // Increment usage count
    public function incrementUsage()
    {
        $this->increment('used_count');
    }

    // Scope for active promotions
    public function scopeActive($query)
    {
        return $query->where('is_active', true)
            ->where('valid_from', '<=', now())
            ->where('valid_until', '>=', now());
    }

    // Scope for upcoming promotions
    public function scopeUpcoming($query)
    {
        return $query->where('is_active', true)
            ->where('valid_from', '>', now());
    }

    // Scope for expired promotions
    public function scopeExpired($query)
    {
        return $query->where('valid_until', '<', now());
    }
}