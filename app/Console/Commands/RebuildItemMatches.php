<?php

namespace App\Console\Commands;

use App\Jobs\FindSimilarItems;
use App\Models\Item;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('telufound:rematch')]
#[Description('Hitung ulang kandidat dari foto yang sudah dianalisis tanpa mengirim notifikasi.')]
class RebuildItemMatches extends Command
{
    public function handle(): int
    {
        $count = 0;
        $reports = Item::query()->select('id')->where(function ($query): void {
            $query->where(fn ($active) => $active->matchable()->whereHas('images'))
                ->orWhereHas('outgoingMatches');
        });

        foreach ($reports->lazyById(100) as $report) {
            FindSimilarItems::dispatch($report->id, false);
            $count++;
        }
        $this->info("Jumlah laporan yang dijadwalkan untuk pencocokan ulang: {$count}.");

        return self::SUCCESS;
    }
}
