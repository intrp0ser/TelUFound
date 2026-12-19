<?php

namespace App\Services\Media;

class RedactionCoverage
{
    /**
     * Sweep the vertical edges and merge Y intervals per strip, so overlaps count once.
     *
     * @param  array<int, array{x: numeric, y: numeric, width: numeric, height: numeric}>  $boxes
     */
    public function area(array $boxes, int $width, int $height): float
    {
        $edges = [];
        $rectangles = [];
        foreach ($boxes as $box) {
            $left = (float) $box['x'];
            $top = (float) $box['y'];
            $right = $left + (float) $box['width'];
            $bottom = $top + (float) $box['height'];
            if ($left < 0 || $top < 0 || $right > $width || $bottom > $height || $right <= $left || $bottom <= $top) {
                return 0.0;
            }
            $edges[] = $left;
            $edges[] = $right;
            $rectangles[] = [$top, $bottom, $left, $right];
        }

        sort($edges, SORT_NUMERIC);
        sort($rectangles);
        $area = 0.0;
        for ($i = 1; $i < count($edges); $i++) {
            $x = $edges[$i - 1];
            $span = $edges[$i] - $x;
            $coveredUntil = 0.0;
            foreach ($rectangles as [$top, $bottom, $left, $right]) {
                if ($x >= $left && $x < $right) {
                    $area += $span * max(0.0, $bottom - max($top, $coveredUntil));
                    $coveredUntil = max($coveredUntil, $bottom);
                }
            }
        }

        return $area;
    }
}
