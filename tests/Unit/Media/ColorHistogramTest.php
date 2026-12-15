<?php

namespace Tests\Unit\Media;

use App\Services\Media\ColorHistogram;
use InvalidArgumentException;
use Tests\TestCase;

class ColorHistogramTest extends TestCase
{
    private ColorHistogram $histogram;

    protected function setUp(): void
    {
        parent::setUp();
        $this->histogram = new ColorHistogram;
    }

    public function test_it_builds_a_normalized_72_bin_hsv_histogram(): void
    {
        $histogram = $this->histogram->extract($this->solidImage(210, 20, 30));

        $this->assertCount(72, $histogram);
        $this->assertEqualsWithDelta(1.0, array_sum($histogram), 0.000001);
        $this->assertGreaterThan(0.95, max($histogram));
    }

    public function test_identical_pictures_score_one(): void
    {
        $left = $this->histogram->extract($this->solidImage(20, 80, 210));
        $right = $this->histogram->extract($this->solidImage(20, 80, 210));

        $this->assertEqualsWithDelta(1.0, $this->histogram->similarity($left, $right), 0.000001);
    }

    public function test_different_colors_score_lower_than_identical_colors(): void
    {
        $red = $this->histogram->extract($this->solidImage(210, 20, 30));
        $blue = $this->histogram->extract($this->solidImage(20, 80, 210));

        $this->assertLessThan(0.5, $this->histogram->similarity($red, $blue));
    }

    public function test_it_rejects_histograms_with_the_wrong_number_of_bins(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->histogram->similarity([0.5, 0.5], array_fill(0, 72, 1 / 72));
    }

    public function test_it_handles_pure_black_pixels_without_dividing_by_zero(): void
    {
        $histogram = $this->histogram->extract($this->solidImage(0, 0, 0));

        $this->assertCount(72, $histogram);
        $this->assertEqualsWithDelta(1.0, $histogram[0], 0.000001);
    }

    private function solidImage(int $red, int $green, int $blue): string
    {
        $image = imagecreatetruecolor(32, 32);
        $color = imagecolorallocate($image, $red, $green, $blue);
        imagefill($image, 0, 0, $color);

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
