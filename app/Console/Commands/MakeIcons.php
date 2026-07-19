<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Generates every menu bar + app icon from code (GD, supersampled),
 * so the project has no binary asset dependencies.
 */
class MakeIcons extends Command
{
    protected $signature = 'app:make-icons';

    protected $description = 'Generate the menu bar tray icons and the application icon';

    /** Cloud silhouette on a 100×100 grid: [cx, cy, r] circles + connecting rect. */
    private const CIRCLES = [
        [28, 59, 18],
        [52, 47, 24],
        [76, 63, 14],
    ];

    private const RECT = [28, 59, 76, 77];

    public function handle(): int
    {
        if (! function_exists('imagecreatetruecolor')) {
            $this->error('The GD extension is required to generate icons.');

            return self::FAILURE;
        }

        $states = [
            'IconTemplate' => [0, 0, 0],        // macOS template image (auto dark/light)
            'icon-deploying' => [124, 92, 252], // violet
            'icon-failed' => [239, 68, 68],     // red
            'icon-success' => [16, 185, 129],   // green
        ];

        foreach ($states as $name => $color) {
            $this->writePng($this->renderCloud(22, $color), public_path($name.'.png'));
            $this->writePng($this->renderCloud(44, $color), public_path($name.'@2x.png'));
            $this->line('  <info>✓</info> '.$name.'.png (+@2x)');
        }

        $this->writePng($this->renderAppIcon(512), public_path('icon.png'));
        $this->line('  <info>✓</info> icon.png (512)');

        return self::SUCCESS;
    }

    /**
     * @param  positive-int  $size
     * @param  array{0: int<0, 255>, 1: int<0, 255>, 2: int<0, 255>}  $rgb
     */
    private function renderCloud(int $size, array $rgb): \GdImage
    {
        $scale = 16;
        $canvas = $this->transparentCanvas($size * $scale);

        $color = $this->allocate($canvas, $rgb[0], $rgb[1], $rgb[2]);
        $unit = ($size * $scale) / 100;

        $this->drawCloud($canvas, $color, $unit, 0, 0);

        return $this->downsample($canvas, $size);
    }

    /** @param  positive-int  $size */
    private function renderAppIcon(int $size): \GdImage
    {
        $scale = 2;
        $edge = $size * $scale;
        $canvas = $this->transparentCanvas($edge);

        // macOS-style rounded square, diagonal violet gradient.
        $radius = (int) round($edge * 0.225);
        $from = [109, 84, 246];
        $to = [59, 130, 246];

        for ($y = 0; $y < $edge; $y++) {
            for ($x = 0; $x < $edge; $x++) {
                if (! $this->insideRoundedSquare($x, $y, $edge, $radius)) {
                    continue;
                }

                $t = ($x + $y) / (2 * $edge);
                $color = $this->allocate(
                    $canvas,
                    $this->channel($from[0] + ($to[0] - $from[0]) * $t),
                    $this->channel($from[1] + ($to[1] - $from[1]) * $t),
                    $this->channel($from[2] + ($to[2] - $from[2]) * $t),
                );
                imagesetpixel($canvas, $x, $y, $color);
            }
        }

        // White cloud, centered, at 62% of the tile.
        $white = $this->allocate($canvas, 255, 255, 255);
        $unit = ($edge * 0.62) / 100;
        $offsetX = (int) round(($edge - 100 * $unit) / 2);
        $offsetY = (int) round(($edge - 100 * $unit) / 2 + $edge * 0.01);

        $this->drawCloud($canvas, $white, $unit, $offsetX, $offsetY);

        return $this->downsample($canvas, $size);
    }

    private function drawCloud(\GdImage $canvas, int $color, float $unit, int $offsetX, int $offsetY): void
    {
        foreach (self::CIRCLES as [$cx, $cy, $r]) {
            imagefilledellipse(
                $canvas,
                (int) round($offsetX + $cx * $unit),
                (int) round($offsetY + $cy * $unit),
                (int) round(2 * $r * $unit),
                (int) round(2 * $r * $unit),
                $color,
            );
        }

        [$x1, $y1, $x2, $y2] = self::RECT;

        imagefilledrectangle(
            $canvas,
            (int) round($offsetX + $x1 * $unit),
            (int) round($offsetY + $y1 * $unit),
            (int) round($offsetX + $x2 * $unit),
            (int) round($offsetY + $y2 * $unit),
            $color,
        );
    }

    /** @param  positive-int  $edge */
    private function transparentCanvas(int $edge): \GdImage
    {
        $canvas = imagecreatetruecolor($edge, $edge);
        imagesavealpha($canvas, true);
        imagealphablending($canvas, false);

        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);

        if ($transparent !== false) {
            imagefill($canvas, 0, 0, $transparent);
        }

        imagealphablending($canvas, true);

        return $canvas;
    }

    /** @return int<0, 255> */
    private function channel(float $value): int
    {
        $value = (int) round($value);

        if ($value < 0) {
            return 0;
        }

        return $value > 255 ? 255 : $value;
    }

    /**
     * @param  int<0, 255>  $red
     * @param  int<0, 255>  $green
     * @param  int<0, 255>  $blue
     */
    private function allocate(\GdImage $canvas, int $red, int $green, int $blue): int
    {
        $color = imagecolorallocate($canvas, $red, $green, $blue);

        if ($color === false) {
            throw new \RuntimeException('Could not allocate an image color.');
        }

        return $color;
    }

    /** @param  positive-int  $size */
    private function downsample(\GdImage $canvas, int $size): \GdImage
    {
        $target = $this->transparentCanvas($size);
        imagealphablending($target, false);

        imagecopyresampled(
            $target,
            $canvas,
            0,
            0,
            0,
            0,
            $size,
            $size,
            imagesx($canvas),
            imagesy($canvas),
        );

        return $target;
    }

    private function insideRoundedSquare(int $x, int $y, int $edge, int $radius): bool
    {
        $nearestX = max($radius, min($x, $edge - 1 - $radius));
        $nearestY = max($radius, min($y, $edge - 1 - $radius));

        return (($x - $nearestX) ** 2 + ($y - $nearestY) ** 2) <= $radius ** 2;
    }

    private function writePng(\GdImage $image, string $path): void
    {
        imagesavealpha($image, true);
        imagepng($image, $path, 9);
    }
}
