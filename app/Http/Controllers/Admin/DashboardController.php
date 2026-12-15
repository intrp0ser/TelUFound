<?php

/** TelUFound - Administrator moderation and media statistics overview. */

namespace App\Http\Controllers\Admin;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Models\Item;
use App\Models\ItemImage;
use App\Models\Report;
use App\Models\User;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $totalItems = Item::query()->count();
        $completedItems = Item::query()->where('status', ItemStatus::Completed->value)->count();
        $byCategory = Item::query()->select('category')->selectRaw('COUNT(*) as total')->groupBy('category')->orderByDesc('total')->get();
        $byLocation = Item::query()->select('location')->selectRaw('COUNT(*) as total')->groupBy('location')->orderByDesc('total')->limit(8)->get();
        $media = [
            'original_bytes' => (int) ItemImage::query()->sum('original_bytes'),
            'processed_bytes' => (int) ItemImage::query()->sum('processed_bytes'),
            'count' => ItemImage::query()->count(),
        ];

        return view('admin.dashboard', [
            'totalItems' => $totalItems,
            'totalUsers' => User::query()->count(),
            'openReports' => Report::query()->where('status', 'terbuka')->count(),
            'hiddenItems' => Item::query()->where('is_hidden', true)->count(),
            'completionRate' => $totalItems === 0 ? 0 : (int) round(($completedItems / $totalItems) * 100),
            'byCategory' => $byCategory,
            'byLocation' => $byLocation,
            'media' => $media,
            'recentItems' => Item::query()->with(['user', 'images'])->latest()->take(5)->get(),
            'recentReports' => Report::query()->with(['reporter', 'item'])->where('status', 'terbuka')->latest()->take(4)->get(),
        ]);
    }
}
