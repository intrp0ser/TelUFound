<?php

namespace Tests\Unit\Media;

use App\Services\Media\ImageProcessor;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Tests\TestCase;

class ImageProcessorTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_it_stores_public_and_thumbnail_webp_variants_only(): void
    {
        $upload = UploadedFile::fake()->image('foto.jpg', 1600, 1200);

        $result = app(ImageProcessor::class)->process($upload);

        Storage::disk('public')->assertExists($result['public_path']);
        Storage::disk('public')->assertExists($result['thumbnail_path']);
        $this->assertArrayNotHasKey('private_path', $result);
        $this->assertSame([], Storage::disk('local')->allFiles());

        $this->assertMatchesRegularExpression('#^items/public/[0-9a-f-]{36}\.webp$#', $result['public_path']);

        $this->assertSame(1280, $result['width']);
        $this->assertSame(960, $result['height']);
        $this->assertSame($upload->getSize(), $result['original_bytes']);
        $this->assertSame(Storage::disk('public')->size($result['public_path']), $result['processed_bytes']);

        $public = imagecreatefromstring(Storage::disk('public')->get($result['public_path']));
        $thumbnail = imagecreatefromstring(Storage::disk('public')->get($result['thumbnail_path']));

        $this->assertNotFalse($public);
        $this->assertNotFalse($thumbnail);
        $this->assertSame(1280, imagesx($public));
        $this->assertSame(320, imagesx($thumbnail));

        imagedestroy($public);
        imagedestroy($thumbnail);
    }

    public function test_it_keeps_redaction_metadata_for_the_public_copy(): void
    {
        $boxes = [['x' => 10, 'y' => 20, 'width' => 100, 'height' => 50]];

        $result = app(ImageProcessor::class)->process(
            UploadedFile::fake()->image('ktm.jpg', 900, 600),
            $boxes,
        );

        $this->assertSame($boxes, $result['redactions']);
        Storage::disk('public')->assertExists($result['public_path']);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    public function test_it_rejects_files_whose_content_is_not_an_image(): void
    {
        $upload = UploadedFile::fake()->createWithContent('palsu.jpg', 'ini bukan gambar');

        $this->expectException(InvalidArgumentException::class);

        app(ImageProcessor::class)->process($upload);
    }

    public function test_it_rejects_files_larger_than_five_megabytes(): void
    {
        $upload = UploadedFile::fake()->create('besar.jpg', 6000, 'image/jpeg');

        $this->expectException(InvalidArgumentException::class);

        app(ImageProcessor::class)->process($upload);
    }

    public function test_it_rejects_images_above_the_source_pixel_limit(): void
    {
        config(['telufound.media.max_source_pixels' => 100]);

        $upload = UploadedFile::fake()->image('terlalu-besar.jpg', 20, 20);

        $this->expectException(InvalidArgumentException::class);

        app(ImageProcessor::class)->process($upload);
    }
}
