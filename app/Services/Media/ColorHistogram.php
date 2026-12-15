<?php

/** TelUFound - HSV color histogram extractor and similarity metric. */

namespace App\Services\Media;

use InvalidArgumentException;

class ColorHistogram
{
    private const HUE_BUCKETS = 8;

    private const SATURATION_BUCKETS = 3;

    private const VALUE_BUCKETS = 3;

    /**
     * Build and normalize a 72-bin HSV histogram from a compact pixel sample.
     *
     * @return array<int, float>
     */
    public function extract(string $binaryImage): array
    {
        $source = @imagecreatefromstring($binaryImage);

        if ($source === false) {
            throw new InvalidArgumentException(__('Berkas tidak dapat didekode sebagai gambar.'));
        }

        $sampleWidth = min(64, imagesx($source));
        $sampleHeight = min(64, imagesy($source));
        $sample = imagecreatetruecolor($sampleWidth, $sampleHeight);
        imagecopyresampled($sample, $source, 0, 0, 0, 0, $sampleWidth, $sampleHeight, imagesx($source), imagesy($source));

        $histogram = array_fill(0, self::HUE_BUCKETS * self::SATURATION_BUCKETS * self::VALUE_BUCKETS, 0.0);
        for ($y = 0; $y < $sampleHeight; $y++) {
            for ($x = 0; $x < $sampleWidth; $x++) {
                $color = imagecolorat($sample, $x, $y);
                [$hue, $saturation, $value] = $this->rgbToHsv(
                    ($color >> 16) & 0xFF,
                    ($color >> 8) & 0xFF,
                    $color & 0xFF,
                );

                $hueBin = min(self::HUE_BUCKETS - 1, (int) floor($hue * self::HUE_BUCKETS));
                $saturationBin = min(self::SATURATION_BUCKETS - 1, (int) floor($saturation * self::SATURATION_BUCKETS));
                $valueBin = min(self::VALUE_BUCKETS - 1, (int) floor($value * self::VALUE_BUCKETS));
                $histogram[($hueBin * self::SATURATION_BUCKETS * self::VALUE_BUCKETS) + ($saturationBin * self::VALUE_BUCKETS) + $valueBin]++;
            }
        }

        imagedestroy($sample);
        imagedestroy($source);

        $total = array_sum($histogram);

        return array_map(fn (float $count): float => $count / max(1, $total), $histogram);
    }

    /**
     * Compare two normalized histograms using one minus half L1 distance.
     *
     * @param  array<int, float|int>  $left
     * @param  array<int, float|int>  $right
     */
    public function similarity(array $left, array $right): float
    {
        $length = self::HUE_BUCKETS * self::SATURATION_BUCKETS * self::VALUE_BUCKETS;
        if (count($left) !== $length || count($right) !== $length) {
            throw new InvalidArgumentException(__('Histogram HSV harus memiliki 72 bin.'));
        }

        $distance = 0.0;
        for ($index = 0; $index < $length; $index++) {
            $distance += abs((float) $left[$index] - (float) $right[$index]);
        }

        return max(0.0, min(1.0, 1 - ($distance / 2)));
    }

    /** @return array{0: float, 1: float, 2: float} */
    private function rgbToHsv(int $red, int $green, int $blue): array
    {
        $r = $red / 255.0;
        $g = $green / 255.0;
        $b = $blue / 255.0;
        $max = max($r, $g, $b);
        $min = min($r, $g, $b);
        $delta = $max - $min;

        $hue = 0.0;
        if ($delta > 0) {
            $hue = match ($max) {
                $r => fmod((($g - $b) / $delta), 6.0),
                $g => (($b - $r) / $delta) + 2,
                default => (($r - $g) / $delta) + 4,
            } / 6;
            if ($hue < 0) {
                $hue += 1;
            }
        }

        return [$hue, $max === 0.0 ? 0.0 : $delta / $max, $max];
    }
}
