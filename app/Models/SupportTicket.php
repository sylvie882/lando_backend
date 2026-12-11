<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User; // Add this if not present

class SupportTicket extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_number',
        'user_id',
        'assigned_to',
        'subject',
        'description',
        'priority',
        'status',
        'category'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($ticket) {
            $ticket->ticket_number = 'TICKET-' . date('Ymd') . '-' . strtoupper(substr(uniqid(), -8));
        });
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function assignedTo()
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function messages()
    {
        return $this->hasMany(TicketMessage::class);
    }

    public function updateStatus($status)
    {
        $this->status = $status;
        $this->save();

        // Notify user and assigned staff
        $this->user->notifications()->create([
            'type' => 'ticket_update',
            'title' => 'Ticket Status Updated',
            'message' => "Your ticket #{$this->ticket_number} status has been updated to {$status}",
            'data' => ['ticket_id' => $this->id, 'status' => $status]
        ]);

        if ($this->assigned_to) {
            $this->assignedTo->notifications()->create([
                'type' => 'ticket_assigned',
                'title' => 'Ticket Assigned',
                'message' => "You have been assigned to ticket #{$this->ticket_number}",
                'data' => ['ticket_id' => $this->id]
            ]);
        }

        return $this;
    }
}