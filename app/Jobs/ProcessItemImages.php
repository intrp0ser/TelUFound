<?php

namespace App\Jobs;

use App\Models\ItemImage;
use App\Services\Media\ColorHistogram;
use App\Services\Media\ImageHasher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class ProcessItemImages implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    /** @param int|list<int> $itemImageId Older queued jobs carry a single ID. */
    public function __construct(public readonly int|array $itemImageId) {}

    public function handle(ImageHasher $hasher, ColorHistogram $histogram): void
    {
        $images = ItemImage::query()->whereKey((array) $this->itemImageId)->get();
        $disk = Storage::disk('public');

        foreach ($images as $image) {
            if ($image->perceptual_hash !== null && $image->color_histogram !== null) {
                continue;
            }
            $binary = $disk->get($image->public_path);
            if ($binary === null) {
                throw new RuntimeException("Cannot read stored photo {$image->id}.");
            }
            $image->update([
                'perceptual_hash' => $hasher->hash($binary),
                'color_histogram' => $histogram->extract($binary),
            ]);
        }

        foreach ($images->pluck('item_id')->unique() as $itemId) {
            FindSimilarItems::dispatch($itemId)->afterCommit();
        }
    }
}
