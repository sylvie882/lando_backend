<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $request)
    {
        $query = $request->user()->notifications()
            ->orderBy('created_at', 'desc');

        if ($request->has('unread')) {
            $query->where('is_read', false);
        }

        $perPage = $request->get('per_page', 20);
        $notifications = $query->paginate($perPage);

        return response()->json($notifications);
    }

    public function markAsRead(Request $request, $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->markAsRead();

        return response()->json([
            'message' => 'Notification marked as read',
            'notification' => $notification
        ]);
    }

    public function markAllAsRead(Request $request)
    {
        $request->user()->notifications()
            ->where('is_read', false)
            ->update(['is_read' => true, 'read_at' => now()]);

        return response()->json(['message' => 'All notifications marked as read']);
    }

    public function unreadCount(Request $request)
    {
        $count = $request->user()->notifications()
            ->where('is_read', false)
            ->count();

        return response()->json(['count' => $count]);
    }

    public function destroy(Request $request, $id)
    {
        $notification = $request->user()->notifications()->findOrFail($id);
        $notification->delete();

        return response()->json(['message' => 'Notification deleted']);
    }

    public function clearAll(Request $request)
    {
        $request->user()->notifications()->delete();

        return response()->json(['message' => 'All notifications cleared']);
    }

    public function settings(Request $request)
    {
        $user = $request->user();
        
        $settings = $user->preferences['notification_settings'] ?? [
            'email' => true,
            'push' => true,
            'sms' => false,
            'order_updates' => true,
            'promotions' => true,
            'delivery_updates' => true,
            'review_reminders' => true
        ];

        return response()->json($settings);
    }


    public function show(Request $request, $id)
{
    $notification = $request->user()->notifications()->findOrFail($id);
    
    return response()->json([
        'notification' => $notification
    ]);
}

    public function updateSettings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'email' => 'boolean',
            'push' => 'boolean',
            'sms' => 'boolean',
            'order_updates' => 'boolean',
            'promotions' => 'boolean',
            'delivery_updates' => 'boolean',
            'review_reminders' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = $request->user();
        $preferences = $user->preferences ?? [];
        $preferences['notification_settings'] = $request->all();
        $user->preferences = $preferences;
        $user->save();

        return response()->json([
            'message' => 'Notification settings updated',
            'settings' => $preferences['notification_settings']
        ]);
    }
}