<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PersonalizedOffer extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'product_id',
        'offer_name',
        'original_price',
        'discount_type',
        'discount_value',
        'discounted_price',
        'status',
        'valid_until',
        'applied_rules',
        'metadata'
    ];

    protected $casts = [
        'valid_until' => 'datetime',
        'applied_rules' => 'array',
        'metadata' => 'array'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function scopeActive($query)
    {
        return $query->where('status', 'active')
                    ->where('valid_until', '>', now());
    }
}