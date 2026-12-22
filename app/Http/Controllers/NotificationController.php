<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NotificationController extends Controller
{
    /**
     * Display the Notification Center for authenticated Admin, Staff, or Technician users.
     */
    public function index(): View|RedirectResponse
    {
        if (! Auth::check() || ! in_array(User::activeRole(), ['admin', 'technician', 'staff'], true)) {
            return redirect('/');
        }

        return view('notification-center');
    }

    /**
     * Return notifications and unread count for the authenticated user.
     */
    public function list(Request $request): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Please log in.',
            ], 403);
        }

        if (! Schema::hasTable('notifications')) {
            return response()->json([
                'status' => 'success',
                'unread_count' => 0,
                'data' => [],
            ]);
        }

        $userId = Auth::id();
        $filter = strtolower((string) $request->query('filter', 'all'));

        $query = DB::table('notifications')
            ->where('user_id', $userId);

        if ($filter === 'unread') {
            $query->where('is_read', false);
        }

        $notifications = $query
            ->orderBy('created_at', 'desc')
            ->orderBy('notification_id', 'desc')
            ->limit(100)
            ->get();

        $unreadCount = DB::table('notifications')
            ->where('user_id', $userId)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'status' => 'success',
            'unread_count' => $unreadCount,
            'data' => $notifications,
        ]);
    }

    /**
     * Return only the unread notification count for navigation badge polling.
     */
    public function unreadCount(): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.',
            ], 403);
        }

        $unreadCount = Schema::hasTable('notifications')
            ? DB::table('notifications')
                ->where('user_id', Auth::id())
                ->where('is_read', false)
                ->count()
            : 0;

        return response()->json([
            'status' => 'success',
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark a single notification belonging to the authenticated user as read.
     */
    public function markAsRead(int $id): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.',
            ], 403);
        }

        if (! Schema::hasTable('notifications')) {
            return response()->json(['status' => 'error', 'message' => 'Notifications unavailable.'], 404);
        }

        $updated = DB::table('notifications')
            ->where('notification_id', $id)
            ->where('user_id', Auth::id())
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        if ($updated === 0) {
            return response()->json([
                'status' => 'error',
                'message' => 'Notification not found.',
            ], 404);
        }

        $unreadCount = DB::table('notifications')
            ->where('user_id', Auth::id())
            ->where('is_read', false)
            ->count();

        return response()->json([
            'status' => 'success',
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Mark all unread notifications for the authenticated user as read.
     */
    public function markAllAsRead(): JsonResponse
    {
        if (! Auth::check()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized.',
            ], 403);
        }

        if (Schema::hasTable('notifications')) {
            DB::table('notifications')
                ->where('user_id', Auth::id())
                ->where('is_read', false)
                ->update([
                    'is_read' => true,
                    'read_at' => now(),
                ]);
        }

        return response()->json([
            'status' => 'success',
            'unread_count' => 0,
        ]);
    }

    /**
     * Allow administrators to broadcast a facility-wide web notification.
     */
    public function broadcast(Request $request): JsonResponse
    {
        if (User::activeRole() !== 'admin') {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized. Only administrators can send global broadcasts.',
            ], 403);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string|max:2000',
            'severity' => 'nullable|string|in:info,warning,critical,success',
        ]);

        $sentCount = NotificationService::broadcastAnnouncement(
            $validated['title'],
            $validated['message'],
            $validated['severity'] ?? 'info',
            Auth::check() ? Auth::user()->username : 'Admin'
        );

        return response()->json([
            'status' => 'success',
            'message' => "Broadcast delivered to {$sentCount} user(s).",
            'recipients' => $sentCount,
        ]);
    }
}
