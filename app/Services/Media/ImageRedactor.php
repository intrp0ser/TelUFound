<?php

/** TelUFound - Applies strong server-side pixelation to user-marked regions. */

namespace App\Services\Media;

use InvalidArgumentException;

class ImageRedactor
{
    /**
     * Pixelate rectangles whose coordinates are expressed in the source image.
     *
     * @param  array<int, array{x: float|int, y: float|int, width: float|int, height: float|int}>  $boxes
     */
    public function redact(string $binaryImage, array $boxes, int $sourceWidth, int $sourceHeight): string
    {
        if ($boxes === []) {
            return $binaryImage;
        }

        $image = @imagecreatefromstring($binaryImage);
        if ($image === false) {
            throw new InvalidArgumentException(__('Gambar untuk sensor tidak dapat didekode.'));
        }

        $scaleX = imagesx($image) / max(1, $sourceWidth);
        $scaleY = imagesy($image) / max(1, $sourceHeight);

        foreach ($boxes as $box) {
            $x = max(0, (int) floor(((float) $box['x']) * $scaleX));
            $y = max(0, (int) floor(((float) $box['y']) * $scaleY));
            $width = min(imagesx($image) - $x, max(1, (int) ceil(((float) $box['x'] + (float) $box['width']) * $scaleX) - $x));
            $height = min(imagesy($image) - $y, max(1, (int) ceil(((float) $box['y'] + (float) $box['height']) * $scaleY) - $y));

            if ($width > 0 && $height > 0) {
                $this->pixelate($image, $x, $y, $width, $height);
            }
        }

        ob_start();
        imagewebp($image, null, (int) config('telufound.media.quality'));
        $result = (string) ob_get_clean();
        imagedestroy($image);

        return $result;
    }

    /** @param \GdImage $image */
    private function pixelate($image, int $x, int $y, int $width, int $height): void
    {
        $block = 14;
        $smallWidth = max(1, (int) ceil($width / $block));
        $smallHeight = max(1, (int) ceil($height / $block));
        $sample = imagecreatetruecolor($smallWidth, $smallHeight);

        imagecopyresampled($sample, $image, 0, 0, $x, $y, $smallWidth, $smallHeight, $width, $height);
        imagecopyresized($image, $sample, $x, $y, 0, 0, $width, $height, $smallWidth, $smallHeight);
        imagedestroy($sample);
    }
}
