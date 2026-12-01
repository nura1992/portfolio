<?php
/**
 * Blog listing, single posts and comments.
 */

declare(strict_types=1);

namespace Controllers\Public;

use Core\Controller;
use Core\Validator;

final class BlogController extends Controller
{
    public function index(): string
    {
        $page = app()->get('cms')->pageBySlug('/blog');
        if ($page !== null) {
            app()->get('analytics')->record('/blog', (int) $page['id']);
            return $this->renderPage($page);
        }
        return $this->renderView('public/blog-fallback', [], ['title' => 'Blog']);
    }

    public function show(string $slug): string
    {
        $post = $this->db()->first(
            "SELECT p.*, c.name AS category_name, c.slug AS category_slug, u.name AS author_name
             FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id LEFT JOIN users u ON u.id = p.author_id
             WHERE p.slug = ? AND p.status = 'published' LIMIT 1",
            [$slug]
        );
        if ($post === null) {
            $this->notFound('Article not found');
        }
        $this->db()->execute('UPDATE blog_posts SET views = views + 1 WHERE id = ?', [(int) $post['id']]);

        $comments = $this->db()->select(
            "SELECT * FROM blog_comments WHERE post_id = ? AND status = 'approved' ORDER BY created_at ASC",
            [(int) $post['id']]
        );
        $related = $this->db()->select(
            "SELECT p.*, c.name AS category_name FROM blog_posts p LEFT JOIN blog_categories c ON c.id = p.category_id
             WHERE p.status = 'published' AND p.id <> ? ORDER BY p.published_at DESC LIMIT 3",
            [(int) $post['id']]
        );

        app()->get('analytics')->record('/blog/' . $slug, null);

        return $this->renderView('public/post', [
            'post' => $post,
            'comments' => $comments,
            'related' => $related,
            'canonical' => url('blog/' . $slug),
        ], [
            'title' => $post['meta_title'] ?: $post['title'],
            'description' => $post['meta_description'] ?: truncate_text((string) $post['excerpt'], 200),
            'og_image' => $post['cover_image'],
            'canonical' => url('blog/' . $slug),
            'page' => ['slug' => '/blog/' . $slug, 'title' => $post['title']],
            'bodyClass' => 'page-post',
        ]);
    }

    public function comment(string $slug): string
    {
        $post = $this->db()->first('SELECT * FROM blog_posts WHERE slug = ? AND status = "published" LIMIT 1', [$slug]);
        if ($post === null) {
            $this->notFound();
        }
        $data = app()->request()->all();
        $validator = Validator::make($data, [
            'name' => 'required|max:120',
            'email' => 'required|email|max:190',
            'comment' => 'required|min:5|max:3000',
        ]);
        if ($validator->fails()) {
            flash('error', $validator->firstError() ?? 'Please check the form.');
            back('/blog/' . $slug);
        }

        $this->db()->insert('blog_comments', [
            'post_id' => (int) $post['id'],
            'parent_id' => isset($data['parent_id']) ? (int) $data['parent_id'] : null,
            'name' => trim((string) $data['name']),
            'email' => trim((string) $data['email']),
            'comment' => trim((string) $data['comment']),
            'status' => 'pending',
            'ip_address' => app()->request()->ip(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        flash('success', 'Thank you — your comment has been submitted for review.');
        return app()->redirect('/blog/' . $slug);
    }
}
