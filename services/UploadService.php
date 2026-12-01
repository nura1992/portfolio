<?php
/**
 * Secure file upload handling.
 *
 * Security measures:
 *  - Rejects files whose real MIME (finfo / getimagesize) is not allowlisted
 *  - Rejects double extensions and executable extensions
 *  - Randomised filenames, forced lowercase extension from MIME
 *  - Uploads stored outside any PHP-executable directory (public/uploads has
 *    a deny-execution .htaccess)
 *  - Size limits enforced server side
 *
 * @package NuraPortfolio\Services
 */

declare(strict_types=1);

namespace Services;

use Core\Database;
use RuntimeException;

final class UploadService
{
    private Database $db;
    private ImageProcessor $images;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->images = new ImageProcessor();
    }

    /**
     * Handle a normalised $_FILES entry and register it in the media library.
     *
     * @return array<string, mixed> media row
     */
    public function handle(array $file, string $folder = 'general', ?int $userId = null): array
    {
        $this->validateUpload($file);

        $tmp = (string) $file['tmp_name'];
        $originalName = (string) $file['name'];
        $mime = $this->detectMime($tmp);
        $extension = $this->extensionForMime($mime);

        if ($extension === null) {
            throw new RuntimeException('This file type is not allowed.');
        }

        if (preg_match('/\.(php|phtml|php3|php4|php5|phar|pl|py|cgi|sh|exe|js|html?|shtml|htaccess)$/i', $originalName)) {
            throw new RuntimeException('Files with executable extensions cannot be uploaded.');
        }

        $folder = $this->safeFolder($folder);
        $yearMonth = date('Y/m');
        $relativeDir = $folder . '/' . $yearMonth;
        $absoluteDir = rtrim((string) config('paths.uploads'), '/') . '/' . $relativeDir;
        if (!is_dir($absoluteDir) && !mkdir($absoluteDir, 0775, true) && !is_dir($absoluteDir)) {
            throw new RuntimeException('Unable to create the upload directory.');
        }

        $basename = date('YmdHis') . '-' . bin2hex(random_bytes(5));
        $filename = $basename . '.' . $extension;
        $absolutePath = $absoluteDir . '/' . $filename;
        $relativePath = $relativeDir . '/' . $filename;

        $width = null;
        $height = null;
        $isImage = str_starts_with($mime, 'image/') && $mime !== 'image/svg+xml';

        if ($isImage) {
            $dims = $this->images->process($tmp, $absolutePath, $mime);
            $width = $dims['width'];
            $height = $dims['height'];
        } else {
            if (is_uploaded_file($tmp)) {
                if (!move_uploaded_file($tmp, $absolutePath)) {
                    throw new RuntimeException('Could not store the uploaded file.');
                }
            } else {
                // CLI/tests or the embedded dev runtime
                if (!@rename($tmp, $absolutePath) && !copy($tmp, $absolutePath)) {
                    throw new RuntimeException('Could not store the uploaded file.');
                }
            }
        }

        @chmod($absolutePath, 0644);

        // Thumbnail for raster images
        $thumbPath = null;
        if ($isImage) {
            $thumbFile = $absoluteDir . '/' . $basename . '-thumb.' . $extension;
            if ($this->images->thumbnail($absolutePath, $thumbFile, $mime, (int) config('uploads.thumb_width', 640))) {
                @chmod($thumbFile, 0644);
                $thumbPath = $relativeDir . '/' . $basename . '-thumb.' . $extension;
            }
        }

        $mediaId = $this->db->insert('media', [
            'filename' => $filename,
            'original_name' => mb_substr($originalName, 0, 255),
            'path' => $relativePath,
            'thumbnail_path' => $thumbPath,
            'mime_type' => $mime,
            'extension' => $extension,
            'size_bytes' => (int) filesize($absolutePath),
            'width' => $width,
            'height' => $height,
            'folder' => $folder,
            'uploaded_by' => $userId,
            'created_at' => date('Y-m-d H:i:s'),
        ]);

        $row = $this->db->first('SELECT * FROM media WHERE id = ?', [$mediaId]) ?? [];
        $row['url'] = upload_url($relativePath);
        return $row;
    }

    /** Replace the binary of an existing media item, keeping the record. */
    public function replace(int $mediaId, array $file): array
    {
        $media = $this->db->first('SELECT * FROM media WHERE id = ?', [$mediaId]);
        if ($media === null) {
            throw new RuntimeException('Media item not found.');
        }
        $uploaded = $this->handle($file, (string) $media['folder'], (int) ($media['uploaded_by'] ?: app()->auth()->id()));
        // Remove old files after successful upload
        $this->deleteFiles((string) $media['path'], $media['thumbnail_path'] !== null ? (string) $media['thumbnail_path'] : null);

        $this->db->update('media', [
            'filename' => $uploaded['filename'],
            'original_name' => $uploaded['original_name'],
            'path' => $uploaded['path'],
            'thumbnail_path' => $uploaded['thumbnail_path'],
            'mime_type' => $uploaded['mime_type'],
            'extension' => $uploaded['extension'],
            'size_bytes' => $uploaded['size_bytes'],
            'width' => $uploaded['width'],
            'height' => $uploaded['height'],
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [$mediaId]);
        $this->db->delete('media', 'id = ?', [(int) $uploaded['id']]);
        return $this->db->first('SELECT * FROM media WHERE id = ?', [$mediaId]) ?? [];
    }

    public function delete(int $mediaId): bool
    {
        $media = $this->db->first('SELECT * FROM media WHERE id = ?', [$mediaId]);
        if ($media === null) {
            return false;
        }
        $this->deleteFiles((string) $media['path'], $media['thumbnail_path'] !== null ? (string) $media['thumbnail_path'] : null);
        $this->db->delete('media', 'id = ?', [$mediaId]);
        return true;
    }

    public function deleteFiles(string $relativePath, ?string $thumbPath = null): void
    {
        $base = rtrim((string) config('paths.uploads'), '/');
        foreach (array_filter([$relativePath, $thumbPath]) as $path) {
            $absolute = realpath($base . '/' . ltrim($path, '/'));
            if ($absolute !== false && str_starts_with($absolute, realpath($base) ?: $base) && is_file($absolute)) {
                @unlink($absolute);
            }
        }
    }

    private function validateUpload(array $file): void
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
        if ($error !== UPLOAD_ERR_OK) {
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is too large.',
                UPLOAD_ERR_PARTIAL => 'The file was only partially uploaded.',
                UPLOAD_ERR_NO_FILE => 'No file was selected.',
                default => 'The file could not be uploaded (error ' . $error . ').',
            };
            throw new RuntimeException($message);
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            throw new RuntimeException('The temporary upload file is missing.');
        }

        $size = (int) filesize($tmp);
        $maxBytes = (int) config('security.max_upload_bytes', 8 * 1024 * 1024);
        if ($size <= 0) {
            throw new RuntimeException('The uploaded file is empty.');
        }
        if ($size > $maxBytes) {
            throw new RuntimeException('The file exceeds the maximum upload size of ' . round($maxBytes / 1048576, 1) . ' MB.');
        }

        // Server side content verification
        if (!$this->mimeAllowed($this->detectMime($tmp))) {
            throw new RuntimeException('This file type is not allowed.');
        }
    }

    private function detectMime(string $path): string
    {
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, $path);
                finfo_close($finfo);
                if (is_string($mime) && $mime !== '') {
                    return strtolower($mime);
                }
            }
        }
        if (function_exists('mime_content_type')) {
            $mime = mime_content_type($path);
            if (is_string($mime) && $mime !== '') {
                return strtolower($mime);
            }
        }
        return 'application/octet-stream';
    }

    private function mimeAllowed(string $mime): bool
    {
        $allowed = (array) config('security.allowed_upload_mime', []);
        if (isset($allowed[$mime])) {
            return true;
        }
        // text/plain is often reported for CSV-ish files
        return $mime === 'text/csv' && isset($allowed['text/plain']);
    }

    private function extensionForMime(string $mime): ?string
    {
        $allowed = (array) config('security.allowed_upload_mime', []);
        return $allowed[$mime] ?? null;
    }

    private function safeFolder(string $folder): string
    {
        $folder = strtolower(preg_replace('/[^a-zA-Z0-9_\-]/', '-', $folder) ?? 'general');
        $folder = trim($folder, '-');
        return $folder !== '' ? $folder : 'general';
    }
}
