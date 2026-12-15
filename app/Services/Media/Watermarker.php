<?php

/** TelUFound - Adds a small semi-transparent identity watermark to public media. */

namespace App\Services\Media;

use InvalidArgumentException;

class Watermarker
{
    public function apply(string $binaryImage): string
    {
        $image = @imagecreatefromstring($binaryImage);
        if ($image === false) {
            throw new InvalidArgumentException(__('Gambar untuk watermark tidak dapat didekode.'));
        }

        imagealphablending($image, true);
        $color = imagecolorallocatealpha($image, 116, 0, 24, 62);
        $text = 'TelUFound';
        $font = config('telufound.media.watermark_font');
        $margin = 18;

        if (is_string($font) && is_file($font) && function_exists('imagettftext')) {
            $size = max(12, min(22, (int) floor(imagesx($image) / 28)));
            $box = imagettfbbox($size, 0, $font, $text);
            $textWidth = abs($box[2] - $box[0]);
            $x = max($margin, imagesx($image) - $textWidth - $margin);
            $y = max($size + $margin, imagesy($image) - $margin);
            imagettftext($image, $size, 0, $x, $y, $color, $font, $text);
        } else {
            $fontSize = 5;
            imagestring($image, $fontSize, max($margin, imagesx($image) - (imagefontwidth($fontSize) * strlen($text)) - $margin), max($margin, imagesy($image) - imagefontheight($fontSize) - $margin), $text, $color);
        }

        ob_start();
        imagewebp($image, null, (int) config('telufound.media.quality'));
        $watermarked = (string) ob_get_clean();
        imagedestroy($image);

        return $watermarked;
    }
}
