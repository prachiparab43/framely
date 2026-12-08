<?php

namespace App\Http\Controllers;

use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private readonly NotificationService $notificationService) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $notifications = $this->notificationService->listFor($user, 20);
        $pendingRequests = $user->receivedFollowRequests()
            ->where('status', 'pending')
            ->with('requester.profile')
            ->latest()
            ->get();

        return view('notifications.index', [
            'notifications' => $notifications,
            'pendingRequests' => $pendingRequests,
            'unreadCount' => $this->notificationService->unreadCountFor($user),
        ]);
    }

    public function markRead(Request $request, Notification $notification): JsonResponse|RedirectResponse
    {
        Gate::authorize('update', $notification);

        $this->notificationService->markAsRead($notification);

        if ($request->wantsJson()) {
            return response()->json([
                'read' => true,
                'unread_count' => $this->notificationService->unreadCountFor($request->user()),
            ]);
        }

        return back();
    }

    public function markAllRead(Request $request): JsonResponse|RedirectResponse
    {
        $this->notificationService->markAllAsRead($request->user());

        if ($request->wantsJson()) {
            return response()->json([
                'unread_count' => 0,
            ]);
        }

        return back()->with('status', 'All notifications marked as read.');
    }
}
