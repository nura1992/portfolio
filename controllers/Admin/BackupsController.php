<?php
/**
 * Database backups: create, download, delete and restore with a typed
 * confirmation phrase.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;

final class BackupsController extends AdminController
{
    protected string $activeKey = 'backups';

    public function index(): string
    {
        $service = app()->get('backup');

        if ($this->isPost()) {
            $this->guardMutation('backup.manage');
            $action = (string) $this->input('_action', 'create');
            if ($action === 'create') {
                try {
                    $result = $service->create(auth()->id() ?: null, 'manual');
                    $this->audit('backup.create', 'backup', null, ['file' => $result['filename'] ?? null]);
                    flash('success', 'Backup created: ' . ($result['filename'] ?? ''));
                } catch (\Throwable $e) {
                    app()->log()->error('Backup failed: ' . $e->getMessage());
                    flash('error', 'Backup failed: ' . $e->getMessage());
                }
            } elseif ($action === 'delete') {
                $filename = (string) $this->input('filename', '');
                $service->delete($filename);
                $this->audit('backup.delete', 'backup', null, ['file' => $filename]);
                flash('success', 'Backup deleted.');
            } elseif ($action === 'restore') {
                $filename = (string) $this->input('filename', '');
                $confirmation = (string) $this->input('confirmation', '');
                try {
                    $service->restore($filename, $confirmation);
                    $this->audit('backup.restore', 'backup', null, ['file' => $filename]);
                    flash('success', 'Database restored from ' . $filename . '.');
                } catch (\Throwable $e) {
                    flash('error', 'Restore failed: ' . $e->getMessage());
                }
            } elseif ($action === 'prune') {
                $service->prune((int) $this->input('keep', 15));
                flash('success', 'Old backups pruned.');
            }
            app()->redirect('admin/backups');
        }

        $backups = app()->db()->select('SELECT b.*, u.name AS created_by_name FROM backups b LEFT JOIN users u ON u.id = b.created_by ORDER BY b.created_at DESC, b.id DESC');
        $stored = [];
        foreach ($backups as $row) {
            $stored[(string) $row['filename']] = $service->path((string) $row['filename']);
        }

        return $this->page('backups/index', [
            'backups' => $backups,
            'stored' => $stored,
        ], [
            'title' => 'Database backups',
            'subtitle' => 'Point-in-time dumps. Restoring replaces live data — always download a fresh copy first.',
        ], [['label' => 'Backups']]);
    }

    public function download(?string $filename = null): string
    {
        $filename = (string) ($filename ?? $this->queryParam('file') ?? '');
        $path = app()->get('backup')->path($filename);
        if ($path === null || !is_file($path)) {
            throw new HttpException(404, 'Backup file not found');
        }
        $this->audit('backup.download', 'backup', null, ['file' => $filename]);
        header('Content-Type: application/gzip');
        header('Content-Disposition: attachment; filename="' . basename($path) . '"');
        header('Content-Length: ' . (string) filesize($path));
        readfile($path);
        return '';
    }
}
