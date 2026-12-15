<?php

/** TelUFound - Administrator hide and deletion controls for reports. */

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\AdminModerationRequest;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ItemModerationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'q' => trim((string) $request->query('q')),
            'visibility' => (string) $request->query('visibility'),
            'type' => (string) $request->query('type'),
        ];

        $items = Item::query()
            ->with(['user', 'images'])
            ->when($filters['q'] !== '', fn ($query) => $query->where(fn ($search) => $search
                ->where('title', 'like', '%'.$filters['q'].'%')
                ->orWhere('location', 'like', '%'.$filters['q'].'%')
                ->orWhereHas('user', fn ($users) => $users->where('name', 'like', '%'.$filters['q'].'%'))))
            ->when($filters['visibility'] === 'tersembunyi', fn ($query) => $query->where('is_hidden', true))
            ->when($filters['visibility'] === 'tampil', fn ($query) => $query->where('is_hidden', false))
            ->when(in_array($filters['type'], ['hilang', 'temuan'], true), fn ($query) => $query->where('type', $filters['type']))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.items', [
            'items' => $items,
            'filters' => $filters,
            'totalItems' => Item::query()->count(),
            'hiddenItems' => Item::query()->where('is_hidden', true)->count(),
        ]);
    }

    public function update(AdminModerationRequest $request, Item $item): RedirectResponse
    {
        $item->update(['is_hidden' => $request->boolean('is_hidden')]);

        return back()->with('success', $item->is_hidden ? __('Laporan disembunyikan dari publik.') : __('Laporan dipublikasikan kembali.'));
    }

    public function destroy(AdminModerationRequest $request, Item $item): RedirectResponse
    {
        foreach ($item->images as $image) {
            Storage::disk('public')->delete([$image->public_path, $image->thumbnail_path]);
        }
        $item->delete();

        return redirect()->route('admin.items.index')->with('success', __('Laporan dan media terkait telah dihapus.'));
    }
}
