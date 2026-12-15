<?php

/** TelUFound - Dependency-free difference hash implementation. */

namespace App\Services\Media;

use InvalidArgumentException;

class ImageHasher
{
    /**
     * Generate a 64-bit dHash rendered as 16 hexadecimal characters.
     *
     * The 9x8 grayscale sample compares every pixel with its right neighbor,
     * making it resistant to file format changes and modest resizing.
     */
    public function hash(string $binaryImage): string
    {
        $source = @imagecreatefromstring($binaryImage);

        if ($source === false) {
            throw new InvalidArgumentException(__('Berkas tidak dapat didekode sebagai gambar.'));
        }

        $sample = imagecreatetruecolor(9, 8);
        imagecopyresampled($sample, $source, 0, 0, 0, 0, 9, 8, imagesx($source), imagesy($source));

        $bits = '';
        for ($y = 0; $y < 8; $y++) {
            for ($x = 0; $x < 8; $x++) {
                $left = $this->luminance(imagecolorat($sample, $x, $y));
                $right = $this->luminance(imagecolorat($sample, $x + 1, $y));
                $bits .= $left > $right ? '1' : '0';
            }
        }

        imagedestroy($sample);
        imagedestroy($source);

        $hash = '';
        foreach (str_split($bits, 4) as $nibble) {
            $hash .= dechex(bindec($nibble));
        }

        return $hash;
    }

    public function distance(string $left, string $right): int
    {
        if (strlen($left) !== 16 || strlen($right) !== 16 || ! ctype_xdigit($left.$right)) {
            throw new InvalidArgumentException(__('dHash harus terdiri dari 16 karakter heksadesimal.'));
        }

        $distance = 0;
        for ($index = 0; $index < 16; $index++) {
            $distance += substr_count(decbin(hexdec($left[$index]) ^ hexdec($right[$index])), '1');
        }

        return $distance;
    }

    private function luminance(int $color): float
    {
        $red = ($color >> 16) & 0xFF;
        $green = ($color >> 8) & 0xFF;
        $blue = $color & 0xFF;

        return (0.299 * $red) + (0.587 * $green) + (0.114 * $blue);
    }
}
