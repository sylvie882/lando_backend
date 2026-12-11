<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TrackingCode extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'tracking_number', 'carrier', 
        'carrier_tracking_url', 'shipping_method', 'shipped_at',
        'estimated_delivery', 'status', 'tracking_data'
    ];

    protected $casts = [
        'tracking_data' => 'array',
        'shipped_at' => 'datetime',
        'estimated_delivery' => 'datetime'
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function getCarrierTrackingUrlAttribute()
    {
        if ($this->attributes['carrier_tracking_url']) {
            return $this->attributes['carrier_tracking_url'];
        }

        $trackingNumber = $this->attributes['tracking_number'];
        $carrier = strtolower($this->attributes['carrier'] ?? '');

        $urls = [
            'fedex' => "https://www.fedex.com/fedextrack/?trknbr={$trackingNumber}",
            'ups' => "https://www.ups.com/track?tracknum={$trackingNumber}",
            'usps' => "https://tools.usps.com/go/TrackConfirmAction?tLabels={$trackingNumber}",
            'dhl' => "https://www.dhl.com/en/express/tracking.html?AWB={$trackingNumber}",
            'default' => "#"
        ];

        return $urls[$carrier] ?? $urls['default'];
    }
}