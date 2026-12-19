<?php

/** TelUFound - Database alert sent when a user submits a claim. */

namespace App\Notifications;

use App\Models\Claim;
use Illuminate\Notifications\Notification;

class ClaimReceived extends Notification
{
    public function __construct(public readonly Claim $claim)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'kind' => 'claim_received',
            'title' => 'Klaim baru diterima',
            'message' => $this->claim->claimant->name.' mengajukan klaim untuk '.$this->claim->item->title.'.',
            'url' => route('dashboard'),
            'claim_id' => $this->claim->id,
            'item_id' => $this->claim->item_id,
        ];
    }
}
