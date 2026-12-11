<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class UserPreference extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'preferred_price_min',
        'preferred_price_max',
        'preferred_categories',
        'preferred_brands',
        'viewed_categories',
        'interacted_categories',
        'notification_preferences',
        'shopping_habits',
        'interaction_count',
        'last_interaction_at',
        'last_interaction_type',
        'preferences_updated_at'
    ];

    protected $casts = [
        'preferred_categories' => 'array',
        'preferred_brands' => 'array',
        'viewed_categories' => 'array',
        'interacted_categories' => 'array',
        'notification_preferences' => 'array',
        'shopping_habits' => 'array',
        'last_interaction_at' => 'datetime',
        'preferences_updated_at' => 'datetime'
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}