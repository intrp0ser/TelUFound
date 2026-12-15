<?php

/** TelUFound - Procedural demo photographs used only by the local seeder. */

namespace Database\Seeders;

use RuntimeException;

/**
 * Draws flat-lay style object illustrations on a neutral desk background so the
 * demo dataset can ship without third-party photographs or network access.
 */
class DemoPhotoGenerator
{
    private const WIDTH = 1200;

    private const HEIGHT = 900;

    private const LAYER = 780;

    /** @var array<int, string> */
    private array $backdrops = ['#e9e2d7', '#dfe4dc', '#e4e7ea', '#efe4df', '#e7e3d9', '#dde4e6'];

    /** @var array<string, array{0: int, 1: int, 2: int}> */
    private array $colors = [
        'hitam' => [34, 32, 30],
        'putih' => [242, 239, 232],
        'abu-abu' => [148, 152, 156],
        'merah' => [163, 40, 54],
        'biru' => [47, 93, 138],
        'hijau' => [63, 107, 58],
        'kuning' => [212, 167, 44],
        'cokelat' => [122, 82, 48],
        'navy' => [39, 58, 87],
    ];

    public function make(string $category, ?string $color, int $variant = 0): string
    {
        $canvas = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        if ($canvas === false) {
            throw new RuntimeException('Kanvas gambar demo tidak dapat dibuat.');
        }

        imageantialias($canvas, true);
        $this->paintBackdrop($canvas, $variant);
        $this->paintSurface($canvas, $variant);
        $this->paintSoftShadow($canvas, $variant);

        $layer = $this->objectLayer($category, $this->palette($color), $variant);
        $angle = [-7, 4, -3, 6, 0, -5][$variant % 6];
        $rotated = imagerotate($layer, $angle, imagecolorallocatealpha($layer, 0, 0, 0, 127));

        if ($rotated !== false) {
            imagealphablending($rotated, true);
            imagesavealpha($rotated, true);
            imagecopy(
                $canvas,
                $rotated,
                (int) ((self::WIDTH - imagesx($rotated)) / 2),
                (int) (470 - (imagesy($rotated) / 2)),
                0,
                0,
                imagesx($rotated),
                imagesy($rotated),
            );
            imagedestroy($rotated);
        } else {
            imagecopy($canvas, $layer, 200, 120, 0, 0, imagesx($layer), imagesy($layer));
        }

        $this->paintGrain($canvas, $variant);

        $path = tempnam(sys_get_temp_dir(), 'telufound-demo-');
        if ($path === false) {
            throw new RuntimeException('Berkas gambar demo tidak dapat dibuat.');
        }

        imagejpeg($canvas, $path, 92);
        imagedestroy($canvas);
        imagedestroy($layer);

        return $path;
    }

    private function paintBackdrop(\GdImage $canvas, int $variant): void
    {
        $base = $this->hex($this->backdrops[$variant % count($this->backdrops)]);
        $top = $this->mix($base, [255, 255, 255], 0.45);
        $bottom = $this->mix($base, [80, 70, 60], 0.16);

        for ($y = 0; $y < self::HEIGHT; $y++) {
            $ratio = $y / self::HEIGHT;
            imagefilledrectangle($canvas, 0, $y, self::WIDTH, $y, $this->allocate($canvas, $this->mix($top, $bottom, $ratio)));
        }

        $bokeh = $this->allocateAlpha($canvas, 255, 255, 255, 92);
        imagefilledellipse($canvas, 950 + ($variant % 3) * 20, 130, 340, 340, $bokeh);
        imagefilledellipse($canvas, 1070, 300, 180, 180, $bokeh);
        imagefilledellipse($canvas, 150, 190, 220, 220, $this->allocateAlpha($canvas, 255, 255, 255, 105));
    }

    private function paintSurface(\GdImage $canvas, int $variant): void
    {
        $base = $this->mix($this->hex($this->backdrops[$variant % count($this->backdrops)]), [120, 102, 84], 0.18);
        $deep = $this->mix($base, [60, 50, 42], 0.3);

        for ($y = 500; $y < self::HEIGHT; $y++) {
            $ratio = ($y - 500) / (self::HEIGHT - 500);
            imagefilledrectangle($canvas, 0, $y, self::WIDTH, $y, $this->allocate($canvas, $this->mix($base, $deep, $ratio)));
        }

        $seam = $this->allocateAlpha($canvas, 255, 255, 255, 28);
        imagefilledrectangle($canvas, 0, 500, self::WIDTH, 503, $seam);

        $grain = $this->allocateAlpha($canvas, 70, 58, 46, 112);
        for ($line = 0; $line < 16; $line++) {
            $x = ($line * 83 + $variant * 37) % self::WIDTH;
            imagefilledrectangle($canvas, $x, 520 + ($line % 4) * 70, $x + 260, 522 + ($line % 4) * 70, $grain);
        }
    }

