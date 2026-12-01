<?php
/**
 * Content revisions — browse snapshots and restore a previous version.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;

final class RevisionsController extends AdminController
{
    protected string $activeKey = 'revisions';

    public function index(): string
    {
        $db = app()->db();
        $type = trim((string) ($this->queryParam('type') ?? ''));
        $search = trim((string) ($this->queryParam('q') ?? ''));

        $sql = 'SELECT r.*, u.name AS user_name FROM revisions r LEFT JOIN users u ON u.id = r.user_id WHERE 1=1';
        $params = [];
        if ($type !== '') {
            $sql .= ' AND r.revisionable_type = ?';
            $params[] = $type;
        }
        if ($search !== '') {
            $sql .= ' AND (r.label LIKE ? OR r.revisionable_type LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY r.created_at DESC, r.id DESC';
        $pagination = admin_paginate($sql, $params, $this->currentPage(), 30);

        $selected = null;
        $revisionId = (int) ($this->queryParam('revision') ?? 0);
        if ($revisionId > 0) {
            $selected = app()->get('revisions')->find($revisionId);
        }

        return $this->page('revisions/index', [
            'revisions' => $pagination['rows'],
            'pagination' => $pagination,
            'types' => array_map(static fn ($row) => (string) $row['revisionable_type'], $db->select('SELECT DISTINCT revisionable_type FROM revisions ORDER BY revisionable_type')),
            'type' => $type,
            'search' => $search,
            'selected' => $selected,
        ], [
            'title' => 'Revisions',
            'subtitle' => 'Every save keeps the previous version. Restore safely if something breaks.',
        ], [['label' => 'Revisions']]);
    }

    public function restore(?string $id = null): string
    {
        $this->guardMutation('revisions.restore');
        $revisionId = (int) $id;
        $revision = app()->get('revisions')->find($revisionId);
        if ($revision === null) {
            throw new HttpException(404, 'Revision not found');
        }
        try {
            app()->get('revisions')->restore($revisionId);
            $this->audit('revision.restore', (string) $revision['revisionable_type'], (int) $revision['revisionable_id'], ['revision' => $revisionId]);
            flash('success', 'Restored the snapshot from ' . format_date((string) $revision['created_at'], 'd M Y H:i') . '.');
        } catch (\Throwable $e) {
            flash('error', 'Restore failed: ' . $e->getMessage());
        }
        app()->flushCache();
        app()->redirect('admin/revisions');
        return '';
    }
}
