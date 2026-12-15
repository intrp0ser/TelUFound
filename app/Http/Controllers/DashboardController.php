<?php

/** TelUFound - Authenticated user overview of reports and alerts. */

namespace App\Http\Controllers;

use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $user = request()->user();
        $items = $user->items()->with('images')->latest()->get();
        $notifications = $user->notifications()->latest()->limit(8)->get();

        return view('dashboard', compact('items', 'notifications'));
    }
}