    private function paintSoftShadow(\GdImage $canvas, int $variant): void
    {
        $shadow = $this->allocateAlpha($canvas, 40, 32, 26, 92);
        imagefilledellipse($canvas, 600, 640 + ($variant % 3) * 3, 590, 100, $shadow);
        imagefilledellipse($canvas, 600, 650, 460, 64, $this->allocateAlpha($canvas, 30, 24, 20, 80));
    }

    private function paintGrain(\GdImage $canvas, int $variant): void
    {
        mt_srand(1000 + $variant);
        for ($index = 0; $index < 300; $index++) {
            $color = $this->allocateAlpha($canvas, 90, 80, 70, mt_rand(108, 124));
            $size = mt_rand(1, 3);
            imagefilledellipse($canvas, mt_rand(0, self::WIDTH), mt_rand(0, self::HEIGHT), $size, $size, $color);
        }
        mt_srand();
    }

    /** @param array{0: int, 1: int, 2: int} $palette */
    private function objectLayer(string $category, array $palette, int $variant): \GdImage
    {
        $layer = imagecreatetruecolor(self::LAYER, 660);
        if ($layer === false) {
            throw new RuntimeException('Lapisan objek demo tidak dapat dibuat.');
        }

        imagealphablending($layer, false);
        imagesavealpha($layer, true);
        imagefill($layer, 0, 0, imagecolorallocatealpha($layer, 0, 0, 0, 127));
        imagealphablending($layer, true);
        imageantialias($layer, true);

        match ($category) {
            'dompet_tas' => $this->drawWallet($layer, $palette, $variant),
            'kartu_identitas' => $this->drawIdentityCard($layer, $palette),
            'elektronik' => $this->drawElectronics($layer, $palette, $variant),
            'kunci' => $this->drawKeys($layer, $palette),
            'pakaian' => $this->drawClothing($layer, $palette),
            'buku_alat_tulis' => $this->drawBooks($layer, $palette, $variant),
            default => $this->drawTumbler($layer, $palette),
        };

        return $layer;
    }

    /** @param array{0: int, 1: int, 2: int} $palette */
    private function drawWallet(\GdImage $image, array $palette, int $variant): void
    {
        $dark = $this->allocate($image, $this->mix($palette, [0, 0, 0], 0.35));
        $light = $this->allocate($image, $this->mix($palette, [255, 255, 255], 0.22));
        $base = $this->allocate($image, $palette);

        $this->roundedRect($image, 190, 205, 610, 470, 42, $this->allocateAlpha($image, 20, 15, 10, 68));
        if ($variant % 2 === 0) {
            $this->roundedRect($image, 330, 140, 500, 225, 18, $this->allocate($image, [246, 243, 235]));
            $this->roundedRect($image, 305, 162, 528, 240, 18, $this->allocate($image, [232, 226, 214]));
            $this->roundedRect($image, 320, 180, 545, 255, 18, $this->allocate($image, [248, 245, 238]));
        }

        $this->roundedRect($image, 185, 200, 605, 465, 42, $base);
        $this->roundedRect($image, 185, 200, 605, 330, 42, $light);
        imagefilledrectangle($image, 185, 300, 605, 332, $light);

        imagesetthickness($image, 3);
        $stitch = $this->allocateAlpha($image, 255, 255, 255, 95);
        imagerectangle($image, 207, 224, 583, 441, $stitch);

        imagefilledellipse($image, 395, 398, 56, 56, $dark);
        imagefilledellipse($image, 395, 398, 26, 26, $this->allocate($image, $this->mix($palette, [255, 255, 255], 0.5)));

        $shine = $this->allocateAlpha($image, 255, 255, 255, 104);
        imagefilledellipse($image, 270, 255, 150, 54, $shine);

        $this->roundedRect($image, 210, 215, 580, 226, 6, $this->allocateAlpha($image, 255, 255, 255, 88));
    }

