<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Delivery extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id', 'delivery_staff_id', 'status', 'delivery_address',
        'latitude', 'longitude', 'estimated_delivery_time',
        'actual_delivery_time', 'delivery_notes', 'current_latitude',
        'current_longitude', 'location_updated_at', 'driver_name',
        'driver_phone', 'vehicle_type', 'vehicle_number',
        'delivery_attempt', 'delivery_otp', 'otp_generated_at',
        'recipient_name', 'recipient_signature', 'delivery_proof_image',
        'delivery_proof_video', 'delivery_metadata', 'delivery_fee',
        'tracking_id', 'rating', 'feedback'
    ];

    protected $casts = [
        'delivery_metadata' => 'array',
        'estimated_delivery_time' => 'datetime',
        'actual_delivery_time' => 'datetime',
        'location_updated_at' => 'datetime',
        'otp_generated_at' => 'datetime',
        'current_latitude' => 'float',
        'current_longitude' => 'float',
        'latitude' => 'float',
        'longitude' => 'float',
        'delivery_fee' => 'float'
    ];

    /**
     * Get the order associated with the delivery
     */
    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * FIX: was incorrectly pointing to User::class instead of DeliveryStaff::class
     */
    public function deliveryStaff()
    {
        return $this->belongsTo(DeliveryStaff::class, 'delivery_staff_id');
    }

    /**
     * Get delivery tracking history
     */
    public function tracking()
    {
        return $this->hasMany(DeliveryTracking::class);
    }

    /**
     * Generate OTP for delivery verification
     */
    public function generateOTP()
    {
        $this->delivery_otp = strtoupper(\Illuminate\Support\Str::random(6));
        $this->otp_generated_at = now();
        $this->save();

        return $this->delivery_otp;
    }

    /**
     * Verify OTP
     */
    public function verifyOTP($otp)
    {
        if (!$this->delivery_otp || !$this->otp_generated_at) {
            return false;
        }

        if ($this->delivery_otp !== $otp) {
            return false;
        }

        if ($this->otp_generated_at->addMinutes(15)->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Update delivery location
     */
    public function updateLocation($latitude, $longitude)
    {
        $this->current_latitude = $latitude;
        $this->current_longitude = $longitude;
        $this->location_updated_at = now();
        $this->save();

        if (class_exists('App\Models\DeliveryTracking')) {
            \App\Models\DeliveryTracking::create([
                'delivery_id' => $this->id,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'device_info' => [
                    'timestamp' => now()->toISOString(),
                    'user_agent' => request()->userAgent() ?? 'API',
                    'ip_address' => request()->ip() ?? '127.0.0.1'
                ]
            ]);
        }

        return $this;
    }

    /**
     * Get delivery status badge
     */
    public function getStatusBadgeAttribute()
    {
        $statuses = [
            'pending' => ['color' => 'warning', 'label' => 'Pending'],
            'assigned' => ['color' => 'info', 'label' => 'Assigned'],
            'accepted' => ['color' => 'primary', 'label' => 'Accepted'],
            'picked_up' => ['color' => 'success', 'label' => 'Picked Up'],
            'in_transit' => ['color' => 'info', 'label' => 'In Transit'],
            'out_for_delivery' => ['color' => 'primary', 'label' => 'Out for Delivery'],
            'delivered' => ['color' => 'success', 'label' => 'Delivered'],
            'cancelled' => ['color' => 'danger', 'label' => 'Cancelled'],
            'failed' => ['color' => 'danger', 'label' => 'Failed'],
            'returned' => ['color' => 'warning', 'label' => 'Returned']
        ];

        return $statuses[$this->status] ?? ['color' => 'secondary', 'label' => ucfirst($this->status)];
    }
}
