<?php

/** TelUFound - Public discovery and owner report-management endpoints. */

namespace App\Http\Controllers;

use App\Enums\Category;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Http\Requests\ItemActionRequest;
use App\Http\Requests\SearchItemRequest;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Models\Item;
use App\Services\ReportWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ItemController extends Controller
{
    public function index(SearchItemRequest $request): View
    {
        $filters = $request->validated();

        $items = Item::query()
            ->visible()
            ->with('images')
            ->filter($filters)
            ->latestFirst($filters['sort'] ?? 'terbaru')
            ->paginate(12)
            ->withQueryString();

        return view('items.index', [
            'items' => $items,
            'filters' => $filters,
            'categories' => Category::cases(),
            'types' => ItemType::cases(),
            'statuses' => ItemStatus::cases(),
            'locationGroups' => config('telufound.location_groups'),
        ]);
    }

    public function create(Request $request): View
    {
        $type = ItemType::tryFrom((string) $request->query('type', ItemType::Lost->value)) ?? ItemType::Lost;
        $this->authorize('create', Item::class);

        return view('items.form', [
            'item' => new Item(['type' => $type]),
            'type' => $type,
            'categories' => Category::cases(),
            'locationGroups' => config('telufound.location_groups'),
        ]);
    }

    public function store(StoreItemRequest $request, ReportWriter $writer): RedirectResponse
    {
        $this->authorize('create', Item::class);
        $item = $writer->save(
            $request->user()->items()->make(),
            $request->validated(),
            $request->file('images', []),
        );

        return redirect()->route('items.show', $item)->with('success', __('Laporan berhasil dipublikasikan. Foto sedang dianalisis untuk mencari kandidat yang mirip.'));
    }

    public function show(Item $item): View
    {
        $viewer = auth()->user();
        if ($item->is_hidden && ($viewer === null || ($item->user_id !== $viewer->id && ! ($viewer->isAdmin() && $viewer->is_active)))) {
            abort(404);
        }

        $item->load(['images', 'user']);
        $matches = $item->is_hidden || ! $item->user->is_active || $item->status !== ItemStatus::Active
            ? collect()
            : $item->outgoingMatches()
                ->with('candidateItem.images')
                ->whereHas('candidateItem', fn ($query) => $query
                    ->matchable()
                    ->where('user_id', '!=', $item->user_id))
                ->orderByDesc('score')->orderBy('candidate_item_id')
                ->limit((int) config('telufound.matching.max_candidates'))
                ->get();

        return view('items.show', compact('item', 'matches'));
    }

    public function edit(Item $item): View
    {
        $this->authorize('update', $item);
        $item->load('images');

        return view('items.form', [
            'item' => $item,
            'type' => $item->type,
            'categories' => Category::cases(),
            'locationGroups' => config('telufound.location_groups'),
        ]);
    }

    public function update(UpdateItemRequest $request, Item $item, ReportWriter $writer): RedirectResponse
    {
        $this->authorize('update', $item);
        $writer->save($item, $request->validated(), $request->file('images', []));

        return redirect()->route('items.show', $item)->with('success', __('Laporan berhasil diperbarui.'));
    }

    public function action(ItemActionRequest $request, Item $item): RedirectResponse
    {
        $this->authorize('close', $item);
        $status = $request->validated('action') === 'selesai' ? ItemStatus::Completed : ItemStatus::Closed;
        $changed = DB::transaction(function () use ($item, $status): bool {
            $changed = Item::query()->whereKey($item->id)
                ->where('status', ItemStatus::Active->value)
                ->update(['status' => $status->value, 'closed_at' => now()]);
            if ($changed === 0) {
                return false;
            }
            $item->removeMatches();

            return true;
        });

        if (! $changed) {
            return redirect()->route('items.show', $item)->with('error', __('Status laporan sudah final dan tidak dapat diubah.'));
        }

        return redirect()->route('items.show', $item)->with('success', __('Status laporan berhasil diperbarui.'));
    }
}
