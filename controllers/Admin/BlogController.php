<?php
/**
 * Blog manager: posts, categories and comment moderation.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;
use Core\Validator;

final class BlogController extends AdminController
{
    protected string $activeKey = 'blog';

    public function index(): string
    {
        $db = app()->db();
        $search = trim((string) ($this->queryParam('q') ?? ''));
        $status = (string) ($this->queryParam('status') ?? '');

        $sql = 'SELECT p.*, c.name AS category_name, u.name AS author_name,
                    (SELECT COUNT(*) FROM blog_comments bc WHERE bc.post_id = p.id AND bc.status = "pending") AS pending_comments
                FROM blog_posts p
                LEFT JOIN blog_categories c ON c.id = p.category_id
                LEFT JOIN users u ON u.id = p.author_id
                WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (p.title LIKE ? OR p.excerpt LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if ($status !== '') {
            $sql .= ' AND p.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY p.updated_at DESC, p.id DESC';
        $result = admin_paginate($sql, $params, $this->currentPage(), 20);

        return $this->page('blog/index', [
            'posts' => $result['rows'],
            'pagination' => $result,
            'search' => $search,
            'status' => $status,
            'categories' => $db->select('SELECT c.*, COUNT(p.id) AS post_count FROM blog_categories c LEFT JOIN blog_posts p ON p.category_id = c.id GROUP BY c.id ORDER BY c.sort_order'),
            'pendingComments' => (int) $db->scalar('SELECT COUNT(*) FROM blog_comments WHERE status = ?', ['pending'], 0),
        ], [
            'title' => 'Blog & insights',
            'subtitle' => 'Long-form writing, categories and reader comments.',
            'actions' => array_values(array_filter([
                can('blog.manage') ? ['label' => 'New post', 'url' => url('admin/blog/create'), 'icon' => 'plus'] : null,
                ['label' => 'Categories', 'url' => url('admin/blog/categories'), 'icon' => 'grid', 'variant' => 'ghost'],
                can('blog.moderate') ? ['label' => 'Comments (' . (int) $db->scalar('SELECT COUNT(*) FROM blog_comments WHERE status = ?', ['pending'], 0) . ')', 'url' => url('admin/blog/comments'), 'icon' => 'message', 'variant' => 'ghost'] : null,
            ])),
        ], [['label' => 'Blog']]);
    }

    public function create(): string
    {
        if (!can('blog.manage')) {
            throw new HttpException(403, 'You cannot create posts.');
        }
        if ($this->isPost()) {
            return $this->store(null);
        }
        return $this->formPage(null);
    }

    public function edit(?string $id = null): string
    {
        $post = $this->findPost((int) $id);
        if ($this->isPost()) {
            return $this->store($post);
        }
        return $this->formPage($post);
    }

    private function formPage(?array $post): string
    {
        $db = app()->db();
        $categories = [];
        foreach ($db->select('SELECT id, name FROM blog_categories ORDER BY sort_order, name') as $cat) {
            $categories[(int) $cat['id']] = (string) $cat['name'];
        }
        $state = $this->formState($post ?? ['status' => 'draft', 'allow_comments' => 1, 'is_featured' => 0]);

        return $this->page('blog/form', [
            'post' => $post,
            'values' => $state['old'],
            'errors' => $state['errors'],
            'categories' => $categories,
        ], [
            'title' => $post !== null ? 'Edit post' : 'New post',
            'subtitle' => $post !== null ? (string) $post['title'] : 'Write something genuinely useful.',
            'actions' => array_values(array_filter([
                ['label' => 'Back to blog', 'url' => url('admin/blog'), 'icon' => 'arrow-up-right', 'variant' => 'ghost'],
                $post !== null ? ['label' => 'View live', 'url' => url('blog/' . $post['slug']), 'icon' => 'eye', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'] : null,
            ])),
        ], [['label' => 'Blog', 'url' => 'admin/blog'], ['label' => $post !== null ? 'Edit' : 'New']]);
    }

    private function store(?array $post): string
    {
        $this->guardMutation('blog.manage');
        $input = app()->request()->all();
        $input['allow_comments'] = (string) ($input['allow_comments'] ?? '0');
        $input['is_featured'] = (string) ($input['is_featured'] ?? '0');

        $validator = Validator::make($input, [
            'title' => 'required|max:190',
            'slug' => 'nullable|max:190',
            'excerpt' => 'nullable|max:600',
            'content' => 'required',
            'category_id' => 'nullable|integer',
            'cover_image' => 'nullable|max:255',
            'status' => 'required|in:draft,published,scheduled',
            'published_at' => 'nullable|date',
            'tags' => 'nullable|max:500',
            'reading_minutes' => 'nullable|integer|min:0|max:120',
            'meta_title' => 'nullable|max:190',
            'meta_description' => 'nullable|max:500',
            'allow_comments' => 'nullable|in:0,1',
            'is_featured' => 'nullable|in:0,1',
        ], ['title' => 'Post title', 'content' => 'Post content'], $post !== null ? url('admin/blog/edit/' . (int) $post['id']) : url('admin/blog/create'));

        if ($validator->fails()) {
            session()->flashOldInput($input);
            session()->flashErrors($validator->errors());
            flash('error', $validator->firstError() ?? 'Please check the form.');
            back($post !== null ? url('admin/blog/edit/' . (int) $post['id']) : url('admin/blog/create'));
        }

        $data = $validator->validated();
        $db = app()->db();
        $id = $post !== null ? (int) $post['id'] : 0;
        $slug = trim((string) ($data['slug'] ?? ''));
        $slug = $slug !== '' ? str_slug($slug) : str_slug($data['title']);
        $slug = unique_slug($slug, static fn (string $c): bool => $db->first('SELECT id FROM blog_posts WHERE slug = ? AND id <> ?', [$c, $id]) !== null);

        $reading = (int) ($data['reading_minutes'] ?? 0);
        if ($reading === 0) {
            $words = str_word_count(strip_tags((string) $data['content']));
            $reading = max(1, (int) ceil($words / 220));
        }

        $payload = [
            'category_id' => ($data['category_id'] ?? 0) ?: null,
            'author_id' => auth()->id() ?: null,
            'title' => $data['title'],
            'slug' => $slug,
            'excerpt' => $data['excerpt'] ?? '',
            'content' => $data['content'],
            'cover_image' => $data['cover_image'] ?? '',
            'status' => $data['status'],
            'allow_comments' => (int) ($data['allow_comments'] ?? 0),
            'is_featured' => (int) ($data['is_featured'] ?? 0),
            'tags' => $data['tags'] ?? '',
            'reading_minutes' => $reading,
            'meta_title' => $data['meta_title'] ?? '',
            'meta_description' => $data['meta_description'] ?? '',
            'published_at' => ($data['published_at'] ?? '') ?: ($data['status'] === 'published' ? date('Y-m-d H:i:s') : null),
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $this->snapshot('blog_post', $id, 'Before edit');
            $db->update('blog_posts', $payload, 'id = ?', [$id]);
            $this->audit('blog.update', 'blog_post', $id, ['title' => $payload['title']]);
        } else {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $id = $db->insert('blog_posts', $payload);
            $this->audit('blog.create', 'blog_post', $id, ['title' => $payload['title']]);
        }
        app()->flushCache();
        flash('success', 'Post saved.');
        app()->redirect('admin/blog/edit/' . $id);
        return '';
    }

    public function publish(?string $id = null): string
    {
        $this->guardMutation('blog.manage');
        $post = $this->findPost((int) $id);
        $new = (string) $post['status'] === 'published' ? 'draft' : 'published';
        app()->db()->update('blog_posts', [
            'status' => $new,
            'published_at' => $new === 'published' ? (($post['published_at'] ?? '') ?: date('Y-m-d H:i:s')) : $post['published_at'],
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id = ?', [(int) $post['id']]);
        $this->audit('blog.publish', 'blog_post', (int) $post['id'], ['status' => $new]);
        app()->flushCache();
        flash('success', 'Post ' . ($new === 'published' ? 'published' : 'moved to draft') . '.');
        back(url('admin/blog'));
        return '';
    }

    public function delete(?string $id = null): string
    {
        $this->guardMutation('blog.delete');
        $post = $this->findPost((int) $id);
        $this->snapshot('blog_post', (int) $post['id'], 'Deleted');
        app()->db()->delete('blog_posts', 'id = ?', [(int) $post['id']]);
        $this->audit('blog.delete', 'blog_post', (int) $post['id'], ['title' => $post['title']]);
        app()->flushCache();
        flash('success', 'Post deleted.');
        app()->redirect('admin/blog');
        return '';
    }

    /* ------------------------------------------------------------------ */
    /* Categories                                                         */
    /* ------------------------------------------------------------------ */

    public function categories(): string
    {
        $db = app()->db();
        if ($this->isPost()) {
            $this->guardMutation('blog.manage');
            if ((string) $this->input('action') === 'delete') {
                $id = (int) $this->input('id', 0);
                $db->delete('blog_categories', 'id = ?', [$id]);
                $this->audit('blog_category.delete', 'blog_category', $id);
            } else {
                $name = trim((string) $this->input('name', ''));
                if ($name === '') {
                    flash('error', 'Give the category a name.');
                    back(url('admin/blog/categories'));
                }
                $payload = [
                    'name' => mb_substr($name, 0, 120),
                    'slug' => str_slug($name),
                    'description' => mb_substr((string) $this->input('description', ''), 0, 255),
                    'color' => (string) $this->input('color', '#2563eb'),
                    'sort_order' => (int) $this->input('sort_order', 0),
                ];
                $id = (int) $this->input('id', 0);
                if ($id > 0) {
                    $db->update('blog_categories', $payload, 'id = ?', [$id]);
                } else {
                    $db->insert('blog_categories', $payload);
                }
            }
            app()->flushCache();
            flash('success', 'Categories updated.');
            app()->redirect('admin/blog/categories');
        }

        return $this->page('blog/categories', [
            'categories' => $db->select('SELECT c.*, COUNT(p.id) AS post_count FROM blog_categories c LEFT JOIN blog_posts p ON p.category_id = c.id GROUP BY c.id ORDER BY c.sort_order'),
        ], [
            'title' => 'Blog categories',
            'subtitle' => 'Group articles so readers can filter.',
            'actions' => [['label' => 'Back to blog', 'url' => url('admin/blog'), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'Blog', 'url' => 'admin/blog'], ['label' => 'Categories']]);
    }

    /* ------------------------------------------------------------------ */
    /* Comments                                                           */
    /* ------------------------------------------------------------------ */

    public function comments(): string
    {
        $db = app()->db();
        if ($this->isPost()) {
            $this->guardMutation('blog.moderate');
            $id = (int) $this->input('comment_id', 0);
            $action = (string) $this->input('comment_action', 'approve');
            if ($id > 0) {
                $comment = $db->first('SELECT * FROM blog_comments WHERE id = ?', [$id]);
                if ($comment !== null) {
                    if ($action === 'delete') {
                        $db->delete('blog_comments', 'id = ?', [$id]);
                    } else {
                        $status = $action === 'spam' ? 'spam' : ($action === 'pending' ? 'pending' : 'approved');
                        $db->update('blog_comments', ['status' => $status], 'id = ?', [$id]);
                    }
                    $this->audit('blog_comment.' . $action, 'blog_comment', $id);
                }
            }
            flash('success', 'Comment updated.');
            app()->redirect('admin/blog/comments');
        }

        $status = (string) ($this->queryParam('status') ?? '');
        $sql = 'SELECT bc.*, p.title AS post_title, p.slug AS post_slug FROM blog_comments bc LEFT JOIN blog_posts p ON p.id = bc.post_id WHERE 1=1';
        $params = [];
        if ($status !== '') {
            $sql .= ' AND bc.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY bc.created_at DESC';

        return $this->page('blog/comments', [
            'comments' => $db->select($sql, $params),
            'status' => $status,
        ], [
            'title' => 'Comments',
            'subtitle' => 'Approve, reject or delete reader comments. Nothing is published until approved.',
            'actions' => [['label' => 'Back to blog', 'url' => url('admin/blog'), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'Blog', 'url' => 'admin/blog'], ['label' => 'Comments']]);
    }

    private function findPost(int $id): array
    {
        $post = app()->db()->first('SELECT * FROM blog_posts WHERE id = ?', [$id]);
        if ($post === null) {
            throw new HttpException(404, 'Post not found');
        }
        return $post;
    }
}
