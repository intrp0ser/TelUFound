<?php

namespace App\Jobs;

use App\Enums\ItemStatus;
use App\Models\Item;
use App\Models\ItemMatch;
use App\Models\User;
use App\Notifications\SimilarItemFound;
use App\Services\Media\ImageMatcher;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class FindSimilarItems implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 75;

    public bool $sendNotifications = true;

    public function __construct(public readonly int $itemId, bool $sendNotifications = true)
    {
        $this->sendNotifications = $sendNotifications;
    }

    public function handle(ImageMatcher $matcher): void
    {
        DB::transaction(function () use ($matcher): void {
            $source = Item::query()->lockForUpdate()->find($this->itemId);
            if ($source === null) {
                return;
            }

            $source->load(['images', 'user']);
            if ($source->is_hidden || $source->status !== ItemStatus::Active || ! $source->user->is_active || $source->images->isEmpty()) {
                $source->removeMatches();

                return;
            }

            $ranked = $this->rankedCandidates($source, $matcher);
            $accepted = $this->selectPairs($source, $ranked);
            $this->syncPairs($source, $accepted);
        }, 3);
    }

    /** @return Collection<int, array{item: Item, signals: array<string, float>}> */
    private function rankedCandidates(Item $source, ImageMatcher $matcher): Collection
    {
        $window = (int) config('telufound.matching.date_window_days');
        $eligible = Item::query()->matchable()
            ->where('user_id', '!=', $source->user_id)
            ->where('type', $source->type->opposite()->value)
            ->where('category', $source->category->value)
            ->whereBetween('occurred_at', [
                $source->occurred_at->copy()->subDays($window),
                $source->occurred_at->copy()->addDays($window),
            ])
            ->whereHas('images', fn ($images) => $images->whereNotNull('perceptual_hash')->whereNotNull('color_histogram'));

        $ids = (clone $eligible)
            ->orderByRaw('CASE WHEN location = ? THEN 0 ELSE 1 END', [$source->location])
            ->orderByDesc('occurred_at')->orderBy('id')
            ->limit((int) config('telufound.matching.max_scan'))
            ->pluck('id');

        return $eligible->whereKey($ids->all())
            ->with(['images:id,item_id,perceptual_hash,color_histogram', 'user'])
            ->orderBy('id')->lockForUpdate()->get()
            ->map(fn (Item $item): array => ['item' => $item, 'signals' => $matcher->score($source, $item)])
            ->filter(fn (array $row): bool => $matcher->qualifies($row['signals']))
            ->sortByDesc(fn (array $row): float => $row['signals']['score']);
    }

    /**
     * A candidate also has a limited list. Equal scores prefer the lower report ID.
     *
     * @param  Collection<int, array{item: Item, signals: array<string, float>}>  $ranked
     * @return array<int, array{item: Item, signals: array<string, float>}>
     */
    private function selectPairs(Item $source, Collection $ranked): array
    {
        $limit = (int) config('telufound.matching.max_candidates');
        $others = ItemMatch::query()
            ->whereIn('source_item_id', $ranked->pluck('item.id'))
            ->where('candidate_item_id', '!=', $source->id)
            ->orderByDesc('score')->orderBy('candidate_item_id')
            ->lockForUpdate()->get()->groupBy('source_item_id');

        $accepted = [];
        foreach ($ranked as $row) {
            if (count($accepted) >= $limit) {
                break;
            }

            $id = $row['item']->id;
            $existing = $others->get($id, collect());
            $cutoff = $existing->get($limit - 1);
            $score = $row['signals']['score'];
            if ($cutoff && ($cutoff->score > $score || ($cutoff->score === $score && $cutoff->candidate_item_id < $source->id))) {
                continue;
            }

            foreach ($existing->slice($limit - 1) as $displaced) {
                ItemMatch::query()->whereKey($displaced->id)
                    ->orWhere(['source_item_id' => $displaced->candidate_item_id, 'candidate_item_id' => $id])
                    ->delete();
            }
            $accepted[$id] = $row;
        }

        return $accepted;
    }

    /** @param array<int, array{item: Item, signals: array<string, float>}> $accepted */
    private function syncPairs(Item $source, array $accepted): void
    {
        $previous = $source->outgoingMatches()->lockForUpdate()->pluck('candidate_item_id')->all();
        $ids = array_keys($accepted);
        $source->outgoingMatches()->whereNotIn('candidate_item_id', $ids)->delete();
        ItemMatch::query()->where('candidate_item_id', $source->id)->whereNotIn('source_item_id', $ids)->delete();

        $rows = [];
        foreach ($accepted as $row) {
            $candidate = $row['item'];
            $score = $row['signals']['score'];
            $data = json_encode($row['signals'], JSON_THROW_ON_ERROR);
            foreach ([[$source, $candidate], [$candidate, $source]] as [$from, $to]) {
                $rows[] = [
                    'source_item_id' => $from->id, 'candidate_item_id' => $to->id,
                    'score' => $score, 'algorithm_data' => $data,
                ];
                if ($this->sendNotifications && ! in_array($candidate->id, $previous, true)) {
                    $this->notifyOnce($from->user, new SimilarItemFound($from, $to, $score));
                }
            }
        }

        ItemMatch::query()->upsert($rows, ['source_item_id', 'candidate_item_id'], ['score', 'algorithm_data']);
    }

    private function notifyOnce(User $user, SimilarItemFound $notification): void
    {
        $key = ['user_id' => $user->id, 'item_id' => $notification->candidate->id];
        $now = now();
        $first = DB::table('item_notification_dedup')->insertOrIgnore([...$key, 'notified_at' => $now]);
        if ($first || DB::table('item_notification_dedup')->where($key)
            ->where('notified_at', '<=', $now->copy()->subDay())
            ->update(['notified_at' => $now])) {
            $user->notify($notification);
        }
    }
}
