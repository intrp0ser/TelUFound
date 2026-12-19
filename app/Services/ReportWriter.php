<?php

namespace App\Services;

use App\Jobs\FindSimilarItems;
use App\Jobs\ProcessItemImages;
use App\Models\Item;
use App\Services\Media\ImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Throwable;

class ReportWriter
{
    public function __construct(private readonly ImageProcessor $processor) {}

    /**
     * @param  array<string, mixed>  $data
     * @param  array<int, UploadedFile>  $uploads
     */
    public function save(Item $item, array $data, array $uploads): Item
    {
        $photos = [];
        try {
            foreach ($uploads as $index => $upload) {
                $photos[] = $this->processor->process($upload, $data['redactions'][$index] ?? []);
            }

            [$saved, $ids] = DB::transaction(function () use ($item, $data, $photos): array {
                $report = $item->exists
                    ? Item::query()->lockForUpdate()->findOrFail($item->id)
                    : $item;

                if ($report->exists && $report->images()->count() + count($photos) > config('telufound.media.max_files')) {
                    throw ValidationException::withMessages(['images' => __('Setiap laporan maksimal memiliki tiga foto.')]);
                }

                $report->fill(Arr::except($data, ['type', 'images', 'redactions']));
                if (! $report->exists) {
                    $report->type = $data['type'];
                }
                if ($report->exists && $report->isDirty(['category', 'location', 'primary_color', 'occurred_at'])) {
                    $report->removeMatches();
                }
                $report->save();
                $ids = [];
                foreach ($photos as $photo) {
                    $ids[] = $report->images()->create($photo)->id;
                }

                return [$report, $ids];
            });
        } catch (Throwable $exception) {
            foreach ($photos as $photo) {
                Storage::disk('public')->delete([$photo['public_path'], $photo['thumbnail_path']]);
            }
            if ($exception instanceof InvalidArgumentException) {
                throw ValidationException::withMessages(['images' => $exception->getMessage()]);
            }
            throw $exception;
        }

        if ($ids !== []) {
            ProcessItemImages::dispatch($ids)->afterCommit();
        } else {
            FindSimilarItems::dispatch($saved->id)->afterCommit();
        }

        return $saved;
    }
}
