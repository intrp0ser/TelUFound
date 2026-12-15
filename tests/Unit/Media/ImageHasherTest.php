<?php

namespace Tests\Unit\Media;

use App\Services\Media\ImageHasher;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\WithoutErrorHandler;
use Tests\TestCase;

class ImageHasherTest extends TestCase
{
    private ImageHasher $hasher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->hasher = new ImageHasher;
    }

    public function test_it_builds_a_stable_sixteen_character_hash(): void
    {
        $binary = $this->gradientImage();

        $hash = $this->hasher->hash($binary);

        $this->assertSame(16, strlen($hash));
        $this->assertTrue(ctype_xdigit($hash));
        $this->assertSame($hash, $this->hasher->hash($binary));
        $this->assertSame(0, $this->hasher->distance($hash, $hash));
    }

    public function test_it_reports_a_hamming_distance_between_opposite_pictures(): void
    {
        $ascending = $this->hasher->hash($this->gradientImage(false));
        $descending = $this->hasher->hash($this->gradientImage(true));

        $distance = $this->hasher->distance($ascending, $descending);

        $this->assertGreaterThan(0, $distance);
        $this->assertLessThanOrEqual(64, $distance);
    }

    #[WithoutErrorHandler]
    public function test_it_rejects_binary_data_that_is_not_an_image(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->hasher->hash('bukan berkas gambar');
    }

    public function test_it_rejects_malformed_hash_values(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->hasher->distance('abc', '0123456789abcdef');
    }

    private function gradientImage(bool $descending = false): string
    {
        $image = imagecreatetruecolor(90, 80);

        for ($x = 0; $x < 90; $x++) {
            $value = (int) round(255 * $x / 89);
            if ($descending) {
                $value = 255 - $value;
            }

            $color = imagecolorallocate($image, $value, $value, $value);
            imageline($image, $x, 0, $x, 79, $color);
        }

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return (string) ob_get_clean();
    }
}
