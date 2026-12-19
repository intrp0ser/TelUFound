<?php

/** TelUFound - Administrator hide and deletion controls for reports. */

namespace App\Http\Controllers\Admin;

use App\Enums\ItemStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\AdminModerationRequest;
use App\Jobs\FindSimilarItems;
use App\Models\Item;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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
        DB::transaction(function () use ($request, $item): void {
            $item->refreshForUpdate();
            $item->update(['is_hidden' => $request->boolean('is_hidden')]);
            if ($item->is_hidden) {
                $item->removeMatches();
            } elseif ($item->wasChanged('is_hidden') && $item->status === ItemStatus::Active) {
                FindSimilarItems::dispatch($item->id)->afterCommit();
            }
        });

        return back()->with('success', $item->is_hidden ? __('Laporan disembunyikan dari publik.') : __('Laporan dipublikasikan kembali.'));
    }

    public function destroy(AdminModerationRequest $request, Item $item): RedirectResponse
    {
        DB::transaction(function () use ($item): void {
            $item->refreshForUpdate();
            $paths = $item->images->flatMap(fn ($image) => [$image->public_path, $image->thumbnail_path])->all();
            $item->delete();
            DB::afterCommit(fn () => Storage::disk('public')->delete($paths));
        });

        return redirect()->route('admin.items.index')->with('success', __('Laporan dan media terkait telah dihapus.'));
    }
}
