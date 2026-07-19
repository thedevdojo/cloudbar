<?php

namespace App\Support;

/**
 * Renders menu bar "pill" icons at runtime — a colored rounded bar with
 * the cloud glyph and a short status message (e.g. "Deploying"), per
 * the mockups. Generated files are content-addressed and cached.
 */
class TrayIconFactory
{
    /** Final menu bar icon height in points. */
    private const HEIGHT = 22;

    /** Supersampling factor for smooth edges. */
    private const SCALE = 8;

    /** @var array<string, array{0: int, 1: int, 2: int}> */
    private const COLORS = [
        Tray::STATE_DEPLOYING => [124, 92, 252],
        Tray::STATE_FAILED => [239, 68, 68],
        Tray::STATE_SUCCESS => [16, 185, 129],
    ];

    private const FONTS = [
        '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
        '/System/Library/Fonts/Supplemental/Arial.ttf',
        '/System/Library/Fonts/Geneva.ttf',
    ];

    /** Cloud silhouette on a 100×100 grid (matches MakeIcons). */
    private const CIRCLES = [
        [28, 59, 18],
        [52, 47, 24],
        [76, 63, 14],
    ];

    private const RECT = [28, 59, 76, 77];

    /**
     * Path to the icon for a tray state. Pill states get a generated
     * pill with text; idle gets the monochrome template cloud.
     */
    public static function pathFor(string $state, ?string $label): string
    {
        if ($state === Tray::STATE_IDLE || $label === null || $label === '') {
            return public_path('IconTemplate.png');
        }

        $font = self::font();

        if ($font === null || ! function_exists('imagettftext')) {
            return Tray::iconPath($state);
        }

        $base = storage_path('app/tray/pill-'.md5($state.'|'.$label).'.png');

        if (! is_file($base)) {
            try {
                self::render($state, $label, $font, $base);
            } catch (\Throwable) {
                return Tray::iconPath($state);
            }
        }

        return $base;
    }

    private static function render(string $state, string $label, string $font, string $basePath): void
    {
        $directory = dirname($basePath);

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $rgb = self::COLORS[$state] ?? self::COLORS[Tray::STATE_DEPLOYING];
        $scale = self::SCALE;

        // Geometry in 1x points, scaled up for rendering.
        $pillTop = 3 * $scale;
        $pillBottom = 19 * $scale;
        $pillHeight = $pillBottom - $pillTop;
        $radius = intdiv($pillHeight, 2);
        $fontPoints = 10.5 * $scale * 0.75;

        $bbox = imagettfbbox($fontPoints, 0, $font, $label);

        if ($bbox === false) {
            throw new \RuntimeException('Could not measure pill label.');
        }

        $textWidth = (int) abs($bbox[2] - $bbox[0]);

        $padLeft = 7 * $scale;
        $cloudWidth = 13 * $scale;
        $gap = 5 * $scale;
        $padRight = 9 * $scale;

        $width = max(1, $padLeft + $cloudWidth + $gap + $textWidth + $padRight);
        $height = self::HEIGHT * $scale;

        $canvas = imagecreatetruecolor($width, $height);
        imagesavealpha($canvas, true);
        imagealphablending($canvas, false);

        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);

        if ($transparent !== false) {
            imagefill($canvas, 0, 0, $transparent);
        }

        imagealphablending($canvas, true);

        $fill = imagecolorallocate($canvas, $rgb[0], $rgb[1], $rgb[2]);
        $white = imagecolorallocate($canvas, 255, 255, 255);

        if ($fill === false || $white === false) {
            throw new \RuntimeException('Could not allocate pill colors.');
        }

        // Pill: center rect + rounded end caps.
        imagefilledrectangle($canvas, $radius, $pillTop, $width - $radius, $pillBottom, $fill);
        imagefilledellipse($canvas, $radius, $pillTop + $radius, $pillHeight, $pillHeight, $fill);
        imagefilledellipse($canvas, $width - $radius, $pillTop + $radius, $pillHeight, $pillHeight, $fill);

        // Cloud glyph, centered on the pill.
        $cloudUnit = $cloudWidth / 100;
        $cloudOffsetY = (int) round($pillTop + ($pillHeight - 54 * $cloudUnit) / 2 - 23 * $cloudUnit);

        foreach (self::CIRCLES as [$cx, $cy, $r]) {
            imagefilledellipse(
                $canvas,
                (int) round($padLeft + $cx * $cloudUnit),
                (int) round($cloudOffsetY + $cy * $cloudUnit),
                (int) round(2 * $r * $cloudUnit),
                (int) round(2 * $r * $cloudUnit),
                $white,
            );
        }

        [$x1, $y1, $x2, $y2] = self::RECT;

        imagefilledrectangle(
            $canvas,
            (int) round($padLeft + $x1 * $cloudUnit),
            (int) round($cloudOffsetY + $y1 * $cloudUnit),
            (int) round($padLeft + $x2 * $cloudUnit),
            (int) round($cloudOffsetY + $y2 * $cloudUnit),
            $white,
        );

        // Label, vertically centered in the pill.
        $textHeight = (int) abs($bbox[7] - $bbox[1]);
        $baseline = (int) (round($pillTop + ($pillHeight + $textHeight) / 2) - abs($bbox[1]));

        imagettftext(
            $canvas,
            $fontPoints,
            0,
            $padLeft + $cloudWidth + $gap,
            $baseline,
            $white,
            $font,
            $label,
        );

        self::writeScaled($canvas, (int) round($width / $scale) * 2, self::HEIGHT * 2, preg_replace('/\.png$/', '@2x.png', $basePath) ?? $basePath.'@2x.png');
        self::writeScaled($canvas, (int) round($width / $scale), self::HEIGHT, $basePath);

        imagedestroy($canvas);
    }

    private static function writeScaled(\GdImage $canvas, int $width, int $height, string $path): void
    {
        $target = imagecreatetruecolor(max(1, $width), max(1, $height));
        imagesavealpha($target, true);
        imagealphablending($target, false);

        $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);

        if ($transparent !== false) {
            imagefill($target, 0, 0, $transparent);
        }

        imagecopyresampled(
            $target,
            $canvas,
            0,
            0,
            0,
            0,
            max(1, $width),
            max(1, $height),
            imagesx($canvas),
            imagesy($canvas),
        );

        imagepng($target, $path, 9);
        imagedestroy($target);
    }

    private static function font(): ?string
    {
        foreach (self::FONTS as $font) {
            if (is_file($font)) {
                return $font;
            }
        }

        return null;
    }
}
