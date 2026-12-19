<?php

/** TelUFound - Heuristic multi-signal scorer for opposite lost and found reports. */

namespace App\Services\Media;

use App\Models\Item;
use App\Models\ItemImage;

class ImageMatcher
{
    public function __construct(
        private readonly ImageHasher $hasher,
        private readonly ColorHistogram $histogram,
    ) {}

    /**
     * Calculate the documented weighted heuristic score and individual signals.
     *
     * @return array{score: float, hash: float, histogram: float, category: float, color: float, location: float, image_pair: float}
     */
    public function score(Item $source, Item $candidate): array
    {
        $best = ['hash' => 0.0, 'histogram' => 0.0, 'image_pair' => 0.0];
        $sourceImages = $source->images->filter($this->hasDescriptors(...));
        $candidateImages = $candidate->images->filter($this->hasDescriptors(...));
        foreach ($sourceImages as $sourceImage) {
            foreach ($candidateImages as $candidateImage) {
                $hashScore = 1 - ($this->hasher->distance($sourceImage->perceptual_hash, $candidateImage->perceptual_hash) / 64);
                $histogramScore = $this->histogram->similarity($sourceImage->color_histogram, $candidateImage->color_histogram);
                $pairScore = ($hashScore * 0.6) + ($histogramScore * 0.4);

                if ($pairScore > $best['image_pair']) {
                    $best = ['hash' => $hashScore, 'histogram' => $histogramScore, 'image_pair' => $pairScore];
                }
            }
        }

        $signals = [
            ...$best,
            'category' => $source->category === $candidate->category ? 1.0 : 0.0,
            'color' => $this->colorSimilarity($source->primary_color, $candidate->primary_color),
            'location' => $source->location === $candidate->location ? 1.0 : 0.0,
        ];
        $weights = config('telufound.matching.weights');
        $score = 0.0;
        foreach ($weights as $signal => $weight) {
            $score += $signals[$signal] * $weight;
        }

        return [...$signals, 'score' => round(max(0.0, min(1.0, $score)), 4)];
    }

    /** @param array<string, float> $signals */
    public function qualifies(array $signals): bool
    {
        return $signals['image_pair'] > 0
            && $signals['score'] >= config('telufound.matching.threshold')
            && ($signals['location'] === 1.0 || $signals['image_pair'] >= config('telufound.matching.cross_location_min_visual'));
    }

    private function hasDescriptors(ItemImage $image): bool
    {
        $hash = $image->perceptual_hash;
        $bins = $image->color_histogram;

        return is_string($hash) && strlen($hash) === 16 && ctype_xdigit($hash)
            && is_array($bins) && array_is_list($bins) && count($bins) === 72
            && array_filter($bins, fn ($bin): bool => ! is_numeric($bin) || $bin < 0 || $bin > 1) === [];
    }

    private function colorSimilarity(?string $left, ?string $right): float
    {
        $left = strtolower(trim((string) $left));
        $right = strtolower(trim((string) $right));
        if ($left === '' || $right === '') {
            return 0.0;
        }

        return $left === $right || str_contains($left, $right) || str_contains($right, $left) ? 1.0 : 0.0;
    }
}
