<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeliveryAssignment extends Model
{
    use HasFactory;

    protected $table = 'delivery_assignments';
    
    protected $fillable = [
        'delivery_id',
        'delivery_staff_id',
        'assignment_type',
        'assigned_by',
        'status',
        'notes',
        'accepted_at',
        'rejected_at'
    ];

    protected $casts = [
        'accepted_at' => 'datetime',
        'rejected_at' => 'datetime'
    ];

    public function delivery()
    {
        return $this->belongsTo(Delivery::class);
    }

    public function staff()
    {
        return $this->belongsTo(DeliveryStaff::class, 'delivery_staff_id');
    }

    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function accept()
    {
        $this->status = 'accepted';
        $this->accepted_at = now();
        $this->save();
    }

    public function reject($reason = null)
    {
        $this->status = 'rejected';
        $this->rejected_at = now();
        if ($reason) {
            $this->notes = $reason;
        }
        $this->save();
    }

    public function isPending()
    {
        return $this->status === 'pending';
    }

    public function isAccepted()
    {
        return $this->status === 'accepted';
    }
}