<?php
/**
 * Newsletter subscribers.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;

final class SubscribersController extends AdminController
{
    protected string $activeKey = 'subscribers';

    public function index(): string
    {
        $db = app()->db();

        if ($this->isPost()) {
            $this->guardMutation('newsletter.manage');
            $id = (int) $this->input('id', 0);
            $action = (string) $this->input('_action', '');
            if ($action === 'delete') {
                $db->delete('newsletter_subscribers', 'id = ?', [$id]);
                $this->audit('subscriber.delete', 'newsletter', $id);
            } elseif ($action === 'status') {
                $status = (string) $this->input('status', 'subscribed');
                $db->update('newsletter_subscribers', ['status' => in_array($status, ['subscribed', 'unsubscribed'], true) ? $status : 'unsubscribed'], 'id = ?', [$id]);
                $this->audit('subscriber.status', 'newsletter', $id);
            } elseif ($action === 'add') {
                $email = strtolower(trim((string) $this->input('email', '')));
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $db->insert('newsletter_subscribers', [
                            'email' => $email,
                            'name' => mb_substr((string) $this->input('name', ''), 0, 120),
                            'status' => 'subscribed',
                            'token' => bin2hex(random_bytes(16)),
                            'created_at' => date('Y-m-d H:i:s'),
                        ]);
                        flash('success', 'Subscriber added.');
                    } catch (\Throwable) {
                        flash('error', 'That email is already subscribed.');
                    }
                } else {
                    flash('error', 'Enter a valid email address.');
                }
            }
            app()->redirect('admin/subscribers');
        }

        $search = trim((string) ($this->queryParam('q') ?? ''));
        $sql = 'SELECT * FROM newsletter_subscribers WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (email LIKE ? OR name LIKE ?)';
            $params = ['%' . $search . '%', '%' . $search . '%'];
        }
        $sql .= ' ORDER BY created_at DESC';
        $result = admin_paginate($sql, $params, $this->currentPage(), 30);

        return $this->page('subscribers/index', [
            'subscribers' => $result['rows'],
            'pagination' => $result,
            'search' => $search,
            'active' => (int) $db->scalar('SELECT COUNT(*) FROM newsletter_subscribers WHERE status = ?', ['subscribed'], 0),
        ], [
            'title' => 'Newsletter',
            'subtitle' => 'People who asked to hear about new work and writing.',
            'actions' => [['label' => 'Export CSV', 'url' => url('admin/subscribers/export'), 'icon' => 'download', 'variant' => 'ghost']],
        ], [['label' => 'Newsletter']]);
    }

    public function export(): string
    {
        $rows = app()->db()->select('SELECT email, name, status, created_at FROM newsletter_subscribers ORDER BY created_at DESC');
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, ['Email', 'Name', 'Status', 'Subscribed']);
        foreach ($rows as $row) { fputcsv($fh, array_values($row)); }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        app()->response()->header('Content-Type', 'text/csv; charset=utf-8');
        app()->response()->header('Content-Disposition', 'attachment; filename="subscribers-' . date('Y-m-d') . '.csv"');
        app()->response()->html($csv);
        return '';
    }
}
