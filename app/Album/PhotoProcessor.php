<?php

namespace App\Album;

use GdImage;
use RuntimeException;

/**
 * Re-encodes photos as JPEG: applies EXIF orientation, fits them inside a max edge
 * and drops every metadata block (GPS included) because GD never copies it.
 */
final class PhotoProcessor
{
    private const MAX_PIXELS = 80_000_000;

    public function normalize(string $source, string $destination, int $maxEdge): bool
    {
        $info = @getimagesize($source);

        if ($info === false || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > self::MAX_PIXELS) {
            return false;
        }

        $this->raiseMemoryLimit();

        $image = match ($info[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($source),
            IMAGETYPE_PNG => @imagecreatefrompng($source),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($source) : false,
            IMAGETYPE_GIF => @imagecreatefromgif($source),
            default => false,
        };

        if (! $image instanceof GdImage) {
            return false;
        }

        if ($info[2] === IMAGETYPE_JPEG) {
            $image = $this->applyOrientation($image, $source);
        }

        $image = $this->fit($image, $maxEdge);

        $tmp = $destination.'.tmp-'.bin2hex(random_bytes(4));
        imageinterlace($image, true);
        $written = imagejpeg($image, $tmp, 86);

        if (! $written || ! @rename($tmp, $destination)) {
            @unlink($tmp);

            throw new RuntimeException(sprintf('Album storage: cannot write %s (%s).', $destination, $written ? 'rename failed' : 'write failed'));
        }

        return true;
    }

    private function applyOrientation(GdImage $image, string $source): GdImage
    {
        $exif = @exif_read_data($source);
        $orientation = is_array($exif) ? (int) ($exif['Orientation'] ?? 1) : 1;

        $rotate = fn (GdImage $img, int $ccw): GdImage => imagerotate($img, $ccw, 0) ?: $img;

        switch ($orientation) {
            case 2: imageflip($image, IMG_FLIP_HORIZONTAL);

                return $image;
            case 3: return $rotate($image, 180);
            case 4: imageflip($image, IMG_FLIP_VERTICAL);

                return $image;
            case 5: $image = $rotate($image, 270);
                imageflip($image, IMG_FLIP_HORIZONTAL);

                return $image;
            case 6: return $rotate($image, 270);
            case 7: $image = $rotate($image, 270);
                imageflip($image, IMG_FLIP_VERTICAL);

                return $image;
            case 8: return $rotate($image, 90);
            default: return $image;
        }
    }

    private function fit(GdImage $image, int $maxEdge): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $maxEdge / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        // Always copy onto a fresh white canvas so transparent PNGs don't turn black.
        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagefill($canvas, 0, 0, imagecolorallocate($canvas, 255, 255, 255));
        imagecopyresampled($canvas, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        return $canvas;
    }

    private function raiseMemoryLimit(): void
    {
        $limit = ini_get('memory_limit');

        if ($limit !== '-1' && ini_parse_quantity($limit) < 512 * 1024 * 1024) {
            ini_set('memory_limit', '512M');
        }
    }
}
