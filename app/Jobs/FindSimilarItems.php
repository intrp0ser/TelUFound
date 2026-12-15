<?php

/** TelUFound - Finds and persists top candidate reports using media heuristics. */

namespace App\Jobs;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\ItemMatch;
use App\Models\User;
use App\Notifications\SimilarItemFound;
use App\Services\Media\ImageMatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class FindSimilarItems implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 90;

    public function __construct(public readonly int $itemId) {}

    public function handle(ImageMatcher $matcher): void
    {
        $source = Item::query()->with(['images', 'user'])->find($this->itemId);
        if ($source === null || $source->is_hidden || $source->status !== ItemStatus::Active || $source->images->isEmpty()) {
            return;
        }

        $windowDays = (int) config('telufound.matching.date_window_days');
        $candidates = Item::query()
            ->visible()
            ->with(['images', 'user'])
            ->where('type', $source->type->opposite()->value)
            ->where('status', ItemStatus::Active->value)
            ->where('category', $source->category->value)
            ->where('location', $source->location)
            ->whereBetween('occurred_at', [
                $source->occurred_at->copy()->subDays($windowDays),
                $source->occurred_at->copy()->addDays($windowDays),
            ])
            ->limit((int) config('telufound.matching.max_scan', 200))
            ->get();

        $qualifying = $candidates
            ->map(fn (Item $candidate): array => ['item' => $candidate, 'signals' => $matcher->score($source, $candidate)])
            ->filter(fn (array $match): bool => $match['signals']['score'] >= (float) config('telufound.matching.threshold'))
            ->sortByDesc(fn (array $match): float => $match['signals']['score'])
            ->values();

        $matches = $qualifying
            ->take((int) config('telufound.matching.max_candidates'))
            ->values();

        $previousCandidateIds = ItemMatch::query()
            ->where('source_item_id', $source->id)
            ->pluck('candidate_item_id')
            ->all();

        $qualifyingCandidateIds = $qualifying
            ->map(fn (array $match): int => $match['item']->id)
            ->all();

        $notifications = [];

        DB::transaction(function () use ($source, $matches, $previousCandidateIds, $qualifyingCandidateIds, &$notifications): void {
            ItemMatch::query()->where('source_item_id', $source->id)->delete();

            foreach ($matches as $match) {
                $candidate = $match['item'];
                $signals = $match['signals'];

                ItemMatch::query()->create([
                    'source_item_id' => $source->id,
                    'candidate_item_id' => $candidate->id,
                    'score' => $signals['score'],
                    'algorithm_data' => $signals,
                ]);

                $reciprocal = ItemMatch::query()->updateOrCreate(
                    [
                        'source_item_id' => $candidate->id,
                        'candidate_item_id' => $source->id,
                    ],
                    [
                        'score' => $signals['score'],
                        'algorithm_data' => $signals,
                    ],
                );

                if ($reciprocal->wasRecentlyCreated && $candidate->user_id !== $source->user_id) {
                    $notifications[] = [$candidate->user, new SimilarItemFound($candidate, $source, $signals['score'])];
                }
            }

            $removedCandidateIds = array_diff($previousCandidateIds, $qualifyingCandidateIds);
            if ($removedCandidateIds !== []) {
                ItemMatch::query()
                    ->whereIn('source_item_id', $removedCandidateIds)
                    ->where('candidate_item_id', $source->id)
                    ->delete();
            }
        });

        foreach ($matches as $match) {
            if (
                ! in_array($match['item']->id, $previousCandidateIds, true)
                && $match['item']->user_id !== $source->user_id
            ) {
                $notifications[] = [$source->user, new SimilarItemFound($source, $match['item'], $match['signals']['score'])];
            }
        }

        foreach ($notifications as [$user, $notification]) {
            if ($this->shouldNotify($user, $notification->candidate)) {
                $user->notify($notification);
            }
        }
    }

    private function shouldNotify(User $user, Item $item): bool
    {
        $cutoff = now()->subDay();

        $alreadyNotified = DB::table('item_notification_dedup')
            ->where('user_id', $user->id)
            ->where('item_id', $item->id)
            ->where('notified_at', '>=', $cutoff)
            ->exists();

        if ($alreadyNotified) {
            return false;
        }

        DB::table('item_notification_dedup')->updateOrInsert(
            ['user_id' => $user->id, 'item_id' => $item->id],
            ['notified_at' => now()],
        );

        return true;
    }
}
