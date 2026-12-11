<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Models\TicketMessage;
use App\Models\User; // Add this import
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Mail; // Add this import
use Illuminate\Support\Facades\DB; // Add this import
use Illuminate\Support\Facades\Hash; // Add this import
use Illuminate\Support\Str; // Add this import

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->supportTickets()
            ->with(['assignedTo', 'messages'])
            ->orderBy('created_at', 'desc');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('category')) {
            $query->where('category', $request->category);
        }

        $tickets = $query->paginate(15);

        return response()->json($tickets);
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'subject' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'priority' => 'required|in:low,medium,high,urgent',
            'category' => 'required|in:order,delivery,product,payment,account,other',
            'order_id' => 'nullable|exists:orders,id',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:5120' // 5MB max
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $ticket = SupportTicket::create([
            'user_id' => $request->user()->id,
            'subject' => $request->subject,
            'description' => $request->description,
            'priority' => $request->priority,
            'category' => $request->category,
            'status' => 'open',
            'order_id' => $request->order_id
        ]);

        // Auto-assign based on category
        $this->autoAssignTicket($ticket);

        // Notify admin/support team
        $this->notifySupportTeam($ticket);

        return response()->json([
            'message' => 'Support ticket created successfully',
            'ticket' => $ticket->load(['assignedTo', 'messages'])
        ], 201);
    }

    public function show(Request $request, $id)
    {
        $ticket = $request->user()->supportTickets()
            ->with(['assignedTo', 'messages.user'])
            ->findOrFail($id);

        // Mark messages as read
        $ticket->messages()
            ->where('user_id', '!=', $request->user()->id)
            ->update(['is_read' => true]);

        return response()->json($ticket);
    }

    public function addMessage(Request $request, $ticketId)
    {
        $ticket = $request->user()->supportTickets()->findOrFail($ticketId);

        if ($ticket->status == 'closed') {
            return response()->json(['message' => 'Cannot add message to closed ticket'], 400);
        }

        $validator = Validator::make($request->all(), [
            'message' => 'required|string|max:2000',
            'attachments' => 'nullable|array',
            'attachments.*' => 'file|max:5120'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $data = ['message' => $request->message];

        // Handle attachments
        if ($request->hasFile('attachments')) {
            $attachmentPaths = [];
            foreach ($request->file('attachments') as $file) {
                $path = $file->store('ticket_attachments', 'public');
                $attachmentPaths[] = [
                    'path' => $path,
                    'name' => $file->getClientOriginalName(),
                    'size' => $file->getSize()
                ];
            }
            $data['attachments'] = $attachmentPaths;
        }

        $message = TicketMessage::create([
            'ticket_id' => $ticket->id,
            'user_id' => $request->user()->id,
            'message' => $request->message,
            'attachments' => $data['attachments'] ?? null
        ]);

        // Update ticket status if customer replied
        if ($request->user()->isCustomer() && $ticket->status == 'resolved') {
            $ticket->status = 'open';
            $ticket->save();
        }

        // Notify assigned staff if customer replied
        if ($request->user()->isCustomer() && $ticket->assigned_to) {
            $ticket->assignedTo->notifications()->create([
                'type' => 'ticket_reply',
                'title' => 'New Reply on Ticket',
                'message' => "New reply on ticket #{$ticket->ticket_number}: {$request->subject}",
                'data' => ['ticket_id' => $ticket->id]
            ]);
        }

        return response()->json([
            'message' => 'Message added',
            'ticket_message' => $message->load('user')
        ]);
    }

    public function closeTicket(Request $request, $ticketId)
    {
        $ticket = $request->user()->supportTickets()->findOrFail($ticketId);
        
        $ticket->status = 'closed';
        $ticket->save();

        return response()->json([
            'message' => 'Ticket closed',
            'ticket' => $ticket
        ]);
    }

    // Admin/Support methods
    public function adminIndex(Request $request)
    {
        $this->authorize('admin', SupportTicket::class);

        $query = SupportTicket::with(['user', 'assignedTo', 'messages'])
            ->orderBy('created_at', 'desc');

        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        if ($request->has('priority')) {
            $query->where('priority', $request->priority);
        }

        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        $perPage = $request->get('per_page', 20);
        $tickets = $query->paginate($perPage);

        return response()->json($tickets);
    }

    public function assignTicket(Request $request, $ticketId)
    {
        $this->authorize('admin', SupportTicket::class);

        $ticket = SupportTicket::findOrFail($ticketId);

        $validator = Validator::make($request->all(), [
            'assigned_to' => 'required|exists:users,id'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $ticket->assigned_to = $request->assigned_to;
        $ticket->save();

        // Notify assigned user
        $ticket->assignedTo->notifications()->create([
            'type' => 'ticket_assigned',
            'title' => 'Ticket Assigned',
            'message' => "You have been assigned ticket #{$ticket->ticket_number}",
            'data' => ['ticket_id' => $ticket->id]
        ]);

        return response()->json([
            'message' => 'Ticket assigned',
            'ticket' => $ticket->load('assignedTo')
        ]);
    }

    public function updateStatus(Request $request, $ticketId)
    {
        $this->authorize('admin', SupportTicket::class);

        $ticket = SupportTicket::findOrFail($ticketId);

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:open,in_progress,resolved,closed'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $ticket->status = $request->status;
        $ticket->save();

        // Notify user
        $ticket->user->notifications()->create([
            'type' => 'ticket_status',
            'title' => 'Ticket Status Updated',
            'message' => "Your ticket #{$ticket->ticket_number} status has been updated to {$request->status}",
            'data' => ['ticket_id' => $ticket->id, 'status' => $request->status]
        ]);

        return response()->json([
            'message' => 'Ticket status updated',
            'ticket' => $ticket
        ]);
    }

    public function stats(Request $request)
    {
        $this->authorize('admin', SupportTicket::class);

        $stats = [
            'total' => SupportTicket::count(),
            'open' => SupportTicket::where('status', 'open')->count(),
            'in_progress' => SupportTicket::where('status', 'in_progress')->count(),
            'resolved' => SupportTicket::where('status', 'resolved')->count(),
            'closed' => SupportTicket::where('status', 'closed')->count(),
            'by_category' => SupportTicket::select('category', DB::raw('count(*) as count'))
                ->groupBy('category')
                ->get(),
            'by_priority' => SupportTicket::select('priority', DB::raw('count(*) as count'))
                ->groupBy('priority')
                ->get(),
            'avg_resolution_time' => $this->calculateAvgResolutionTime()
        ];

        return response()->json($stats);
    }

    private function autoAssignTicket($ticket)
    {
        // Auto-assign logic based on category, priority, etc.
        // This is a simplified example
        
        $admin = User::where('role', 'admin')->first();
        if ($admin) {
            $ticket->assigned_to = $admin->id;
            $ticket->save();
        }
    }

    // Add this method to your SupportController.php
    public function storePublic(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'subject' => 'required|string|max:255',
            'description' => 'required|string|max:2000',
            'priority' => 'required|in:low,medium,high,urgent',
            'category' => 'required|in:order,delivery,product,payment,account,other',
            'order_id' => 'nullable|exists:orders,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        try {
            // Check if user exists by email
            $user = User::where('email', $request->email)->first();
            
            // If user doesn't exist, create a temporary guest record
            if (!$user) {
                // Option 2: Use null for guest tickets
                $userId = null;
            } else {
                $userId = $user->id;
            }

            $ticket = SupportTicket::create([
                'user_id' => $userId,
                'subject' => $request->subject,
                'description' => $request->description,
                'priority' => $request->priority,
                'category' => $request->category,
                'status' => 'open',
                'order_id' => $request->order_id
            ]);

            // Auto-assign based on category
            $this->autoAssignTicket($ticket);

            // Send email notifications
            $this->sendPublicTicketEmails($ticket, $request->email, $request->name);

            return response()->json([
                'success' => true,
                'message' => 'Support ticket created successfully',
                'data' => [
                    'ticket_number' => $ticket->ticket_number,
                    'name' => $request->name,
                    'email' => $request->email,
                    'subject' => $ticket->subject,
                    'priority' => $ticket->priority,
                    'category' => $ticket->category,
                    'status' => $ticket->status,
                    'created_at' => $ticket->created_at->format('Y-m-d H:i:s'),
                    'estimated_response_time' => $this->getResponseTime($ticket->priority)
                ]
            ], 201);

        } catch (\Exception $e) {
            \Log::error('Failed to create public support ticket', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to create support ticket. Please try again.',
                'error' => config('app.debug') ? $e->getMessage() : null
            ], 500);
        }
    }

    private function sendPublicTicketEmails($ticket, $email, $name)
    {
        // Send to customer
        // Create email view files or use simple emails
        try {
            // Customer email
            $customerSubject = "Support Ticket Created - " . $ticket->ticket_number;
            $customerMessage = "Hello $name,\n\n";
            $customerMessage .= "Thank you for contacting Lando Ranch support.\n\n";
            $customerMessage .= "Your ticket details:\n";
            $customerMessage .= "Ticket ID: " . $ticket->ticket_number . "\n";
            $customerMessage .= "Subject: " . $ticket->subject . "\n";
            $customerMessage .= "Priority: " . ucfirst($ticket->priority) . "\n";
            $customerMessage .= "Category: " . ucfirst($ticket->category) . "\n";
            $customerMessage .= "Status: Open\n\n";
            $customerMessage .= "We will get back to you within " . $this->getResponseTime($ticket->priority) . ".\n\n";
            $customerMessage .= "Best regards,\nLando Ranch Support Team";

            Mail::raw($customerMessage, function ($message) use ($email, $name, $customerSubject) {
                $message->to($email, $name)
                        ->subject($customerSubject);
            });

            // Admin email
            $adminEmail = config('mail.support_email', 'support@landoranch.com');
            $adminSubject = "New Public Support Ticket - " . $ticket->ticket_number;
            $adminMessage = "New public support ticket created:\n\n";
            $adminMessage .= "Ticket ID: " . $ticket->ticket_number . "\n";
            $adminMessage .= "Customer: " . $name . "\n";
            $adminMessage .= "Email: " . $email . "\n";
            $adminMessage .= "Subject: " . $ticket->subject . "\n";
            $adminMessage .= "Priority: " . ucfirst($ticket->priority) . "\n";
            $adminMessage .= "Category: " . ucfirst($ticket->category) . "\n";
            $adminMessage .= "Created: " . $ticket->created_at->format('Y-m-d H:i:s') . "\n\n";
            $adminMessage .= "Please respond within " . $this->getResponseTime($ticket->priority) . ".";

            Mail::raw($adminMessage, function ($message) use ($adminEmail, $adminSubject) {
                $message->to($adminEmail)
                        ->subject($adminSubject);
            });

        } catch (\Exception $e) {
            \Log::error('Failed to send support ticket emails', [
                'error' => $e->getMessage(),
                'ticket_id' => $ticket->id
            ]);
        }
    }

    private function getResponseTime($priority)
    {
        return match($priority) {
            'urgent' => '1 hour',
            'high' => '2 hours',
            'medium' => '4 hours',
            'low' => '24 hours',
            default => '4 hours'
        };
    }

    private function notifySupportTeam($ticket)
    {
        $admins = User::where('role', 'admin')->get();
        
        foreach ($admins as $admin) {
            $admin->notifications()->create([
                'type' => 'new_ticket',
                'title' => 'New Support Ticket',
                'message' => "New ticket #{$ticket->ticket_number} created: {$ticket->subject}",
                'data' => ['ticket_id' => $ticket->id]
            ]);
        }
    }

    private function calculateAvgResolutionTime()
    {
        $resolvedTickets = SupportTicket::where('status', 'resolved')
            ->whereNotNull('updated_at')
            ->get();

        if ($resolvedTickets->isEmpty()) {
            return 0;
        }

        $totalSeconds = 0;
        foreach ($resolvedTickets as $ticket) {
            $totalSeconds += $ticket->updated_at->diffInSeconds($ticket->created_at);
        }

        $avgSeconds = $totalSeconds / $resolvedTickets->count();
        
        // Convert to hours
        return round($avgSeconds / 3600, 2);
    }
}