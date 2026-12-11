<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryTracking extends Model
{
    use HasFactory;

    protected $table = 'delivery_trackings';
    
    protected $fillable = [
        'delivery_id', 'latitude', 'longitude', 'accuracy',
        'speed', 'heading', 'battery_level', 'device_info'
    ];

    protected $casts = [
        'device_info' => 'array',
        'latitude' => 'float',
        'longitude' => 'float',
        'accuracy' => 'float',
        'speed' => 'float',
        'heading' => 'float',
        'battery_level' => 'integer'
    ];

    public function delivery()
    {
        return $this->belongsTo(Delivery::class);
    }
}