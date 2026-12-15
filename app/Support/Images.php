<?php

namespace App\Support;

use GdImage;

/** Image helpers built on PHP's GD extension (no extra packages needed). */
class Images
{
    public static function check(): void
    {
        if (! extension_loaded('gd')) {
            throw new ToolException('The PHP "gd" extension is not enabled. Open php.ini, remove the ";" before extension=gd and restart the server.');
        }

        @ini_set('memory_limit', '1024M');
    }

    /** Read any supported image (JPG, PNG, WebP, GIF, BMP) as a true-colour image, upright. */
    public static function load(string $path): GdImage
    {
        self::check();

        $data = @file_get_contents($path);
        $image = $data === false ? false : @imagecreatefromstring($data);

        if (! $image) {
            throw new ToolException('One of the files is not a valid image, or its format is not supported.');
        }

        imagepalettetotruecolor($image);

        // Phone photos are often stored sideways with a "rotate me" flag; apply it.
        $rotated = match (self::orientation($path)) {
            3 => imagerotate($image, 180, 0),
            6 => imagerotate($image, -90, 0),
            8 => imagerotate($image, 90, 0),
            default => $image,
        };

        return $rotated ?: $image;
    }

    /** EXIF orientation of a JPEG (1 = normal). */
    public static function orientation(string $path): int
    {
        if (! function_exists('exif_read_data') || @file_get_contents($path, false, null, 0, 2) !== "\xFF\xD8") {
            return 1;
        }

        $exif = @exif_read_data($path);

        return (int) ($exif['Orientation'] ?? 1);
    }

    /** Put the image on a white background (JPG and BMP have no transparency). */
    public static function flatten(GdImage $image): GdImage
    {
        $w = imagesx($image);
        $h = imagesy($image);

        $out = imagecreatetruecolor($w, $h);
        imagefill($out, 0, 0, imagecolorallocate($out, 255, 255, 255));
        imagealphablending($out, true);
        imagecopy($out, $image, 0, 0, 0, 0, $w, $h);

        return $out;
    }

    /** High quality resize that keeps transparency. */
    public static function resize(GdImage $image, int $width, int $height): GdImage
    {
        $out = imagecreatetruecolor($width, $height);
        imagealphablending($out, false);
        imagesavealpha($out, true);
        imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
        imagecopyresampled($out, $image, 0, 0, 0, 0, $width, $height, imagesx($image), imagesy($image));

        return $out;
    }

    public static function jpegBytes(GdImage $flat, int $quality): string
    {
        ob_start();
        imagejpeg($flat, null, $quality);

        return (string) ob_get_clean();
    }

    public static function pngBytes(GdImage $image, bool $keepAlpha = false): string
    {
        imagealphablending($image, ! $keepAlpha);
        imagesavealpha($image, $keepAlpha);

        ob_start();
        imagepng($image, null, 6);

        return (string) ob_get_clean();
    }

    /** Encode to jpg, png, webp, gif or bmp. */
    public static function encode(GdImage $image, string $format, int $quality = 90): string
    {
        $format = strtolower($format);

        if ($format === 'webp' && ! function_exists('imagewebp')) {
            throw new ToolException('This PHP build has no WebP support.');
        }
        if (! in_array($format, ['jpg', 'jpeg', 'png', 'webp', 'gif', 'bmp'], true)) {
            throw new ToolException('Unsupported output format.');
        }

        return match ($format) {
            'jpg', 'jpeg' => self::jpegBytes(self::flatten($image), $quality),
            'png' => self::pngBytes($image, true),
            'webp' => self::webpBytes($image, $quality),
            'gif' => self::gifBytes($image),
            'bmp' => self::bmpBytes(self::flatten($image)),
        };
    }

    /**
     * Make a JPG that is no bigger than $limit bytes, keeping the best quality possible.
     * Lowers the quality first, then the pixel size if the quality alone is not enough.
     *
     * @return array{0: string, 1: int, 2: int, 3: int} [bytes, width, height, quality]
     */
    public static function jpegUnder(GdImage $flat, int $limit): array
    {
        $w0 = imagesx($flat);
        $h0 = imagesy($flat);
        $scale = 1.0;

        for ($i = 0; $i < 40; $i++) {
            $w = max(1, (int) round($w0 * $scale));
            $h = max(1, (int) round($h0 * $scale));
            $work = $scale < 1.0 ? self::resize($flat, $w, $h) : $flat;

            if ($hit = self::bestQuality($work, $limit)) {
                return [$hit[1], $w, $h, $hit[0]];
            }

            if (min($w, $h) <= 16) {
                break;
            }

            // Estimate how much smaller the picture has to be, with a little safety margin.
            $smallest = strlen(self::jpegBytes($work, self::MIN_QUALITY));
            $scale *= min(0.9, sqrt($limit / max(1, $smallest)) * 0.97);
        }

        throw new ToolException('The image cannot be made that small. Try a larger size limit.');
    }

    private const MIN_QUALITY = 35;

    /** @return array{0: int, 1: string}|null [quality, bytes] */
    private static function bestQuality(GdImage $flat, int $limit): ?array
    {
        $lo = self::MIN_QUALITY;
        $hi = 95;
        $best = null;

        while ($lo <= $hi) {
            $mid = intdiv($lo + $hi, 2);
            $data = self::jpegBytes($flat, $mid);

            if (strlen($data) <= $limit) {
                $best = [$mid, $data];
                $lo = $mid + 1;
            } else {
                $hi = $mid - 1;
            }
        }

        return $best;
    }

    private static function webpBytes(GdImage $image, int $quality): string
    {
        imagealphablending($image, false);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, $quality);

        return (string) ob_get_clean();
    }

    private static function gifBytes(GdImage $image): string
    {
        ob_start();
        imagegif($image);

        return (string) ob_get_clean();
    }

    private static function bmpBytes(GdImage $flat): string
    {
        ob_start();
        imagebmp($flat, null, false);

        return (string) ob_get_clean();
    }
}