    /** @param array{0: int, 1: int, 2: int} $palette */
    private function drawIdentityCard(\GdImage $image, array $palette): void
    {
        $card = $this->allocate($image, [250, 248, 242]);
        $brand = $this->allocate($image, [142, 27, 48]);
        $ink = $this->allocate($image, $this->mix($palette, [40, 40, 45], 0.55));

        $this->roundedRect($image, 195, 215, 635, 465, 26, $this->allocateAlpha($image, 20, 20, 25, 72));
        $this->roundedRect($image, 185, 200, 625, 452, 26, $card);
        $this->roundedRect($image, 185, 200, 625, 285, 26, $brand);
        imagefilledrectangle($image, 185, 270, 625, 285, $brand);

        imagefilledellipse($image, 232, 242, 34, 34, $this->allocate($image, [250, 235, 238]));
        $this->roundedRect($image, 262, 232, 500, 245, 6, $this->allocateAlpha($image, 255, 255, 255, 60));
        $this->roundedRect($image, 262, 254, 420, 264, 5, $this->allocateAlpha($image, 255, 255, 255, 48));

        $this->roundedRect($image, 215, 308, 330, 425, 14, $this->allocate($image, [196, 204, 212]));
        imagefilledellipse($image, 272, 352, 54, 54, $this->allocate($image, [232, 224, 210]));
        imagefilledellipse($image, 272, 402, 84, 68, $this->allocate($image, [232, 224, 210]));

        $this->roundedRect($image, 355, 315, 590, 332, 8, $ink);
        $this->roundedRect($image, 355, 352, 545, 366, 7, $this->allocateAlpha($image, 60, 58, 56, 70));
        $this->roundedRect($image, 355, 385, 570, 399, 7, $this->allocateAlpha($image, 60, 58, 56, 90));
        $this->roundedRect($image, 355, 418, 500, 430, 6, $this->allocateAlpha($image, 60, 58, 56, 105));

        for ($bar = 0; $bar < 14; $bar++) {
            $width = $bar % 3 === 0 ? 5 : 2;
            imagefilledrectangle($image, 526 + $bar * 6, 340, 526 + $bar * 6 + $width, 420, $this->allocateAlpha($image, 40, 38, 36, 95));
        }
    }

    /** @param array{0: int, 1: int, 2: int} $palette */
    private function drawElectronics(\GdImage $image, array $palette, int $variant): void
    {
        match ($variant % 3) {
            1 => $this->drawEarbuds($image),
            2 => $this->drawCharger($image),
            default => $this->drawPhone($image, $palette),
        };
    }

    /** @param array{0: int, 1: int, 2: int} $palette */
    private function drawPhone(\GdImage $image, array $palette): void
    {
        $body = $this->allocate($image, $this->mix($palette, [20, 22, 26], 0.35));
        $this->roundedRect($image, 305, 90, 535, 570, 52, $this->allocateAlpha($image, 20, 20, 25, 70));
        $this->roundedRect($image, 295, 75, 525, 555, 52, $body);
        $this->roundedRect($image, 311, 93, 509, 537, 38, $this->allocate($image, [18, 24, 32]));

        $screenTop = $this->allocate($image, [48, 92, 126]);
        $screenBottom = $this->allocate($image, [118, 72, 90]);
        for ($y = 105; $y < 525; $y++) {
            $ratio = ($y - 105) / 420;
            imagefilledrectangle($image, 316, $y, 504, $y, $this->allocate($image, $this->mix([48, 92, 126], [118, 72, 90], $ratio)));
        }

        $glow = $this->allocateAlpha($image, 255, 255, 255, 108);
        imagesetthickness($image, 34);
        imageline($image, 335, 520, 472, 112, $glow);
        imagesetthickness($image, 10);
        imageline($image, 360, 512, 490, 120, $this->allocateAlpha($image, 255, 255, 255, 112));
        imagefilledellipse($image, 410, 114, 22, 22, $this->allocate($image, [10, 12, 16]));
        $this->roundedRect($image, 380, 525, 440, 531, 3, $this->allocateAlpha($image, 255, 255, 255, 95));

        imagesetthickness($image, 5);
        imagerectangle($image, 295, 75, 525, 555, $this->allocateAlpha($image, 255, 255, 255, 45));
    }

