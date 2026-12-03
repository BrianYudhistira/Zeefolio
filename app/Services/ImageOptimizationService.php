<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ImageOptimizationService
{
    /**
     * Resize, compress, and store an uploaded image as an optimized WebP file.
     */
    public function storeOptimizedWebp(
        UploadedFile $file,
        string $directory,
        int $maxWidth = 1280,
        int $maxHeight = 1280,
        int $quality = 82,
        string $disk = 'public',
    ): string {
        $directory = trim($directory, '/');

        if (! function_exists('imagewebp') || ! function_exists('imagecreatefromstring')) {
            $fallback = $file->store($directory, $disk);
            if (! $fallback) {
                throw new \RuntimeException('Failed to store uploaded image.');
            }

            return $fallback;
        }

        $realPath = $file->getRealPath();
        $rawBytes = $realPath ? @file_get_contents($realPath) : false;

        if ($rawBytes === false) {
            $fallback = $file->store($directory, $disk);
            if (! $fallback) {
                throw new \RuntimeException('Failed to store uploaded image.');
            }

            return $fallback;
        }

        $source = @imagecreatefromstring($rawBytes);

        if (! $source) {
            $fallback = $file->store($directory, $disk);
            if (! $fallback) {
                throw new \RuntimeException('Failed to decode uploaded image.');
            }

            return $fallback;
        }

        try {
            $source = $this->applyExifOrientation($source, $realPath, $file->getMimeType());

            if (function_exists('imagepalettetotruecolor') && ! imageistruecolor($source)) {
                imagepalettetotruecolor($source);
            }

            imagealphablending($source, true);
            imagesavealpha($source, true);

            $origWidth = imagesx($source);
            $origHeight = imagesy($source);

            [$targetWidth, $targetHeight] = $this->calculateTargetDimensions(
                $origWidth,
                $origHeight,
                $maxWidth,
                $maxHeight
            );

            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);

            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefilledrectangle($canvas, 0, 0, $targetWidth, $targetHeight, $transparent);

            imagecopyresampled(
                $canvas,
                $source,
                0,
                0,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $origWidth,
                $origHeight
            );

            $webpBytes = $this->encodeWebp($canvas, $quality);
            imagedestroy($canvas);

            if ($webpBytes === null) {
                $fallback = $file->store($directory, $disk);
                if (! $fallback) {
                    throw new \RuntimeException('Failed to encode image as WebP.');
                }

                return $fallback;
            }

            $filename = Str::ulid()->toBase32() . '.webp';
            $path = $directory !== '' ? "{$directory}/{$filename}" : $filename;

            if (! Storage::disk($disk)->put($path, $webpBytes)) {
                throw new \RuntimeException('Failed to write optimized WebP image to storage.');
            }

            return $path;
        } finally {
            imagedestroy($source);
        }
    }

    /**
     * Calculate proportional target dimensions without upscaling.
     *
     * @return array{0: int, 1: int}
     */
    private function calculateTargetDimensions(int $width, int $height, int $maxWidth, int $maxHeight): array
    {
        if ($width <= 0 || $height <= 0) {
            return [1, 1];
        }

        $ratio = min($maxWidth / $width, $maxHeight / $height, 1.0);

        return [
            max(1, (int) round($width * $ratio)),
            max(1, (int) round($height * $ratio)),
        ];
    }

    /**
     * Encode a GD image to WebP bytes, stepping down quality if the result is still heavy.
     */
    private function encodeWebp(\GdImage $image, int $quality): ?string
    {
        $bytes = $this->renderWebpBytes($image, $quality);

        if ($bytes !== null && strlen($bytes) > 180 * 1024 && $quality > 72) {
            $smaller = $this->renderWebpBytes($image, 72);
            if ($smaller !== null && strlen($smaller) < strlen($bytes)) {
                return $smaller;
            }
        }

        return $bytes;
    }

    private function renderWebpBytes(\GdImage $image, int $quality): ?string
    {
        ob_start();
        $ok = imagewebp($image, null, $quality);
        $data = ob_get_clean();

        if (! $ok || $data === false || $data === '') {
            return null;
        }

        return $data;
    }

    /**
     * Auto-rotate JPEG images based on EXIF orientation so portrait uploads stay upright.
     */
    private function applyExifOrientation(\GdImage $image, string|false $realPath, ?string $mime): \GdImage
    {
        if (
            ! $realPath ||
            ! function_exists('exif_read_data') ||
            ! in_array($mime, ['image/jpeg', 'image/jpg'], true)
        ) {
            return $image;
        }

        $exif = @exif_read_data($realPath);
        $orientation = is_array($exif) ? ($exif['Orientation'] ?? null) : null;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => 0,
        };

        if ($angle === 0) {
            return $image;
        }

        $rotated = imagerotate($image, $angle, 0);
        if ($rotated instanceof \GdImage) {
            imagedestroy($image);

            return $rotated;
        }

        return $image;
    }
}
