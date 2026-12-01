<?php
/**
 * Project & case study manager.
 *
 * Covers every project field: identity, narrative (problem/solution), role,
 * technologies, features, commercial URLs, SEO, status, featured flag and the
 * media gallery (covers, screenshots, documents).
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;
use Core\Validator;

final class ProjectsController extends AdminController
{
    protected string $activeKey = 'projects';

    public function index(): string
    {
        $db = app()->db();
        $search = trim((string) ($this->queryParam('q') ?? ''));
        $status = (string) ($this->queryParam('status') ?? '');

        $sql = 'SELECT p.*, c.name AS category_name,
                    (SELECT COUNT(*) FROM project_media m WHERE m.project_id = p.id) AS media_count
                FROM projects p LEFT JOIN project_categories c ON c.id = p.category_id WHERE 1=1';
        $params = [];
        if ($search !== '') {
            $sql .= ' AND (p.title LIKE ? OR p.short_description LIKE ? OR p.organization LIKE ?)';
            $params = array_merge($params, ['%' . $search . '%', '%' . $search . '%', '%' . $search . '%']);
        }
        if ($status !== '') {
            $sql .= ' AND p.status = ?';
            $params[] = $status;
        }
        $sql .= ' ORDER BY p.display_order ASC, p.id DESC';
        $result = admin_paginate($sql, $params, $this->currentPage(), 20);

        return $this->page('projects/index', [
            'projects' => $result['rows'],
            'pagination' => $result,
            'search' => $search,
            'status' => $status,
            'statusOptions' => $this->statuses(),
            'categories' => $db->select('SELECT c.*, COUNT(p.id) AS project_count FROM project_categories c LEFT JOIN projects p ON p.category_id = c.id GROUP BY c.id ORDER BY c.sort_order'),
        ], [
            'title' => 'Projects',
            'subtitle' => 'Case studies, product work and the media that supports them.',
            'actions' => array_values(array_filter([
                can('projects.manage') ? ['label' => 'New project', 'url' => url('admin/projects/create'), 'icon' => 'plus'] : null,
                ['label' => 'Categories', 'url' => url('admin/projects/categories'), 'icon' => 'grid', 'variant' => 'ghost'],
            ])),
        ], [['label' => 'Projects']]);
    }

    public function categories(): string
    {
        $db = app()->db();
        if ($this->isPost()) {
            $this->guardMutation('projects.manage');
            if ((string) $this->input('action') === 'delete') {
                $id = (int) $this->input('id', 0);
                if ($id > 0) {
                    $db->delete('project_categories', 'id = ?', [$id]);
                    $this->audit('project_category.delete', 'project_category', $id);
                }
            } else {
                $name = trim((string) $this->input('name', ''));
                if ($name === '') {
                    flash('error', 'Give the category a name.');
                    back(url('admin/projects/categories'));
                }
                $payload = [
                    'name' => mb_substr($name, 0, 120),
                    'slug' => str_slug($name),
                    'description' => mb_substr((string) $this->input('description', ''), 0, 255),
                    'icon' => mb_substr((string) $this->input('icon', 'grid'), 0, 60),
                    'sort_order' => (int) $this->input('sort_order', 0),
                ];
                $id = (int) $this->input('id', 0);
                if ($id > 0) {
                    $db->update('project_categories', $payload, 'id = ?', [$id]);
                } else {
                    $db->insert('project_categories', $payload);
                }
                $this->audit('project_category.save', 'project_category', $id ?: null);
            }
            app()->flushCache();
            flash('success', 'Categories updated.');
            app()->redirect('admin/projects/categories');
        }

        return $this->page('projects/categories', [
            'categories' => $db->select('SELECT c.*, COUNT(p.id) AS project_count FROM project_categories c LEFT JOIN projects p ON p.category_id = c.id GROUP BY c.id ORDER BY c.sort_order'),
        ], [
            'title' => 'Project categories',
            'subtitle' => 'Used for filters and the case study grouping.',
            'actions' => [['label' => 'Back to projects', 'url' => url('admin/projects'), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'Projects', 'url' => 'admin/projects'], ['label' => 'Categories']]);
    }

    public function create(): string
    {
        if (!can('projects.manage')) {
            throw new HttpException(403, 'You cannot create projects.');
        }
        if ($this->isPost()) {
            return $this->store(null);
        }
        return $this->formPage(null);
    }

    public function edit(?string $id = null): string
    {
        $project = $this->find((int) $id);
        if ($this->isPost()) {
            return $this->store($project);
        }
        return $this->formPage($project);
    }

    private function formPage(?array $project): string
    {
        $db = app()->db();
        $categories = [];
        foreach ($db->select('SELECT id, name FROM project_categories ORDER BY sort_order, name') as $cat) {
            $categories[(int) $cat['id']] = (string) $cat['name'];
        }
        $state = $this->formState($project ?? [
            'status' => 'completed',
            'is_published' => 1,
            'case_study_enabled' => 1,
            'display_order' => (int) $db->scalar('SELECT COALESCE(MAX(display_order),0)+1 FROM projects', [], 1),
        ]);

        return $this->page('projects/form', [
            'project' => $project,
            'values' => $state['old'],
            'errors' => $state['errors'],
            'categories' => $categories,
            'statuses' => $this->statuses(),
            'media' => $project !== null ? $db->select('SELECT * FROM project_media WHERE project_id = ? ORDER BY type, sort_order, id', [(int) $project['id']]) : [],
        ], [
            'title' => $project !== null ? 'Edit project' : 'New project',
            'subtitle' => $project !== null ? (string) $project['title'] : 'Describe the problem, the build and the outcome.',
            'actions' => array_values(array_filter([
                ['label' => 'Back to projects', 'url' => url('admin/projects'), 'icon' => 'arrow-up-right', 'variant' => 'ghost'],
                $project !== null ? ['label' => 'View live', 'url' => url('projects/' . $project['slug']), 'icon' => 'eye', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'] : null,
            ])),
        ], [['label' => 'Projects', 'url' => 'admin/projects'], ['label' => $project !== null ? 'Edit' : 'New']]);
    }

    private function store(?array $project): string
    {
        $this->guardMutation('projects.manage');
        $input = app()->request()->all();
        $input['is_featured'] = (string) ($input['is_featured'] ?? '0');
        $input['is_published'] = (string) ($input['is_published'] ?? '0');
        $input['case_study_enabled'] = (string) ($input['case_study_enabled'] ?? '0');

        $validator = Validator::make($input, [
            'title' => 'required|max:190',
            'slug' => 'nullable|max:190',
            'category_id' => 'nullable|integer',
            'tagline' => 'nullable|max:255',
            'client' => 'nullable|max:190',
            'organization' => 'nullable|max:190',
            'short_description' => 'nullable|max:600',
            'description' => 'nullable',
            'problem_statement' => 'nullable',
            'solution' => 'nullable',
            'role' => 'nullable|max:255',
            'technologies' => 'nullable|max:500',
            'features' => 'nullable',
            'duration' => 'nullable|max:120',
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date',
            'logo' => 'nullable|max:255',
            'cover_image' => 'nullable|max:255',
            'live_url' => 'nullable|url|max:500',
            'github_url' => 'nullable|url|max:500',
            'status' => 'required|in:live,in_progress,completed,concept,archived',
            'display_order' => 'nullable|integer|min:0',
            'meta_title' => 'nullable|max:190',
            'meta_description' => 'nullable|max:500',
            'og_image' => 'nullable|max:255',
        ], ['title' => 'Project title'], url('admin/projects'));

        if ($validator->fails()) {
            if ($this->wantsJson()) {
                app()->response()->json(['ok' => false, 'message' => $validator->firstError(), 'errors' => $validator->errors()], 422);
            }
            session()->flashOldInput($input);
            session()->flashErrors($validator->errors());
            flash('error', $validator->firstError() ?? 'Please check the form.');
            back($project === null ? url('admin/projects/create') : url('admin/projects/edit/' . (int) $project['id']));
        }

        $data = $validator->validated();
        $db = app()->db();
        $id = $project !== null ? (int) $project['id'] : 0;

        $slug = trim((string) ($data['slug'] ?? ''));
        $slug = $slug !== '' ? str_slug($slug) : str_slug($data['title']);
        $slug = unique_slug($slug, static fn (string $c): bool => $db->first('SELECT id FROM projects WHERE slug = ? AND id <> ?', [$c, $id]) !== null);

        $features = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($data['features'] ?? '')) ?: [])));

        $payload = [
            'category_id' => ($data['category_id'] ?? 0) ?: null,
            'title' => $data['title'],
            'slug' => $slug,
            'client' => $data['client'] ?? '',
            'organization' => $data['organization'] ?? '',
            'tagline' => $data['tagline'] ?? '',
            'short_description' => $data['short_description'] ?? '',
            'description' => $data['description'] ?? '',
            'problem_statement' => $data['problem_statement'] ?? '',
            'solution' => $data['solution'] ?? '',
            'role' => $data['role'] ?? '',
            'technologies' => $data['technologies'] ?? '',
            'features' => json_encode($features, JSON_UNESCAPED_UNICODE),
            'duration' => $data['duration'] ?? '',
            'start_date' => ($data['start_date'] ?? '') ?: null,
            'end_date' => ($data['end_date'] ?? '') ?: null,
            'logo' => $data['logo'] ?? '',
            'cover_image' => $data['cover_image'] ?? '',
            'live_url' => $data['live_url'] ?? '',
            'github_url' => $data['github_url'] ?? '',
            'case_study_enabled' => (int) ($data['case_study_enabled'] ?? 1),
            'status' => $data['status'],
            'is_featured' => (int) ($data['is_featured'] ?? 0),
            'is_published' => (int) ($data['is_published'] ?? 0),
            'display_order' => (int) ($data['display_order'] ?? 0),
            'meta_title' => $data['meta_title'] ?? '',
            'meta_description' => $data['meta_description'] ?? '',
            'og_image' => $data['og_image'] ?? '',
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($id > 0) {
            $this->snapshot('project', $id, 'Before edit');
            $db->update('projects', $payload, 'id = ?', [$id]);
            $this->audit('project.update', 'project', $id, ['title' => $payload['title']]);
        } else {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $id = $db->insert('projects', $payload);
            $this->audit('project.create', 'project', $id, ['title' => $payload['title']]);
        }
        app()->flushCache();

        $this->respond(true, 'Project saved.', [], url('admin/projects/edit/' . $id));
        return '';
    }

    /* ------------------------------------------------------------------ */
    /* Gallery media                                                      */
    /* ------------------------------------------------------------------ */

    public function media(?string $id = null): string
    {
        $project = $this->find((int) $id);
        $db = app()->db();

        if ($this->isPost()) {
            $this->guardMutation('projects.manage');
            $action = (string) $this->input('media_action', 'create');

            if ($action === 'delete') {
                $mediaId = (int) $this->input('media_id', 0);
                $row = $db->first('SELECT * FROM project_media WHERE id = ? AND project_id = ?', [$mediaId, (int) $project['id']]);
                if ($row !== null) {
                    $db->delete('project_media', 'id = ?', [$mediaId]);
                    $this->audit('project_media.delete', 'project_media', $mediaId);
                }
                flash('success', 'Image removed from the gallery.');
                app()->redirect('admin/projects/media/' . (int) $project['id']);
            }

            $path = trim((string) $this->input('path', ''));
            $uploaded = $this->handleUpload($project);
            if ($uploaded !== null) {
                $path = $uploaded;
            }
            if ($path === '') {
                flash('error', 'Upload an image or paste a media path.');
                back(url('admin/projects/media/' . (int) $project['id']));
            }

            $type = (string) $this->input('type', 'gallery');
            $mediaId = (int) $this->input('media_id', 0);
            $payload = [
                'project_id' => (int) $project['id'],
                'type' => in_array($type, ['screenshot', 'gallery', 'document', 'logo'], true) ? $type : 'gallery',
                'path' => $path,
                'caption' => mb_substr((string) $this->input('caption', ''), 0, 255),
                'alt_text' => mb_substr((string) $this->input('alt_text', ''), 0, 255),
                'sort_order' => (int) $this->input('sort_order', 0),
            ];
            if ($mediaId > 0) {
                $db->update('project_media', $payload, 'id = ?', [$mediaId]);
            } else {
                $db->insert('project_media', $payload);
            }
            $this->audit('project_media.save', 'project_media', $mediaId ?: null, ['project' => (int) $project['id']]);
            app()->flushCache();
            flash('success', 'Gallery updated.');
            app()->redirect('admin/projects/media/' . (int) $project['id']);
        }

        $editing = null;
        $mediaId = (int) ($this->queryParam('media') ?? 0);
        $media = $db->select('SELECT * FROM project_media WHERE project_id = ? ORDER BY type, sort_order, id', [(int) $project['id']]);
        foreach ($media as $row) {
            if ((int) $row['id'] === $mediaId) {
                $editing = $row;
            }
        }

        return $this->page('projects/media', [
            'project' => $project,
            'media' => $media,
            'editing' => $editing,
        ], [
            'title' => 'Gallery — ' . $project['title'],
            'subtitle' => 'Cover art, screenshots and supporting documents.',
            'actions' => [
                ['label' => 'Edit project', 'url' => url('admin/projects/edit/' . (int) $project['id']), 'icon' => 'edit', 'variant' => 'navy'],
                ['label' => 'Back to projects', 'url' => url('admin/projects'), 'icon' => 'arrow-up-right', 'variant' => 'ghost'],
            ],
        ], [['label' => 'Projects', 'url' => 'admin/projects'], ['label' => $project['title'], 'url' => 'admin/projects/edit/' . (int) $project['id']], ['label' => 'Gallery']]);
    }

    public function delete(?string $id = null): string
    {
        $this->guardMutation('projects.delete');
        $project = $this->find((int) $id);
        $this->snapshot('project', (int) $project['id'], 'Deleted');
        app()->db()->delete('projects', 'id = ?', [(int) $project['id']]);
        $this->audit('project.delete', 'project', (int) $project['id'], ['title' => $project['title']]);
        app()->flushCache();
        flash('success', 'Project deleted.');
        app()->redirect('admin/projects');
        return '';
    }

    /* ------------------------------------------------------------------ */

    private function handleUpload(array $project): ?string
    {
        $file = app()->request()->file('image');
        if ($file === null || (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        try {
            $media = app()->get('uploads')->handle($file, 'projects', auth()->id());
            return (string) ($media['path'] ?? '');
        } catch (\Throwable $e) {
            flash('error', 'Upload failed: ' . $e->getMessage());
            back(url('admin/projects/media/' . (int) $project['id']));
        }
        return null;
    }

    private function find(int $id): array
    {
        $project = app()->db()->first('SELECT * FROM projects WHERE id = ?', [$id]);
        if ($project === null) {
            throw new HttpException(404, 'Project not found');
        }
        return $project;
    }

    private function statuses(): array
    {
        return ['live' => 'Live', 'in_progress' => 'In progress', 'completed' => 'Completed', 'concept' => 'Concept', 'archived' => 'Archived'];
    }
}
