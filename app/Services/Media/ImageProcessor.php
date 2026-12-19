<?php

/** TelUFound - Validates, normalizes, redacts, and stores uploaded report images. */

namespace App\Services\Media;

use finfo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Drivers\Gd\Driver;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;
use InvalidArgumentException;
use Throwable;

class ImageProcessor
{
    public function __construct(
        private readonly ImageRedactor $redactor,
        private readonly Watermarker $watermarker,
    ) {}

    /**
     * Store a sanitized redacted public image and its thumbnail.
     * Decoding and re-encoding deliberately remove EXIF metadata, including GPS tags.
     *
     * @param  array<int, array{x: float|int, y: float|int, width: float|int, height: float|int}>  $redactions
     * @return array{public_path: string, thumbnail_path: string, redactions: array<int, array{x: float|int, y: float|int, width: float|int, height: float|int}>, original_bytes: int, processed_bytes: int, width: int, height: int}
     */
    public function process(UploadedFile $upload, array $redactions = []): array
    {
        $this->assertSafeImage($upload);
        $imageInfo = getimagesize($upload->getRealPath());
        if ($imageInfo === false) {
            throw new InvalidArgumentException(__('Berkas gambar tidak valid.'));
        }

        $this->assertWithinPixelLimit((int) $imageInfo[0], (int) $imageInfo[1]);

        $manager = new ImageManager(new Driver);
        try {
            $image = $manager->read($upload->getRealPath());
        } catch (DecoderException $exception) {
            throw new InvalidArgumentException(__('Berkas gambar tidak valid.'), previous: $exception);
        }
        $sourceWidth = $image->width();
        $sourceHeight = $image->height();
        $image->scaleDown(
            width: (int) config('telufound.media.max_dimension'),
            height: (int) config('telufound.media.max_dimension'),
        );

        $quality = (int) config('telufound.media.quality');
        $sanitizedBinary = (string) $image->toWebp($quality, true);
        $publicBinary = $this->redactor->redact($sanitizedBinary, $redactions, $sourceWidth, $sourceHeight);
        $publicBinary = $this->watermarker->apply($publicBinary);

        $thumbnail = $manager->read($publicBinary);
        $thumbnail->scaleDown(
            width: (int) config('telufound.media.thumbnail_dimension'),
            height: (int) config('telufound.media.thumbnail_dimension'),
        );
        $thumbnailBinary = (string) $thumbnail->toWebp($quality, true);

        $uuid = (string) Str::uuid();
        $publicPath = "items/public/{$uuid}.webp";
        $thumbnailPath = "items/thumbnails/{$uuid}.webp";

        $disk = Storage::disk('public');
        try {
            if (! $disk->put($publicPath, $publicBinary) || ! $disk->put($thumbnailPath, $thumbnailBinary)) {
                throw new InvalidArgumentException(__('Foto gagal disimpan. Silakan coba lagi.'));
            }
        } catch (Throwable $exception) {
            $disk->delete([$publicPath, $thumbnailPath]);
            throw $exception;
        }

        return [
            'public_path' => $publicPath,
            'thumbnail_path' => $thumbnailPath,
            'redactions' => $redactions,
            'original_bytes' => (int) $upload->getSize(),
            'processed_bytes' => strlen($publicBinary),
            'width' => $image->width(),
            'height' => $image->height(),
        ];
    }

    private function assertSafeImage(UploadedFile $upload): void
    {
        if (! $upload->isValid()) {
            throw new InvalidArgumentException(__('Unggahan gambar tidak lengkap.'));
        }

        if ((int) $upload->getSize() > (int) config('telufound.media.max_bytes')) {
            throw new InvalidArgumentException(__('Ukuran setiap foto maksimal 5 MB.'));
        }

        $mime = (new finfo(FILEINFO_MIME_TYPE))->file($upload->getRealPath());
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new InvalidArgumentException(__('Foto harus JPEG, PNG, atau WebP berdasarkan isi berkasnya.'));
        }
    }

    private function assertWithinPixelLimit(int $width, int $height): void
    {
        $maxPixels = (int) config('telufound.media.max_source_pixels');

        if ($maxPixels > 0 && ($width * $height) > $maxPixels) {
            throw new InvalidArgumentException(__('Resolusi foto terlalu besar. Maksimal :megapixels megapiksel.', [
                'megapixels' => (int) round($maxPixels / 1_000_000),
            ]));
        }
    }
}
