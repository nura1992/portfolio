<?php
/**
 * Read-only audit trail.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;

final class ActivityController extends AdminController
{
    protected string $activeKey = 'activity';

    public function index(): string
    {
        $db = app()->db();
        $action = trim((string) ($this->queryParam('action') ?? ''));
        $userId = (int) ($this->queryParam('user') ?? 0);
        $search = trim((string) ($this->queryParam('q') ?? ''));

        $sql = 'SELECT a.*, u.name AS user_name FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id WHERE 1=1';
        $params = [];
        if ($action !== '') {
            $sql .= ' AND a.action LIKE ?';
            $params[] = $action . '%';
        }
        if ($userId > 0) {
            $sql .= ' AND a.user_id = ?';
            $params[] = $userId;
        }
        if ($search !== '') {
            $sql .= ' AND (a.action LIKE ? OR a.subject_type LIKE ? OR a.ip_address LIKE ?)';
            $params = array_merge($params, ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
        }
        $sql .= ' ORDER BY a.created_at DESC, a.id DESC';
        $result = admin_paginate($sql, $params, $this->currentPage(), 40);

        $dayCounts = [];
        foreach ($db->select('SELECT DATE(created_at) d, COUNT(*) c FROM activity_logs WHERE created_at >= DATE_SUB(NOW(), INTERVAL 14 DAY) GROUP BY DATE(created_at) ORDER BY d') as $row) {
            $dayCounts[(string) $row['d']] = (int) $row['c'];
        }

        return $this->page('activity/index', [
            'logs' => $result['rows'],
            'pagination' => $result,
            'action' => $action,
            'userId' => $userId,
            'search' => $search,
            'dayCounts' => $dayCounts,
            'actions' => array_map(static fn ($row) => (string) $row['action'], $db->select('SELECT DISTINCT SUBSTRING_INDEX(action, ".", 1) AS action FROM activity_logs ORDER BY action LIMIT 30')),
            'users' => $db->select('SELECT DISTINCT u.id, u.name FROM activity_logs a JOIN users u ON u.id = a.user_id ORDER BY u.name'),
        ], [
            'title' => 'Activity log',
            'subtitle' => 'Every create, update, delete, login and download, with the IP that did it.',
            'actions' => can('activity.view') ? [['label' => 'Export CSV', 'url' => url('admin/activity/export'), 'icon' => 'download', 'variant' => 'ghost']] : [],
        ], [['label' => 'Activity']]);
    }

    public function export(): string
    {
        $rows = app()->db()->select('SELECT a.id, a.created_at, u.name AS user, a.action, a.subject_type, a.subject_id, a.ip_address, a.meta FROM activity_logs a LEFT JOIN users u ON u.id = a.user_id ORDER BY a.created_at DESC LIMIT 5000');
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, ['ID', 'When', 'User', 'Action', 'Subject type', 'Subject ID', 'IP', 'Meta']);
        foreach ($rows as $row) {
            fputcsv($fh, array_values($row));
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        app()->response()->header('Content-Type', 'text/csv; charset=utf-8');
        app()->response()->header('Content-Disposition', 'attachment; filename="activity-' . date('Y-m-d') . '.csv"');
        app()->response()->html($csv);
        return '';
    }
}
