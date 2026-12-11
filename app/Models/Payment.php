<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'order_id',
        'transaction_id',
        'method',
        'amount',
        'currency',
        'status',
        'payment_details',
        'provider_reference',  // ← ADD THIS
        'payment_response',    // ← ADD THIS
        'error_message'        // ← ADD THIS
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'payment_details' => 'array',
        'payment_response' => 'array'  // ← ADD THIS
    ];

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}