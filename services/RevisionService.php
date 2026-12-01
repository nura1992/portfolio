<?php
/**
 * Version history for CMS content with preview & restore.
 *
 * Every save of a record that supports revisions stores a snapshot of the
 * record state *before* the change, so any previous version can be restored.
 *
 * @package NuraPortfolio\Services
 */

declare(strict_types=1);

namespace Services;

use Core\Database;

final class RevisionService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function snapshot(string $type, int $id, ?string $label = null): void
    {
        try {
            $current = $this->db->first('SELECT * FROM `' . $this->tableFor($type) . '` WHERE id = ?', [$id]);
            if ($current === null) {
                return;
            }
            $this->db->insert('revisions', [
                'revisionable_type' => $type,
                'revisionable_id' => $id,
                'snapshot' => json_encode($current, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'label' => $label,
                'user_id' => auth()->id() ?: null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->prune($type, $id);
        } catch (\Throwable $e) {
            app()->log()->warning('Revision snapshot failed: ' . $e->getMessage());
        }
    }

    public function history(string $type, int $id): array
    {
        return $this->db->select(
            'SELECT r.*, u.name AS user_name FROM revisions r
             LEFT JOIN users u ON u.id = r.user_id
             WHERE r.revisionable_type = ? AND r.revisionable_id = ?
             ORDER BY r.created_at DESC, r.id DESC LIMIT 50',
            [$type, $id]
        );
    }

    public function find(int $revisionId): ?array
    {
        return $this->db->first('SELECT * FROM revisions WHERE id = ?', [$revisionId]);
    }

    public function restore(int $revisionId): bool
    {
        $revision = $this->find($revisionId);
        if ($revision === null) {
            return false;
        }
        $type = (string) $revision['revisionable_type'];
        $id = (int) $revision['revisionable_id'];
        $snapshot = json_decode((string) $revision['snapshot'], true);
        if (!is_array($snapshot)) {
            return false;
        }

        // Snapshot current state first (so a restore can itself be undone)
        $this->snapshot($type, $id, 'Before restore of revision #' . $revisionId);

        $table = $this->tableFor($type);
        $allowed = $this->columns($table);
        $data = [];
        foreach ($snapshot as $key => $value) {
            if ($key === 'id' || !in_array($key, $allowed, true)) {
                continue;
            }
            $data[$key] = $value;
        }
        if ($data === []) {
            return false;
        }
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->update($table, $data, 'id = ?', [$id]);
        app()->flushCache();
        return true;
    }

    private function prune(string $type, int $id, int $keep = 30): void
    {
        $old = $this->db->select(
            'SELECT id FROM revisions WHERE revisionable_type = ? AND revisionable_id = ? ORDER BY created_at DESC, id DESC',
            [$type, $id]
        );
        if (count($old) <= $keep) {
            return;
        }
        $ids = array_map(static fn ($row) => (int) $row['id'], array_slice($old, $keep));
        foreach ($ids as $revId) {
            $this->db->delete('revisions', 'id = ?', [$revId]);
        }
    }

    private function tableFor(string $type): string
    {
        $map = [
            'page' => 'pages',
            'section' => 'sections',
            'project' => 'projects',
            'post' => 'blog_posts',
            'experience' => 'experiences',
            'profile' => 'profiles',
            'service' => 'services',
            'cv_profile' => 'cv_profiles',
            'testimonial' => 'testimonials',
            'settings' => 'settings',
        ];
        return $map[$type] ?? 'pages';
    }

    /** @return array<int, string> */
    private function columns(string $table): array
    {
        $rows = $this->db->select('SHOW COLUMNS FROM `' . $this->db->identifier($table) . '`');
        return array_map(static fn ($row) => (string) $row['Field'], $rows);
    }
}
