<?php
/**
 * GD based image processing: down-scaling, thumbnails and format normalisation.
 *
 * Gracefully degrades when the GD extension is unavailable: files are stored
 * untouched and dimensions are read via getimagesize().
 *
 * @package NuraPortfolio\Services
 */

declare(strict_types=1);

namespace Services;

use RuntimeException;

final class ImageProcessor
{
    private bool $gd;

    public function __construct()
    {
        $this->gd = extension_loaded('gd') && function_exists('imagecreatetruecolor');
    }

    public function available(): bool
    {
        return $this->gd;
    }

    /**
     * Normalise an uploaded image: limit dimensions and re-encode as webp/jpeg when possible.
     *
     * @return array{width: int|null, height: int|null}
     */
    public function process(string $sourcePath, string $destinationPath, string $mime, ?int $maxWidth = null, ?int $quality = null): array
    {
        $maxWidth = $maxWidth ?? (int) config('uploads.max_width', 2400);
        $quality = $quality ?? (int) config('uploads.quality', 82);

        $info = @getimagesize($sourcePath);
        if ($info === false) {
            throw new RuntimeException('The uploaded file is not a readable image.');
        }
        [$width, $height, $type] = $info;

        if (!$this->gd || $width <= $maxWidth) {
            if ($sourcePath !== $destinationPath) {
                copy($sourcePath, $destinationPath);
            }
            return ['width' => $width, 'height' => $height];
        }

        $newWidth = $maxWidth;
        $newHeight = (int) round($height * ($maxWidth / $width));

        $image = $this->createFromFile($sourcePath, $type);
        if ($image === null) {
            if ($sourcePath !== $destinationPath) {
                copy($sourcePath, $destinationPath);
            }
            return ['width' => $width, 'height' => $height];
        }

        $resized = imagecreatetruecolor($newWidth, $newHeight);
        if (in_array($type, [IMAGETYPE_PNG, IMAGETYPE_GIF, IMAGETYPE_WEBP], true)) {
            imagealphablending($resized, false);
            imagesavealpha($resized, true);
            $transparent = imagecolorallocatealpha($resized, 255, 255, 255, 127);
            imagefilledrectangle($resized, 0, 0, $newWidth, $newHeight, $transparent);
        }
        imagecopyresampled($resized, $image, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        $this->save($resized, $destinationPath, $mime, $quality);
        imagedestroy($resized);
        imagedestroy($image);

        return ['width' => $newWidth, 'height' => $newHeight];
    }

    /** Create a cropped square thumbnail. */
    public function thumbnail(string $sourcePath, string $destinationPath, string $mime, int $size = 400): bool
    {
        if (!$this->gd) {
            return false;
        }
        $info = @getimagesize($sourcePath);
        if ($info === false) {
            return false;
        }
        [$width, $height, $type] = $info;
        $source = $this->createFromFile($sourcePath, $type);
        if ($source === null) {
            return false;
        }
        $side = min($width, $height);
        $srcX = (int) (($width - $side) / 2);
        $srcY = (int) (($height - $side) / 2);
        $thumb = imagecreatetruecolor($size, $size);
        imagealphablending($thumb, false);
        imagesavealpha($thumb, true);
        $transparent = imagecolorallocatealpha($thumb, 255, 255, 255, 127);
        imagefilledrectangle($thumb, 0, 0, $size, $size, $transparent);
        imagecopyresampled($thumb, $source, 0, 0, $srcX, $srcY, $size, $size, $side, $side);
        $ok = $this->save($thumb, $destinationPath, $mime, 80);
        imagedestroy($thumb);
        imagedestroy($source);
        return $ok;
    }

    private function createFromFile(string $path, int $type): ?\GdImage
    {
        $image = match ($type) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($path),
            IMAGETYPE_PNG  => @imagecreatefrompng($path),
            IMAGETYPE_GIF  => @imagecreatefromgif($path),
            IMAGETYPE_WEBP => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($path) : null,
            default => null,
        };
        return $image instanceof \GdImage ? $image : null;
    }

    private function save(\GdImage $image, string $path, string $mime, int $quality): bool
    {
        return match ($mime) {
            'image/png' => imagepng($image, $path, 8),
            'image/webp' => function_exists('imagewebp') ? imagewebp($image, $path, $quality) : imagejpeg($image, $path, $quality),
            'image/gif' => imagegif($image, $path),
            default => imagejpeg($image, $path, $quality),
        };
    }

    /** Detect image type from actual file content (never trust the client). */
    public function detectMime(string $path): string
    {
        $info = @getimagesize($path);
        if ($info !== false && isset($info['mime']) && is_string($info['mime'])) {
            return $info['mime'];
        }
        return 'application/octet-stream';
    }
}
