<?php

namespace Tests\Unit\Media;

use App\Services\Media\Watermarker;
use InvalidArgumentException;
use Tests\TestCase;

class WatermarkerTest extends TestCase
{
    public function test_it_draws_a_watermark_without_changing_the_dimensions(): void
    {
        $binary = $this->whiteImage(400, 300);

        $watermarked = app(Watermarker::class)->apply($binary);

        $this->assertNotSame($binary, $watermarked);

        $image = imagecreatefromstring($watermarked);
        $this->assertNotFalse($image);
        $this->assertSame(400, imagesx($image));
        $this->assertSame(300, imagesy($image));

        $found = false;
        for ($x = 200; $x < 400 && ! $found; $x++) {
            for ($y = 180; $y < 300; $y++) {
                $rgb = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                if ($rgb['red'] < 250 || $rgb['green'] < 250 || $rgb['blue'] < 250) {
                    $found = true;
                    break;
                }
            }
        }

        $this->assertTrue($found, 'Watermark pixels should be visible in the bottom right area.');
        imagedestroy($image);
    }

    public function test_it_rejects_invalid_binary_data(): void
    {
        $this->expectException(InvalidArgumentException::class);

        app(Watermarker::class)->apply('bukan gambar');
    }

    private function whiteImage(int $width, int $height): string
    {
        $image = imagecreatetruecolor($width, $height);
        $white = imagecolorallocate($image, 255, 255, 255);
        imagefill($image, 0, 0, $white);

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
