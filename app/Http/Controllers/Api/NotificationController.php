<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Notifications\DatabaseNotification;

class NotificationController extends Controller
{
    /**
     * Get user's notifications
     */
    public function index(Request $request)
    {
        $user = $request->user();
        
        $query = $user->notifications();

        // Filter by read status
        if ($request->has('read')) {
            if ($request->get('read') === 'true') {
                $query->whereNotNull('read_at');
            } elseif ($request->get('read') === 'false') {
                $query->whereNull('read_at');
            }
        }

        // Filter by type
        if ($request->has('type')) {
            $query->where('type', $request->get('type'));
        }

        // Sort by creation date
        $query->orderBy('created_at', 'desc');

        $notifications = $query->paginate($request->get('per_page', 20));

        return response()->json([
            'success' => true,
            'data' => $notifications
        ]);
    }

    /**
     * Get unread notifications count
     */
    public function unreadCount(Request $request)
    {
        $user = $request->user();
        $count = $user->unreadNotifications()->count();

        return response()->json([
            'success' => true,
            'data' => ['count' => $count]
        ]);
    }

    /**
     * Mark notification as read
     */
    public function markAsRead(Request $request, $notificationId)
    {
        $user = $request->user();
        
        $notification = $user->notifications()->findOrFail($notificationId);
        
        if (!$notification->read_at) {
            $notification->markAsRead();
        }

        return response()->json([
            'success' => true,
            'message' => 'Notification marked as read',
            'data' => $notification
        ]);
    }

    /**
     * Mark all notifications as read
     */
    public function markAllAsRead(Request $request)
    {
        $user = $request->user();
        
        $user->unreadNotifications->markAsRead();

        return response()->json([
            'success' => true,
            'message' => 'All notifications marked as read'
        ]);
    }

    /**
     * Delete notification
     */
    public function destroy(Request $request, $notificationId)
    {
        $user = $request->user();
        
        $notification = $user->notifications()->findOrFail($notificationId);
        $notification->delete();

        return response()->json([
            'success' => true,
            'message' => 'Notification deleted successfully'
        ]);
    }

    /**
     * Delete all read notifications
     */
    public function deleteRead(Request $request)
    {
        $user = $request->user();
        
        $deletedCount = $user->readNotifications()->delete();

        return response()->json([
            'success' => true,
            'message' => "Deleted {$deletedCount} read notifications"
        ]);
    }

    /**
     * Get notification statistics
     */
    public function stats(Request $request)
    {
        $user = $request->user();

        $stats = [
            'total' => $user->notifications()->count(),
            'unread' => $user->unreadNotifications()->count(),
            'read' => $user->readNotifications()->count(),
            'today' => $user->notifications()->whereDate('created_at', today())->count(),
            'this_week' => $user->notifications()->where('created_at', '>=', now()->startOfWeek())->count(),
            'by_type' => $user->notifications()
                ->selectRaw('type, COUNT(*) as count')
                ->groupBy('type')
                ->get()
                ->mapWithKeys(function ($item) {
                    $type = class_basename($item->type);
                    return [$type => $item->count];
                })
        ];

        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * Get recent notifications
     */
    public function recent(Request $request)
    {
        $user = $request->user();
        $limit = $request->get('limit', 5);

        $notifications = $user->notifications()
            ->latest()
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $notifications
        ]);
    }

    /**
     * Test notification (for development)
     */
    public function test(Request $request)
    {
        $user = $request->user();

        // Create a test notification
        $user->notify(new \Illuminate\Notifications\Messages\DatabaseMessage([
            'title' => 'Test Notification',
            'message' => 'This is a test notification sent at ' . now()->format('Y-m-d H:i:s'),
            'action' => 'test',
            'url' => '/dashboard',
            'icon' => 'bell',
            'color' => 'info'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Test notification sent successfully'
        ]);
    }
}

