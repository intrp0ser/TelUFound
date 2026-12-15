<?php

/** TelUFound - Public discovery and owner report-management endpoints. */

namespace App\Http\Controllers;

use App\Enums\Category;
use App\Enums\ItemStatus;
use App\Enums\ItemType;
use App\Http\Requests\ItemActionRequest;
use App\Http\Requests\StoreItemRequest;
use App\Http\Requests\UpdateItemRequest;
use App\Jobs\FindSimilarItems;
use App\Jobs\ProcessItemImages;
use App\Models\Item;
use App\Models\ItemMatch;
use App\Services\Media\ImageProcessor;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use InvalidArgumentException;

class ItemController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string'],
            'location' => ['nullable', 'string'],
            'type' => ['nullable', 'string'],
            'status' => ['nullable', 'string'],
            'from' => ['nullable', 'date'],
            'until' => ['nullable', 'date'],
            'sort' => ['nullable', 'in:terbaru,terlama,judul'],
        ]);

        $items = Item::query()
            ->visible()
            ->with(['images', 'user'])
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

    public function store(StoreItemRequest $request, ImageProcessor $processor): RedirectResponse
    {
        $this->authorize('create', Item::class);
        $data = $request->validated();

        try {
            [$item, $imageIds] = DB::transaction(function () use ($request, $data, $processor): array {
                $item = Item::query()->create([
                    ...collect($data)->except(['images', 'redactions'])->all(),
                    'user_id' => $request->user()->id,
                ]);
                $imageIds = [];
                foreach ($request->file('images', []) as $index => $upload) {
                    $image = $item->images()->create($processor->process($upload, $data['redactions'][$index] ?? []));
                    $imageIds[] = $image->id;
                }

                return [$item, $imageIds];
            });
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['images' => $exception->getMessage()]);
        }

        foreach ($imageIds as $imageId) {
            ProcessItemImages::dispatch($imageId)->afterCommit();
        }

        return redirect()->route('items.show', $item)->with('success', __('Laporan berhasil dipublikasikan. Foto sedang dianalisis untuk mencari kandidat yang mirip.'));
    }

    public function show(Item $item): View
    {
        $viewer = auth()->user();
        if ($item->is_hidden && ($viewer === null || ($item->user_id !== $viewer->id && ! ($viewer->isAdmin() && $viewer->is_active)))) {
            abort(404);
        }

        $item->load(['images', 'user']);
        $matches = $item->outgoingMatches()
            ->with(['candidateItem.images', 'candidateItem.user'])
            ->whereHas('candidateItem', fn ($query) => $query
                ->where('is_hidden', false)
                ->where('status', ItemStatus::Active->value))
            ->orderByDesc('score')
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

    public function update(UpdateItemRequest $request, Item $item, ImageProcessor $processor): RedirectResponse
    {
        $this->authorize('update', $item);
        $data = $request->validated();

        try {
            $imageIds = DB::transaction(function () use ($request, $item, $data, $processor): array {
                $lockedItem = Item::query()->whereKey($item->getKey())->lockForUpdate()->firstOrFail();
                $lockedItem->update(collect($data)->except(['images', 'redactions', 'type'])->all());
                $imageIds = [];
                foreach ($request->file('images', []) as $index => $upload) {
                    if ($lockedItem->images()->count() >= (int) config('telufound.media.max_files')) {
                        throw ValidationException::withMessages(['images' => __('Setiap laporan maksimal memiliki tiga foto.')]);
                    }
                    $image = $lockedItem->images()->create($processor->process($upload, $data['redactions'][$index] ?? []));
                    $imageIds[] = $image->id;
                }

                return $imageIds;
            });
        } catch (InvalidArgumentException $exception) {
            throw ValidationException::withMessages(['images' => $exception->getMessage()]);
        }

        foreach ($imageIds as $imageId) {
            ProcessItemImages::dispatch($imageId)->afterCommit();
        }

        if ($imageIds === []) {
            FindSimilarItems::dispatch($item->id)->afterCommit();
        }

        return redirect()->route('items.show', $item)->with('success', __('Laporan berhasil diperbarui.'));
    }

    public function action(ItemActionRequest $request, Item $item): RedirectResponse
    {
        $this->authorize('close', $item);
        $status = $request->validated('action') === 'selesai' ? ItemStatus::Completed : ItemStatus::Closed;
        $item->update(['status' => $status, 'closed_at' => now()]);

        ItemMatch::query()
            ->where('source_item_id', $item->id)
            ->orWhere('candidate_item_id', $item->id)
            ->delete();

        return redirect()->route('items.show', $item)->with('success', __('Status laporan berhasil diperbarui.'));
    }
}
