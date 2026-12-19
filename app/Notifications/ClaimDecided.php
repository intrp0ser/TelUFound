<?php

/** TelUFound - Database alert sent after a claim decision. */

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Notifications\Notification;

class ClaimDecided extends Notification
{
    public function __construct(
        public readonly Claim $claim,
        public readonly bool $accepted,
    ) {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'claim_decided',
            'title' => $this->accepted ? 'Klaim diterima' : 'Klaim ditolak',
            'message' => $this->accepted
                ? 'Klaim Anda untuk '.$this->claim->item->title.' diterima. Kontak penemu kini tersedia.'
                : 'Klaim Anda untuk '.$this->claim->item->title.' belum dapat diterima.',
            'url' => route('dashboard'),
            'claim_id' => $this->claim->id,
            'item_id' => $this->claim->item_id,
        ];
    }
}
