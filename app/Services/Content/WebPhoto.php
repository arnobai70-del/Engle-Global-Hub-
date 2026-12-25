<?php

namespace App\Services\Content;

use GdImage;
use Illuminate\Support\Facades\Storage;

/**
 * Turns an uploaded photo into a WebP file for the website, with a smaller copy beside it
 * for phones. When the server cannot do that, the uploaded file is used as it is.
 */
class WebPhoto
{
    public const WIDTH = 1920;

    public const PHONE_WIDTH = 828;

    /** @return string the path to save: the WebP file, or the given path when it could not be made */
    public function prepare(string $path): string
    {
        $disk = Storage::disk('public');
        $image = $this->open($disk->path($path));
        if ($image === null) {
            return $path;
        }

        $name = preg_replace('/\.\w+$/', '', $path).'-web.webp';
        if (! $this->save($image, self::WIDTH, $disk->path($name))) {
            return $path;
        }
        $this->save($image, self::PHONE_WIDTH, $disk->path(PagePhotos::smallName($name)));
        $disk->delete($path);

        return $name;
    }

    private function open(string $file): ?GdImage
    {
        $size = @getimagesize($file);
        if ($size === false || ! function_exists('imagewebp') || ! $this->fitsInMemory($size[0] * $size[1])) {
            return null;
        }
        $image = match ($size[2]) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            default => false,
        };
        if ($image === false) {
            return null;
        }
        imagepalettetotruecolor($image);

        // Phones store a turned photo with a note; the copy has no note, so turn it for real.
        $turn = $size[2] === IMAGETYPE_JPEG && function_exists('exif_read_data') ? (@exif_read_data($file)['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => 270, 8 => 90][$turn] ?? 0;

        return $angle === 0 ? $image : (imagerotate($image, $angle, 0) ?: $image);
    }

    private function save(GdImage $image, int $width, string $file): bool
    {
        $copy = imagesx($image) > $width ? imagescale($image, $width) : $image;
        if ($copy === false) {
            return false;
        }
        imagesavealpha($copy, true);

        return @imagewebp($copy, $file, 74) && (int) @filesize($file) > 0;
    }

    private function fitsInMemory(int $pixels): bool
    {
        $limit = ini_parse_quantity((string) ini_get('memory_limit'));

        // GD needs about 5 bytes for each pixel, twice while a photo is turned.
        return $limit <= 0 || memory_get_usage() + $pixels * 10 + 32_000_000 < $limit;
    }
}
