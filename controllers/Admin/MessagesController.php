<?php
/**
 * Contact inbox: read, star, status, reply by email and delete.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;

final class MessagesController extends AdminController
{
    protected string $activeKey = 'messages';

    public function index(): string
    {
        $db = app()->db();
        $status = (string) ($this->queryParam('status') ?? '');
        $search = trim((string) ($this->queryParam('q') ?? ''));

        $sql = 'SELECT * FROM messages WHERE 1=1';
        $params = [];
        if ($status !== '') {
            $sql .= ' AND status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (name LIKE ? OR email LIKE ? OR subject LIKE ? OR message LIKE ?)';
            $params = array_merge($params, ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
        }
        $sql .= ' ORDER BY is_starred DESC, created_at DESC';
        $result = admin_paginate($sql, $params, $this->currentPage(), 20);

        $counts = [];
        foreach ($db->select('SELECT status, COUNT(*) AS c FROM messages GROUP BY status') as $row) {
            $counts[(string) $row['status']] = (int) $row['c'];
        }

        return $this->page('messages/index', [
            'messages' => $result['rows'],
            'pagination' => $result,
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
        ], [
            'title' => 'Messages',
            'subtitle' => 'Every enquiry from the website contact form.',
        ], [['label' => 'Messages']]);
    }

    public function show(?string $id = null): string
    {
        $db = app()->db();
        $message = $db->first('SELECT * FROM messages WHERE id = ?', [(int) $id]);
        if ($message === null) {
            throw new HttpException(404, 'Message not found');
        }
        if ((string) $message['status'] === 'new') {
            $db->update('messages', ['status' => 'read'], 'id = ?', [(int) $message['id']]);
            $message['status'] = 'read';
        }

        if ($this->isPost()) {
            $this->guardMutation('messages.reply');
            $body = trim((string) $this->input('body', ''));
            if ($body === '') {
                flash('error', 'Write a reply first.');
                back(url('admin/messages/show/' . (int) $message['id']));
            }
            $sent = false;
            try {
                $sent = app()->mailer()->send(
                    (string) $message['email'],
                    'Re: ' . ((string) ($message['subject'] ?? '') ?: 'Your enquiry'),
                    nl2br(e($body)) . '<hr><p style="color:#64748b;font-size:12px">' . e((string) setting('site.name', '')) . '</p>'
                );
            } catch (\Throwable $ex) {
                app()->log()->warning('Reply mail failed: ' . $ex->getMessage());
            }
            $db->insert('message_replies', [
                'message_id' => (int) $message['id'],
                'user_id' => auth()->id() ?: null,
                'body' => $body,
                'sent_at' => $sent ? date('Y-m-d H:i:s') : null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $db->update('messages', ['status' => 'replied', 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $message['id']]);
            $this->audit('message.reply', 'message', (int) $message['id'], ['sent' => $sent]);
            flash($sent ? 'success' : 'warning', $sent ? 'Reply sent by email.' : 'Reply saved, but the mail server did not accept it. Check mail settings.');
            app()->redirect('admin/messages/show/' . (int) $message['id']);
        }

        $replies = $db->select('SELECT r.*, u.name AS user_name FROM message_replies r LEFT JOIN users u ON u.id = r.user_id WHERE r.message_id = ? ORDER BY r.id', [(int) $message['id']]);
        $previous = $db->select('SELECT id, name, email, subject, created_at FROM messages WHERE email = ? AND id <> ? ORDER BY created_at DESC LIMIT 5', [(string) $message['email'], (int) $message['id']]);

        return $this->page('messages/show', [
            'message' => $message,
            'replies' => $replies,
            'previous' => $previous,
        ], [
            'title' => (string) ($message['subject'] ?: 'Enquiry from ' . $message['name']),
            'subtitle' => $message['name'] . ' · ' . $message['email'] . ' · ' . format_date($message['created_at'], 'd M Y H:i'),
            'actions' => [['label' => 'Inbox', 'url' => url('admin/messages'), 'icon' => 'inbox', 'variant' => 'ghost']],
        ], [['label' => 'Messages', 'url' => 'admin/messages'], ['label' => 'Read']]);
    }

    public function update(?string $id = null): string
    {
        $this->guardMutation('messages.view');
        $db = app()->db();
        $message = $db->first('SELECT * FROM messages WHERE id = ?', [(int) $id]);
        if ($message === null) {
            throw new HttpException(404, 'Message not found');
        }
        $action = (string) ($this->input('message_action') ?? $this->queryParam('message_action') ?? '');
        if ($action === 'star') {
            $db->update('messages', ['is_starred' => (int) $message['is_starred'] === 1 ? 0 : 1], 'id = ?', [(int) $message['id']]);
        } elseif (in_array($action, ['new', 'read', 'replied', 'archived', 'spam'], true)) {
            $db->update('messages', ['status' => $action, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [(int) $message['id']]);
        }
        $this->audit('message.' . ($action ?: 'update'), 'message', (int) $message['id']);
        flash('success', 'Message updated.');
        back(url('admin/messages'));
        return '';
    }

    public function delete(?string $id = null): string
    {
        $this->guardMutation('messages.delete');
        app()->db()->delete('messages', 'id = ?', [(int) $id]);
        $this->audit('message.delete', 'message', (int) $id);
        flash('success', 'Message deleted.');
        app()->redirect('admin/messages');
        return '';
    }

    public function export(): string
    {
        $rows = app()->db()->select('SELECT id, name, email, phone, company, subject, message, budget, service_interest, status, created_at FROM messages ORDER BY created_at DESC');
        $fh = fopen('php://temp', 'r+');
        fputcsv($fh, ['ID', 'Name', 'Email', 'Phone', 'Company', 'Subject', 'Message', 'Budget', 'Service', 'Status', 'Received']);
        foreach ($rows as $row) {
            fputcsv($fh, array_values($row));
        }
        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        app()->response()->header('Content-Type', 'text/csv; charset=utf-8');
        app()->response()->header('Content-Disposition', 'attachment; filename="messages-' . date('Y-m-d') . '.csv"');
        app()->response()->html($csv);
        return '';
    }
}
