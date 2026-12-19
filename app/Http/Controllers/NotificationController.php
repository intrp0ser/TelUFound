<?php

/** TelUFound - In-app notification listing and read-state endpoints. */

namespace App\Http\Controllers;

use App\Models\Item;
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

        $data = $notification->data;
        if (($data['kind'] ?? null) === 'similar_item') {
            $candidate = Item::query()->matchable()->find($data['item_id'] ?? null);
            if ($candidate === null) {
                return redirect()->route('notifications.index')->with('error', __('Laporan ini sudah tidak aktif atau tidak tersedia.'));
            }

            return redirect()->route('items.show', $candidate);
        }

        return redirect($data['url'] ?? route('notifications.index'));
    }

    public function readAll(): RedirectResponse
    {
        request()->user()->unreadNotifications()->update(['read_at' => now()]);

        return back()->with('success', __('Semua notifikasi telah ditandai dibaca.'));
    }
}