    private function drawEarbuds(\GdImage $image): void
    {
        $shell = $this->allocate($image, [243, 243, 240]);
        $this->roundedRect($image, 260, 240, 560, 450, 68, $this->allocateAlpha($image, 20, 20, 25, 65));
        $this->roundedRect($image, 245, 220, 545, 435, 68, $shell);
        $this->roundedRect($image, 245, 220, 545, 300, 60, $this->allocate($image, [252, 252, 250]));
        imagefilledrectangle($image, 245, 288, 545, 300, $this->allocate($image, [252, 252, 250]));

        $bud = $this->allocate($image, [228, 228, 224]);
        imagefilledellipse($image, 350, 352, 86, 86, $bud);
        imagefilledellipse($image, 440, 352, 86, 86, $bud);
        imagefilledellipse($image, 350, 352, 30, 30, $this->allocate($image, [80, 84, 86]));
        imagefilledellipse($image, 440, 352, 30, 30, $this->allocate($image, [80, 84, 86]));

        imagefilledellipse($image, 395, 396, 12, 12, $this->allocate($image, [88, 186, 118]));
        $this->roundedRect($image, 260, 238, 540, 250, 6, $this->allocateAlpha($image, 255, 255, 255, 80));
    }

    private function drawCharger(\GdImage $image): void
    {
        $shell = $this->allocate($image, [246, 244, 238]);
        $this->roundedRect($image, 290, 150, 470, 350, 30, $this->allocateAlpha($image, 20, 20, 25, 60));
        $this->roundedRect($image, 280, 135, 460, 335, 30, $shell);
        $this->roundedRect($image, 325, 90, 355, 150, 8, $this->allocate($image, [190, 192, 195]));
        $this->roundedRect($image, 385, 90, 415, 150, 8, $this->allocate($image, [190, 192, 195]));
        $this->roundedRect($image, 300, 165, 440, 177, 6, $this->allocateAlpha($image, 255, 255, 255, 70));

        imagesetthickness($image, 14);
        $cable = $this->allocate($image, [225, 222, 214]);
        imagearc($image, 500, 330, 220, 220, 90, 200, $cable);
        imagearc($image, 500, 470, 240, 240, 250, 330, $cable);
        imagefilledellipse($image, 625, 395, 22, 22, $this->allocate($image, [190, 192, 195]));
        imagefilledellipse($image, 355, 320, 14, 14, $this->allocate($image, [96, 196, 128]));
    }

    /** @param array{0: int, 1: int, 2: int} $palette */
    private function drawKeys(\GdImage $image, array $palette): void
    {
        $metal = $this->allocate($image, [178, 184, 190]);
        $metalLight = $this->allocate($image, [216, 220, 224]);
        $metalDark = $this->allocate($image, [138, 144, 150]);
        $dark = $this->allocate($image, $this->mix($palette, [0, 0, 0], 0.3));
        $transparent = imagecolorallocatealpha($image, 0, 0, 0, 127);

        imagefilledellipse($image, 230, 320, 164, 164, $metal);
        imagealphablending($image, false);
        imagefilledellipse($image, 230, 320, 92, 92, $transparent);
        imagealphablending($image, true);
        imagesetthickness($image, 4);
        imageellipse($image, 230, 320, 164, 164, $metalLight);

        foreach ([[0, 288, 560, 34], [1, 356, 600, 28]] as [$index, $y, $endX, $height]) {
            $this->roundedRect($image, 286, $y, $endX, $y + $height, (int) ($height / 2), $metal);
            imagefilledellipse($image, 286, $y + (int) ($height / 2), $height + 22, $height + 22, $metalLight);
            $this->roundedRect($image, $endX - 52, $y + $height, $endX - 36, $y + $height + 30, 4, $metal);
            $this->roundedRect($image, $endX - 86, $y + $height, $endX - 70, $y + $height + 22, 4, $metalDark);
        }

        $this->roundedRect($image, 405, 412, 575, 545, 24, $dark);
        $this->roundedRect($image, 395, 402, 565, 535, 24, $this->allocate($image, $palette));
        imagesetthickness($image, 4);
        imagerectangle($image, 413, 420, 547, 517, $this->allocateAlpha($image, 255, 255, 255, 55));
        imagealphablending($image, false);
        imagefilledellipse($image, 480, 468, 38, 38, $transparent);
        imagealphablending($image, true);
    }

