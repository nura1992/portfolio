<?php
/**
 * Media library: uploads with MIME validation, search, replace, delete,
 * alt text and usage references.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;

final class MediaController extends AdminController
{
    protected string $activeKey = 'media';

    public function index(): string
    {
        $db = app()->db();
        $search = trim((string) ($this->queryParam('q') ?? ''));
        $folder = trim((string) ($this->queryParam('folder') ?? ''));

        if ($this->isPost()) {
            $this->guardMutation('media.upload');
            return $this->upload();
        }

        $sql = 'SELECT m.*, u.name AS uploader FROM media m LEFT JOIN users u ON u.id = m.uploaded_by WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (m.original_name LIKE ? OR m.filename LIKE ? OR m.alt_text LIKE ?)';
            $params = array_merge($params, ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
        }
        if ($folder !== '') {
            $sql .= ' AND m.folder = ?';
            $params[] = $folder;
        }
        $sql .= ' ORDER BY m.created_at DESC';
        $result = admin_paginate($sql, $params, $this->currentPage(), 36);

        $folders = array_map(static fn ($row) => (string) $row['folder'], $db->select('SELECT DISTINCT folder FROM media ORDER BY folder'));
        $totalBytes = (int) $db->scalar('SELECT COALESCE(SUM(size_bytes),0) FROM media', [], 0);

        return $this->page('media/index', [
            'media' => $result['rows'],
            'pagination' => $result,
            'search' => $search,
            'folder' => $folder,
            'folders' => $folders,
            'totalBytes' => $totalBytes,
        ], [
            'title' => 'Media library',
            'subtitle' => 'Images and documents available to pages, posts, projects and CVs.',
        ], [['label' => 'Media']]);
    }

    private function upload(): string
    {
        $files = app()->request()->files('files');
        if ($files === []) {
            $single = app()->request()->file('file');
            $files = $single !== null ? [$single] : [];
        }
        if ($files === []) {
            return $this->respond(false, 'Choose at least one file to upload.', [], url('admin/media'), 422);
        }

        $folder = trim((string) $this->input('folder', 'general')) ?: 'general';
        $uploaded = 0;
        $errors = [];
        foreach ($files as $file) {
            if ((int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
                continue;
            }
            try {
                app()->get('uploads')->handle($file, $folder, auth()->id());
                $uploaded++;
            } catch (\Throwable $e) {
                $errors[] = ($file['name'] ?? 'file') . ': ' . $e->getMessage();
            }
        }
        $this->audit('media.upload', 'media', null, ['count' => $uploaded, 'folder' => $folder]);

        if ($uploaded === 0) {
            return $this->respond(false, 'No files were uploaded. ' . implode(' ', array_slice($errors, 0, 3)), [], url('admin/media'), 422);
        }
        return $this->respond(true, $uploaded . ' file' . ($uploaded === 1 ? '' : 's') . ' uploaded.' . ($errors !== [] ? ' ' . implode(' ', array_slice($errors, 0, 2)) : ''), [], url('admin/media'));
    }

    public function edit(?string $id = null): string
    {
        $media = $this->find((int) $id);
        if ($this->isPost()) {
            $this->guardMutation('media.upload');
            $payload = [
                'alt_text' => mb_substr((string) $this->input('alt_text', ''), 0, 255),
                'caption' => mb_substr((string) $this->input('caption', ''), 0, 255),
                'folder' => mb_substr((string) $this->input('folder', $media['folder']), 0, 60),
            ];
            $file = app()->request()->file('replacement');
            if ($file !== null && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                try {
                    app()->get('uploads')->replace((int) $media['id'], $file);
                    $this->audit('media.replace', 'media', (int) $media['id']);
                } catch (\Throwable $e) {
                    flash('error', 'Replacement failed: ' . $e->getMessage());
                    back(url('admin/media/edit/' . (int) $media['id']));
                }
            }
            app()->db()->update('media', $payload, 'id = ?', [(int) $media['id']]);
            $this->audit('media.update', 'media', (int) $media['id']);
            flash('success', 'Media updated.');
            app()->redirect('admin/media');
        }

        return $this->page('media/edit', [
            'media' => $media,
        ], [
            'title' => 'Media — ' . $media['original_name'],
            'subtitle' => $media['mime_type'] . ' · ' . $this->humanSize((int) $media['size_bytes']),
            'actions' => [['label' => 'Back to library', 'url' => url('admin/media'), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'Media', 'url' => 'admin/media'], ['label' => 'Edit']]);
    }

    public function delete(?string $id = null): string
    {
        $this->guardMutation('media.delete');
        $media = $this->find((int) $id);
        app()->get('uploads')->delete((int) $media['id']);
        $this->audit('media.delete', 'media', (int) $media['id'], ['file' => $media['filename']]);
        flash('success', 'Media deleted.');
        app()->redirect('admin/media');
        return '';
    }

    private function find(int $id): array
    {
        $media = app()->db()->first('SELECT * FROM media WHERE id = ?', [$id]);
        if ($media === null) {
            throw new HttpException(404, 'Media item not found');
        }
        return $media;
    }

    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $value = (float) $bytes;
        while ($value >= 1024 && $i < count($units) - 1) {
            $value /= 1024;
            $i++;
        }
        return round($value, $value < 10 && $i > 0 ? 1 : 0) . ' ' . $units[$i];
    }
}
