<?php

/** TelUFound - Derives visual descriptors outside the upload request. */

namespace App\Jobs;

use App\Models\ItemImage;
use App\Services\Media\ColorHistogram;
use App\Services\Media\ImageHasher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

class ProcessItemImages implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public readonly int $itemImageId)
    {
    }

    public function handle(ImageHasher $hasher, ColorHistogram $histogram): void
    {
        $itemImage = ItemImage::find($this->itemImageId);
        if ($itemImage === null || ! Storage::disk('public')->exists($itemImage->public_path)) {
            return;
        }

        $binary = Storage::disk('public')->get($itemImage->public_path);
        $itemImage->update([
            'perceptual_hash' => $hasher->hash($binary),
            'color_histogram' => $histogram->extract($binary),
        ]);

        FindSimilarItems::dispatch($itemImage->item_id)->afterCommit();
    }
}
