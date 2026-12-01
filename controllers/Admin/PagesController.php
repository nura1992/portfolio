<?php
/**
 * Page manager: list, create, edit, publish, duplicate, delete, preview.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;

final class PagesController extends AdminController
{
    protected string $activeKey = 'pages';

    public function index(): string
    {
        $db = app()->db();
        $status = (string) ($this->queryParam('status') ?? '');
        $search = trim((string) ($this->queryParam('q') ?? ''));
        $homeKey = (string) ($this->queryParam('home') ?? '');

        $sql = 'SELECT p.*, (SELECT COUNT(*) FROM sections s WHERE s.page_id = p.id) AS section_count
                FROM pages p WHERE 1=1';
        $params = [];
        if ($status !== '' && isset($this->statusOptions()[$status])) {
            $sql .= ' AND p.status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (p.title LIKE ? OR p.slug LIKE ?)';
            $params[] = '%' . $search . '%';
            $params[] = '%' . $search . '%';
        }
        if ($homeKey === 'yes') {
            $sql .= ' AND p.is_home = 1';
        }
        $sql .= ' ORDER BY p.is_home DESC, p.sort_order, p.title';

        $result = admin_paginate($sql, $params, $this->currentPage(), 25);

        return $this->page('pages/index', [
            'pages' => $result['rows'],
            'pagination' => $result,
            'filters' => ['status' => $status, 'q' => $search, 'home' => $homeKey],
            'statuses' => $this->statusOptions(),
        ], [
            'title' => 'Pages',
            'subtitle' => 'Every public page, its sections and publish state.',
            'actions' => array_values(array_filter([
                can('pages.create') ? ['label' => 'New page', 'url' => url('admin/pages/create'), 'icon' => 'plus'] : null,
                ['label' => 'View website', 'url' => url('/'), 'icon' => 'external', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'],
            ])),
        ]);
    }

    public function create(): string
    {
        if (!can('pages.create')) {
            throw new HttpException(403, 'You cannot create pages.');
        }
        if ($this->isPost()) {
            return $this->store();
        }
        return $this->page('pages/form', $this->formState([
            'status' => 'draft',
            'template' => 'default',
            'robots_index' => 1,
            'robots_follow' => 1,
            'is_home' => 0,
        ]) + [
            'pageRecord' => null,
            'templates' => $this->templates(),
        ], [
            'title' => 'Create page',
            'subtitle' => 'Start with the page shell — sections are added next.',
            'actions' => [['label' => 'Back to pages', 'url' => url('admin/pages'), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'Pages', 'url' => 'admin/pages'], ['label' => 'New page']]);
    }

    public function edit(?string $id = null): string
    {
        $pageRecord = $this->find((int) $id);
        $sections = app()->get('cms')->sections((int) $pageRecord['id'], false);

        if ($this->isPost()) {
            return $this->update($pageRecord);
        }

        return $this->page('pages/form', $this->formState($pageRecord) + [
            'pageRecord' => $pageRecord,
            'templates' => $this->templates(),
            'sections' => $sections,
        ], [
            'title' => $pageRecord['title'],
            'badge' => $pageRecord['is_home'] ? 'Home page' : null,
            'subtitle' => '/' . ltrim((string) $pageRecord['slug'], '/') . ' · ' . count($sections) . ' sections',
            'actions' => array_values(array_filter([
                can('pages.update') ? ['label' => 'Sections', 'url' => url('admin/sections?page=' . (int) $pageRecord['id']), 'icon' => 'layers', 'variant' => 'navy'] : null,
                ['label' => 'Preview', 'url' => url(ltrim((string) $pageRecord['slug'], '/')), 'icon' => 'eye', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'],
                can('pages.update') ? ['label' => 'All pages', 'url' => url('admin/pages'), 'icon' => 'layout', 'variant' => 'ghost'] : null,
            ])),
        ], [['label' => 'Pages', 'url' => 'admin/pages'], ['label' => $pageRecord['title']]]);
    }

    private function store(): string
    {
        $this->guardMutation('pages.create');
        $data = $this->validate();

        $cms = app()->get('cms');
        $slug = $this->normalizeSlug((string) $data['slug']);
        $exists = static fn (string $candidate): bool => app()->db()->first('SELECT id FROM pages WHERE slug = ?', [$candidate]) !== null;
        $slug = unique_slug($slug, $exists);

        $id = $cms->createPage([
            'title' => $data['title'],
            'slug' => $slug,
            'template' => $data['template'],
            'meta_title' => $data['meta_title'] ?? '',
            'meta_description' => $data['meta_description'] ?? '',
            'meta_keywords' => $data['meta_keywords'] ?? '',
            'hero_eyebrow' => $data['hero_eyebrow'] ?? '',
            'hero_title' => $data['hero_title'] ?? '',
            'hero_subtitle' => $data['hero_subtitle'] ?? '',
            'status' => $data['status'],
            'robots_index' => (int) ($data['robots_index'] ?? 1),
            'robots_follow' => (int) ($data['robots_follow'] ?? 1),
            'is_home' => 0,
            'sort_order' => (int) app()->db()->scalar('SELECT COALESCE(MAX(sort_order),0)+1 FROM pages', [], 1),
            'published_at' => $data['status'] === 'published' ? date('Y-m-d H:i:s') : null,
        ]);

        $this->audit('page.create', 'page', $id, ['title' => $data['title'], 'slug' => $slug]);
        app()->flushCache();

        if ($this->wantsJson()) {
            app()->response()->json(['ok' => true, 'message' => 'Page created.', 'id' => $id, 'redirect' => url('admin/pages/edit/' . $id)]);
        }
        flash('success', 'Page created. Add sections to build it out.');
        app()->redirect('admin/pages/edit/' . $id);
    }

    private function update(array $pageRecord): string
    {
        $this->guardMutation('pages.update');
        $data = $this->validate();

        $slug = $this->normalizeSlug((string) $data['slug']);
        $id = (int) $pageRecord['id'];
        $exists = static function (string $candidate) use ($id): bool {
            return app()->db()->first('SELECT id FROM pages WHERE slug = ? AND id <> ?', [$candidate, $id]) !== null;
        };
        $slug = unique_slug($slug, $exists);

        $this->snapshot('page', $id, 'Before edit: ' . $pageRecord['title']);

        $status = (string) $data['status'];
        $update = [
            'title' => $data['title'],
            'slug' => $slug,
            'template' => $data['template'],
            'meta_title' => $data['meta_title'] ?? '',
            'meta_description' => $data['meta_description'] ?? '',
            'meta_keywords' => $data['meta_keywords'] ?? '',
            'og_image' => $data['og_image'] ?? '',
            'canonical_url' => $data['canonical_url'] ?? '',
            'hero_eyebrow' => $data['hero_eyebrow'] ?? '',
            'hero_title' => $data['hero_title'] ?? '',
            'hero_subtitle' => $data['hero_subtitle'] ?? '',
            'status' => $status,
            'robots_index' => (int) ($data['robots_index'] ?? 1),
            'robots_follow' => (int) ($data['robots_follow'] ?? 1),
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if ($status === 'published' && empty($pageRecord['published_at'])) {
            $update['published_at'] = date('Y-m-d H:i:s');
        }

        app()->get('cms')->updatePage($id, $update);
        $this->audit('page.update', 'page', $id, ['title' => $data['title']]);
        app()->flushCache();

        if ($this->wantsJson()) {
            app()->response()->json(['ok' => true, 'message' => 'Page saved.']);
        }
        flash('success', 'Page saved.');
        app()->redirect('admin/pages/edit/' . $id);
    }

    /** Toggle published/draft (POST with CSRF from the list/form). */
    public function publish(?string $id = null): string
    {
        if (!can('pages.publish')) {
            throw new HttpException(403, 'You cannot publish pages.');
        }
        $pageRecord = $this->find((int) $id);
        $this->guardMutation('pages.publish');

        $newStatus = (string) $pageRecord['status'] === 'published' ? 'draft' : 'published';
        app()->get('cms')->updatePage((int) $pageRecord['id'], [
            'status' => $newStatus,
            'published_at' => $newStatus === 'published' && empty($pageRecord['published_at']) ? date('Y-m-d H:i:s') : $pageRecord['published_at'],
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->audit('page.publish', 'page', (int) $pageRecord['id'], ['status' => $newStatus]);
        app()->flushCache();
        flash('success', 'Page ' . ($newStatus === 'published' ? 'published' : 'moved to draft') . '.');
        back(url('admin/pages'));
    }

    public function duplicate(?string $id = null): string
    {
        $pageRecord = $this->find((int) $id);
        $this->guardMutation('pages.create');

        $db = app()->db();
        $slug = unique_slug((string) $pageRecord['slug'] . '-copy', static fn (string $c): bool => $db->first('SELECT id FROM pages WHERE slug = ?', [$c]) !== null);

        $newId = app()->get('cms')->createPage([
            'title' => $pageRecord['title'] . ' (copy)',
            'slug' => $slug,
            'template' => $pageRecord['template'],
            'meta_title' => $pageRecord['meta_title'],
            'meta_description' => $pageRecord['meta_description'],
            'hero_eyebrow' => $pageRecord['hero_eyebrow'],
            'hero_title' => $pageRecord['hero_title'],
            'hero_subtitle' => $pageRecord['hero_subtitle'],
            'status' => 'draft',
            'is_home' => 0,
            'sort_order' => (int) $pageRecord['sort_order'] + 1,
        ]);

        foreach (app()->get('cms')->sections((int) $pageRecord['id'], false) as $section) {
            $newSectionId = app()->get('cms')->createSection([
                'page_id' => $newId,
                'type' => $section['type'],
                'title' => $section['title'],
                'subtitle' => $section['subtitle'],
                'eyebrow' => $section['eyebrow'],
                'settings' => is_array($section['settings'] ?? null) ? json_encode($section['settings']) : $section['settings'],
                'background' => $section['background'],
                'layout' => $section['layout'],
                'is_visible' => 0,
                'sort_order' => $section['sort_order'],
            ]);
            if (method_exists(app()->get('cms'), 'duplicateSectionItems')) {
                app()->get('cms')->duplicateSectionItems((int) $section['id'], $newSectionId);
            }
        }

        $this->audit('page.duplicate', 'page', (int) $pageRecord['id'], ['copy_id' => $newId]);
        app()->flushCache();
        flash('success', 'Page duplicated as a draft. Edit the copy to publish it.');
        app()->redirect('admin/pages/edit/' . $newId);
    }

    public function delete(?string $id = null): string
    {
        $pageRecord = $this->find((int) $id);
        $this->guardMutation('pages.delete');

        if ((int) $pageRecord['is_home'] === 1) {
            flash('error', 'The home page cannot be deleted.');
            back(url('admin/pages'));
        }
        if ((int) $pageRecord['is_system'] === 1) {
            flash('error', 'System pages cannot be deleted.');
            back(url('admin/pages'));
        }

        $this->snapshot('page', (int) $pageRecord['id'], 'Deleted: ' . $pageRecord['title']);
        if (!app()->get('cms')->deletePage((int) $pageRecord['id'])) {
            flash('error', 'This page cannot be deleted.');
            back(url('admin/pages'));
        }
        $this->audit('page.delete', 'page', (int) $pageRecord['id'], ['title' => $pageRecord['title']]);
        app()->flushCache();
        flash('success', 'Page deleted.');
        app()->redirect('admin/pages');
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                            */
    /* ------------------------------------------------------------------ */

    private function find(int $id): array
    {
        $page = app()->get('cms')->page($id);
        if ($page === null) {
            throw new HttpException(404, 'Page not found');
        }
        return $page;
    }

    private function normalizeSlug(string $slug): string
    {
        $segments = array_values(array_filter(array_map('trim', explode('/', str_replace('\\', '/', $slug))), static fn (string $s): bool => $s !== ''));
        $clean = [];
        foreach ($segments as $segment) {
            $clean[] = str_slug($segment);
        }
        if ($clean === []) {
            $clean[] = str_slug((string) $this->input('title', 'page'));
        }
        return '/' . implode('/', $clean);
    }

    private function validate(): array
    {
        return $this->validateOrReturn([
            'title' => 'required|max:190',
            'slug' => 'nullable|max:190',
            'template' => 'required|in:default,home,projects,full-width',
            'status' => 'required|in:draft,published,scheduled,archived',
            'meta_title' => 'nullable|max:190',
            'meta_description' => 'nullable|max:320',
            'meta_keywords' => 'nullable|max:255',
            'og_image' => 'nullable|max:500',
            'canonical_url' => 'nullable|max:500',
            'hero_eyebrow' => 'nullable|max:190',
            'hero_title' => 'nullable|max:255',
            'hero_subtitle' => 'nullable|max:500',
            'robots_index' => 'nullable|in:0,1',
            'robots_follow' => 'nullable|in:0,1',
        ], ['title' => 'Page title', 'slug' => 'URL slug', 'template' => 'Layout'], url('admin/pages'));
    }

    private function templates(): array
    {
        return ['default' => 'Standard page', 'home' => 'Home page', 'projects' => 'Projects landing', 'full-width' => 'Full width'];
    }
}
