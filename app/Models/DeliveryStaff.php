<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Support\Facades\Hash;

class DeliveryStaff extends Authenticatable  // Change this line
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $table = 'delivery_staff';

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'avatar',
        'address',
        'vehicle_type',
        'vehicle_number',
        'license_number',
        'license_image',
        'id_proof',
        'current_latitude',
        'current_longitude',
        'current_location',
        'status',
        'rating',
        'total_deliveries',
        'completed_deliveries',
        'failed_deliveries',
        'total_earnings',
        'total_distance',
        'commission_rate',
        'availability_schedule',
        'is_online',
        'last_login_at',
        'last_location_update_at',
        'device_token',
        'device_type',
        'remember_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'is_online' => 'boolean',
        'rating' => 'float',
        'commission_rate' => 'float',
        'availability_schedule' => 'json',
        'last_login_at' => 'datetime',
        'last_location_update_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    /**
     * Hash password when setting
     */
    public function setPasswordAttribute($value)
    {
        $this->attributes['password'] = Hash::make($value);
    }

    /**
     * Get deliveries assigned to this staff member
     */
    public function deliveries()
    {
        return $this->hasMany(Delivery::class, 'delivery_staff_id');
    }

    /**
     * Get active deliveries (not completed or cancelled)
     */
    public function activeDeliveries()
    {
        return $this->deliveries()
            ->whereIn('status', ['assigned', 'in_transit', 'out_for_delivery']);
    }

    /**
     * Get completed deliveries
     */
    public function completedDeliveries()
    {
        return $this->deliveries()
            ->where('status', 'delivered');
    }

    /**
     * Get recent deliveries
     */
    public function recentDeliveries()
    {
        return $this->deliveries()
            ->orderBy('created_at', 'desc')
            ->limit(10);
    }

    /**
     * Check if staff is available for new deliveries
     */
    public function isAvailable()
    {
        return $this->status === 'active' && $this->is_online;
    }

    /**
     * Get staff performance statistics
     */
    public function getStats()
    {
        return [
            'total_deliveries' => $this->total_deliveries,
            'completed_deliveries' => $this->completed_deliveries,
            'failed_deliveries' => $this->failed_deliveries,
            'success_rate' => $this->total_deliveries > 0 
                ? round($this->completed_deliveries / $this->total_deliveries * 100, 2)
                : 0,
            'total_earnings' => $this->total_earnings,
            'average_rating' => $this->rating,
            'active_deliveries' => $this->activeDeliveries()->count(),
        ];
    }

    /**
     * Update location
     */
    public function updateLocation($latitude, $longitude, $address = null)
    {
        $this->current_latitude = $latitude;
        $this->current_longitude = $longitude;
        if ($address) {
            $this->current_location = $address;
        }
        $this->last_location_update_at = now();
        $this->save();
    }
}