    /** @param array{0: int, 1: int, 2: int} $palette */
    private function drawClothing(\GdImage $image, array $palette): void
    {
        $base = $this->allocate($image, $palette);
        $shade = $this->allocate($image, $this->mix($palette, [0, 0, 0], 0.24));
        $light = $this->allocate($image, $this->mix($palette, [255, 255, 255], 0.24));
        $edge = $this->allocate($image, $this->mix($palette, [0, 0, 0], 0.4));

        $this->roundedRect($image, 165, 250, 285, 470, 28, $base);
        $this->roundedRect($image, 600, 250, 720, 470, 28, $base);
        $this->roundedRect($image, 175, 442, 275, 470, 12, $light);
        $this->roundedRect($image, 610, 442, 710, 470, 12, $light);

        $this->roundedRect($image, 235, 195, 650, 525, 36, $base);
        $this->roundedRect($image, 250, 205, 635, 300, 28, $light);
        imagefilledrectangle($image, 250, 270, 635, 305, $light);

        imagefilledellipse($image, 442, 215, 220, 100, $shade);
        imagefilledellipse($image, 442, 222, 168, 62, $this->allocate($image, $this->mix($palette, [0, 0, 0], 0.12)));

        imagesetthickness($image, 7);
        imageline($image, 385, 225, 442, 300, $edge);
        imageline($image, 500, 225, 442, 300, $edge);
        imageline($image, 442, 300, 442, 515, $shade);
        $this->roundedRect($image, 434, 455, 450, 495, 4, $this->allocate($image, [206, 208, 210]));

        imagesetthickness($image, 5);
        imageline($image, 295, 415, 395, 415, $this->allocate($image, $this->mix($palette, [0, 0, 0], 0.32)));
        imageline($image, 490, 415, 590, 415, $this->allocate($image, $this->mix($palette, [0, 0, 0], 0.32)));

        imagesetthickness($image, 3);
        $stitch = $this->allocateAlpha($image, 255, 255, 255, 90);
        imageline($image, 258, 320, 258, 505, $stitch);
        imageline($image, 628, 320, 628, 505, $stitch);
        imageline($image, 260, 508, 625, 508, $stitch);
    }

    /** @param array{0: int, 1: int, 2: int} $palette */
    private function drawBooks(\GdImage $image, array $palette, int $variant): void
    {
        $covers = [
            $this->allocate($image, $this->mix($palette, [142, 27, 48], 0.45)),
            $this->allocate($image, [52, 66, 92]),
            $this->allocate($image, $this->mix($palette, [0, 0, 0], 0.25)),
        ];
        $page = $this->allocate($image, [242, 238, 228]);
        $pageLine = $this->allocateAlpha($image, 120, 112, 100, 84);
        $label = $this->allocateAlpha($image, 255, 255, 255, 80);

        $this->roundedRect($image, 185, 480, 650, 570, 18, $this->allocateAlpha($image, 20, 20, 25, 55));

        foreach ([[415, 505, 210, 630], [330, 420, 190, 610], [235, 340, 230, 650]] as $index => [$top, $bottom, $left, $right]) {
            $cover = $covers[$index];
            $this->roundedRect($image, $left, $top, $right, $bottom, 14, $cover);
            $this->roundedRect($image, $right - 118, $top + 10, $right - 8, $bottom - 10, 8, $page);

            for ($line = 1; $line <= 4; $line++) {
                $y = $top + 10 + (int) ((($bottom - $top - 20) / 5) * $line);
                imageline($image, $right - 112, $y, $right - 16, $y, $pageLine);
            }

            $this->roundedRect($image, $left + 26, $top + 20, $left + 150, $top + (int) (($bottom - $top) / 2) + 4, 6, $label);
            $this->roundedRect($image, $left + 26, $top + (int) (($bottom - $top) / 2) + 16, $left + 116, $top + (int) (($bottom - $top) / 2) + 24, 3, $this->allocateAlpha($image, 30, 28, 26, 90));
        }

        for ($ring = 0; $ring < 9; $ring++) {
            imagefilledellipse($image, 247, 258 + $ring * 9, 16, 16, $this->allocate($image, [188, 192, 196]));
            imagefilledellipse($image, 247, 258 + $ring * 9, 7, 7, $this->allocate($image, [84, 88, 92]));
        }

        if ($variant % 2 === 0) {
            imagesetthickness($image, 9);
            imageline($image, 690, 210, 690, 540, $this->allocate($image, [58, 66, 82]));
            imagefilledellipse($image, 690, 545, 22, 22, $this->allocate($image, [48, 54, 68]));
            $this->roundedRect($image, 676, 190, 704, 226, 5, $this->allocate($image, [142, 27, 48]));
        }
    }

