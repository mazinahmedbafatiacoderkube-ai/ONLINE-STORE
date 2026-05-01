<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Notification;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function __construct(private NotificationService $notificationService)
    {
    }

    public function index(): View
    {
        return view('notifications.index', [
            'notifications' => $this->notificationService
                ->visibleToUser(auth()->user())
                ->paginate(20),
        ]);
    }

    public function markAsRead(Notification $notification): RedirectResponse
    {
        $this->notificationService->markAsRead($notification, auth()->user());

        return back()->with('status', 'Notification marked as read.');
    }

    public function markAllAsRead(): RedirectResponse
    {
        $this->notificationService->markAllAsRead(auth()->user());

        return back()->with('status', 'All notifications marked as read.');
    }
}
