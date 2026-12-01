<?php
/**
 * Project detail + case study pages.
 */

declare(strict_types=1);

namespace Controllers\Public;

use Core\Controller;

final class ProjectController extends Controller
{
    public function index(): string
    {
        $page = app()->get('cms')->pageBySlug('/projects');
        if ($page !== null) {
            app()->get('analytics')->record('/projects', (int) $page['id']);
            return $this->renderPage($page);
        }
        return $this->renderView('public/projects', [
            'projects' => $this->db()->select('SELECT p.*, c.name AS category_name FROM projects p LEFT JOIN project_categories c ON c.id = p.category_id WHERE p.is_published = 1 ORDER BY p.is_featured DESC, p.display_order'),
            'categories' => $this->db()->select('SELECT * FROM project_categories ORDER BY sort_order'),
        ], ['title' => 'Projects', 'page' => ['slug' => '/projects', 'title' => 'Projects']]);
    }

    public function show(string $slug): string
    {
        $project = $this->db()->first(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug FROM projects p
             LEFT JOIN project_categories c ON c.id = p.category_id WHERE p.slug = ? LIMIT 1',
            [$slug]
        );
        if ($project === null || (int) $project['is_published'] !== 1) {
            $this->notFound('Project not found');
        }

        $this->db()->execute('UPDATE projects SET views = views + 1 WHERE id = ?', [(int) $project['id']]);

        $gallery = $this->db()->select('SELECT * FROM project_media WHERE project_id = ? ORDER BY type, sort_order', [(int) $project['id']]);
        $related = $this->db()->select(
            'SELECT p.*, c.name AS category_name FROM projects p LEFT JOIN project_categories c ON c.id = p.category_id
             WHERE p.is_published = 1 AND p.id <> ? AND (p.category_id = ? OR p.is_featured = 1)
             ORDER BY p.is_featured DESC, p.display_order LIMIT 3',
            [(int) $project['id'], (int) ($project['category_id'] ?? 0)]
        );

        app()->get('analytics')->record('/projects/' . $slug, null);

        return $this->renderView('public/project', [
            'project' => $project,
            'gallery' => $gallery,
            'related' => $related,
            'features' => json_decode((string) ($project['features'] ?? '[]'), true) ?: [],
        ], [
            'title' => $project['meta_title'] ?: $project['title'],
            'description' => $project['meta_description'] ?: truncate_text((string) $project['short_description'], 200),
            'og_image' => $project['og_image'] ?: $project['cover_image'],
            'canonical' => url('projects/' . $slug),
            'page' => ['slug' => '/projects/' . $slug, 'title' => $project['title']],
            'bodyClass' => 'page-project',
        ]);
    }
}