    /** @param array{0: int, 1: int, 2: int} $palette */
    private function drawTumbler(\GdImage $image, array $palette): void
    {
        $base = $this->allocate($image, $palette);
        $light = $this->allocate($image, $this->mix($palette, [255, 255, 255], 0.3));
        $dark = $this->allocate($image, $this->mix($palette, [0, 0, 0], 0.3));

        $this->roundedRect($image, 315, 175, 505, 540, 46, $this->allocateAlpha($image, 20, 20, 25, 60));
        $this->roundedRect($image, 305, 160, 495, 525, 46, $base);
        $this->roundedRect($image, 310, 230, 490, 515, 40, $light);
        $this->roundedRect($image, 335, 180, 465, 515, 36, $base);
        $this->roundedRect($image, 290, 120, 510, 205, 26, $dark);
        $this->roundedRect($image, 315, 138, 485, 152, 6, $this->allocateAlpha($image, 255, 255, 255, 70));

        $this->roundedRect($image, 360, 330, 450, 420, 10, $this->allocate($image, [248, 246, 239]));
        $this->roundedRect($image, 380, 350, 430, 360, 4, $this->allocate($image, [142, 27, 48]));
        $this->roundedRect($image, 380, 372, 420, 378, 3, $this->allocate($image, [148, 152, 156]));
        $this->roundedRect($image, 380, 388, 428, 394, 3, $this->allocate($image, [148, 152, 156]));
        $this->roundedRect($image, 380, 404, 410, 410, 3, $this->allocate($image, [148, 152, 156]));

        $shine = $this->allocateAlpha($image, 255, 255, 255, 108);
        imagefilledellipse($image, 330, 300, 26, 170, $shine);
    }

    private function roundedRect(\GdImage $image, int $x1, int $y1, int $x2, int $y2, int $radius, int $color): void
    {
        $radius = min($radius, (int) (($x2 - $x1) / 2), (int) (($y2 - $y1) / 2));

        imagefilledrectangle($image, $x1 + $radius, $y1, $x2 - $radius, $y2, $color);
        imagefilledrectangle($image, $x1, $y1 + $radius, $x2, $y2 - $radius, $color);
        imagefilledellipse($image, $x1 + $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($image, $x2 - $radius, $y1 + $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($image, $x1 + $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
        imagefilledellipse($image, $x2 - $radius, $y2 - $radius, $radius * 2, $radius * 2, $color);
    }

    /** @return array{0: int, 1: int, 2: int} */
    private function palette(?string $color): array
    {
        $color = strtolower(trim((string) $color));

        foreach ($this->colors as $name => $rgb) {
            if ($color !== '' && str_contains($color, $name)) {
                return $rgb;
            }
        }

        return [94, 92, 88];
    }

    /** @return array{0: int, 1: int, 2: int} */
    private function hex(string $hex): array
    {
        return [
            (int) hexdec(substr($hex, 1, 2)),
            (int) hexdec(substr($hex, 3, 2)),
            (int) hexdec(substr($hex, 5, 2)),
        ];
    }

    /**
     * @param  array{0: int, 1: int, 2: int}  $from
     * @param  array{0: int, 1: int, 2: int}  $to
     * @return array{0: int, 1: int, 2: int}
     */
    private function mix(array $from, array $to, float $ratio): array
    {
        $ratio = max(0.0, min(1.0, $ratio));

        return [
            (int) round($from[0] + ($to[0] - $from[0]) * $ratio),
            (int) round($from[1] + ($to[1] - $from[1]) * $ratio),
            (int) round($from[2] + ($to[2] - $from[2]) * $ratio),
        ];
    }

    /** @param array{0: int, 1: int, 2: int} $rgb */
    private function allocate(\GdImage $image, array $rgb): int
    {
        $color = imagecolorallocate($image, $rgb[0], $rgb[1], $rgb[2]);

        return $color === false ? 0 : $color;
    }

    private function allocateAlpha(\GdImage $image, int $red, int $green, int $blue, int $alpha): int
    {
        $color = imagecolorallocatealpha($image, $red, $green, $blue, $alpha);

        return $color === false ? 0 : $color;
    }
}
