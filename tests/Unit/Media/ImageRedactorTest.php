<?php

namespace Tests\Unit\Media;

use App\Services\Media\ImageRedactor;
use InvalidArgumentException;
use Tests\TestCase;

class ImageRedactorTest extends TestCase
{
    public function test_it_returns_the_original_binary_when_no_boxes_are_given(): void
    {
        $binary = $this->halfSplitImage();

        $this->assertSame($binary, app(ImageRedactor::class)->redact($binary, [], 200, 100));
    }

    public function test_it_pixelates_the_marked_region(): void
    {
        $binary = $this->halfSplitImage();

        $redacted = app(ImageRedactor::class)->redact(
            $binary,
            [['x' => 0, 'y' => 0, 'width' => 200, 'height' => 100]],
            200,
            100,
        );

        $image = imagecreatefromstring($redacted);
        $this->assertNotFalse($image);

        $color = imagecolorat($image, 100, 50);
        $red = ($color >> 16) & 0xFF;

        $this->assertGreaterThan(0, $red);
        $this->assertLessThan(255, $red);

        imagedestroy($image);
    }

    public function test_it_rejects_invalid_binary_data(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(ImageRedactor::class)->redact('bukan gambar', [['x' => 0, 'y' => 0, 'width' => 10, 'height' => 10]], 100, 100);
    }

    private function halfSplitImage(): string
    {
        $image = imagecreatetruecolor(200, 100);
        $white = imagecolorallocate($image, 255, 255, 255);
        $black = imagecolorallocate($image, 0, 0, 0);
        imagefill($image, 0, 0, $white);
        imagefilledrectangle($image, 100, 0, 199, 99, $black);

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
