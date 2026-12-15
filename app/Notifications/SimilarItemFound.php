<?php

/** TelUFound - Database alert for a scored opposite-type report candidate. */

namespace App\Notifications;

use App\Models\Item;
use Illuminate\Notifications\Notification;

class SimilarItemFound extends Notification
{
    public function __construct(
        public readonly Item $source,
        public readonly Item $candidate,
        public readonly float $score,
    ) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'similar_item',
            'title' => __('Ada kandidat barang yang mirip'),
            'message' => __(':title memiliki kemiripan :score% dengan laporan Anda.', [
                'title' => $this->candidate->title,
                'score' => round($this->score * 100),
            ]),
            'candidate_title' => $this->candidate->title,
            'score_value' => round($this->score * 100),
            'url' => route('items.show', $this->candidate),
            'item_id' => $this->candidate->id,
            'score' => $this->score,
        ];
    }
}
