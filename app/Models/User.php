<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Notifications\ResetPasswordNotification;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
        'role',
        'avatar',
        'date_of_birth',
        'gender',
        'preferences',
        'loyalty_points',
        'google_id',
        'facebook_id',
        'is_active',
        'admin_permissions',
        'admin_store_ids'
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'preferences' => 'array',
        'admin_permissions' => 'array',
        'admin_store_ids' => 'array',
        'date_of_birth' => 'date',
    ];

    protected $appends = ['is_admin'];

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ResetPasswordNotification($token));
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function cart()
    {
        return $this->hasOne(Cart::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function reviews()
    {
        return $this->hasMany(Review::class);
    }

    public function wishlist()
    {
        return $this->hasMany(Wishlist::class);
    }

    public function notifications()
    {
        return $this->hasMany(Notification::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function supportTickets()
    {
        return $this->hasMany(SupportTicket::class);
    }

    public function assignedTickets()
    {
        return $this->hasMany(SupportTicket::class, 'assigned_to');
    }

    // For delivery staff
    public function deliveries()
    {
        return $this->hasMany(Delivery::class, 'delivery_staff_id');
    }

    // For vendors
    public function products()
    {
        return $this->hasMany(Product::class, 'vendor_id');
    }

    public function isAdmin()
    {
        return in_array($this->role, ['admin', 'superadmin', 'super_admin'], true);
    }

    public function isAdminPanelUser(): bool
    {
        return in_array($this->role, ['admin', 'superadmin', 'super_admin', 'staff'], true);
    }

    public function hasAdminPermission(string $permission): bool
    {
        if (in_array($this->role, ['superadmin', 'super_admin'], true)) return true;
        if (!$this->isAdminPanelUser()) return false;
        if ($this->role === 'admin' && $this->admin_permissions === null) return true;
        return in_array($permission, $this->admin_permissions ?? [], true);
    }

    // ADD THIS METHOD - This makes is_admin available in API responses
    public function getIsAdminAttribute()
    {
        return $this->isAdmin();
    }

    public function isDeliveryStaff()
    {
        return $this->role === 'delivery_staff';
    }
    
    //personlized recommendation
    public function productViews()
    {
        return $this->hasMany(UserProductView::class);
    }
    
    public function preferences()
    {
        return $this->hasOne(UserPreference::class);
    }
    
    public function personalizedOffers()
    {
        return $this->hasMany(PersonalizedOffer::class);
    }
    
    public function recentViews($limit = 10)
    {
        return $this->productViews()
                    ->with('product')
                    ->orderBy('viewed_at', 'desc')
                    ->take($limit)
                    ->get();
    }

    public function isVendor()
    {
        return $this->role === 'vendor';
    }
    
    // REMOVED DUPLICATE BLOCK HERE
    
    public function isCustomer()
    {
        return $this->role === 'customer';
    }

    public function defaultAddress()
    {
        return $this->addresses()->where('is_default', true)->first();
    }
}