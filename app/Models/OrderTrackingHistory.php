<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderTrackingHistory extends Model
{
    protected $table = 'order_tracking_history';
    
    protected $fillable = [
        'order_id', 'status', 'title', 'description', 
        'location', 'icon', 'expected_date', 'actual_date',
        'metadata', 'user_id'
    ];

    protected $casts = [
        'metadata' => 'array',
        'expected_date' => 'datetime',
        'actual_date' => 'datetime'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}

// REMOVE THIS ENTIRE TrackingCode CLASS DEFINITION BELOW
// class TrackingCode extends Model
// {
//     protected $fillable = [
//         'order_id', 'tracking_number', 'carrier', 
//         'carrier_tracking_url', 'shipping_method', 'shipped_at',
//         'estimated_delivery', 'status', 'tracking_data'
//     ];
//
//     protected $casts = [
//         'tracking_data' => 'array',
//         'shipped_at' => 'datetime',
//         'estimated_delivery' => 'datetime'
//     ];
//
//     public function order()
//     {
//         return $this->belongsTo(Order::class);
//     }
// }