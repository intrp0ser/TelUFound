<?php

/** TelUFound - In-app notification listing and read-state endpoints. */

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\View\View;

class NotificationController extends Controller
{
    public function index(): View
    {
        return view('notifications.index', [
            'notifications' => request()->user()->notifications()->latest()->paginate(20),
        ]);
    }

    public function read(DatabaseNotification $notification): RedirectResponse
    {
        abort_unless($notification->notifiable_id === request()->user()->id && $notification->notifiable_type === request()->user()::class, 404);
        $notification->markAsRead();

        return redirect($notification->data['url'] ?? route('notifications.index'));
    }

    public function readAll(): RedirectResponse
    {
        request()->user()->unreadNotifications->markAsRead();

        return back()->with('success', __('Semua notifikasi telah ditandai dibaca.'));
    }
}
