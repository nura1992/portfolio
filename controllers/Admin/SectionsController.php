<?php
/**
 * Visual section builder.
 *
 * Screens:
 *   /admin/sections?page=ID          — ordered list for a page
 *   /admin/sections/create?page=ID   — add a section
 *   /admin/sections/edit/{id}        — edit fields, settings and items
 *   /admin/sections/toggle/{id}      — show / hide
 *   /admin/sections/duplicate/{id}   — duplicate
 *   /admin/sections/delete/{id}      — remove
 *   /admin/sections/move/{id}        — reorder (with ?direction=up|down)
 *   /admin/sections/preview/{id}     — render just the section (iframe)
 *   /admin/sections/items/{id}       — manage custom items
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;
use Services\SectionRegistry;

final class SectionsController extends AdminController
{
    protected string $activeKey = 'pages';

    public function index(): string
    {
        $pageId = (int) ($this->queryParam('page') ?? 0);
        $cms = app()->get('cms');
        $pages = app()->db()->select('SELECT id, title, slug, is_home FROM pages ORDER BY is_home DESC, sort_order, title');
        if ($pageId === 0 && $pages !== []) {
            $pageId = (int) $pages[0]['id'];
        }
        $pageRow = $pageId > 0 ? $cms->page($pageId) : null;
        if ($pageRow === null) {
            throw new HttpException(404, 'Page not found');
        }

        $sections = $cms->sections($pageId, false);
        $registry = SectionRegistry::all();

        return $this->page('sections/index', [
            'pageRow' => $pageRow,
            'pages' => $pages,
            'sections' => $sections,
            'registry' => $registry,
        ], [
            'title' => 'Sections — ' . $pageRow['title'],
            'badge' => (int) $pageRow['is_home'] === 1 ? 'Home page' : null,
            'subtitle' => 'Add, reorder, hide or duplicate the building blocks of this page. Changes go live instantly.',
            'actions' => array_values(array_filter([
                can('pages.update') ? ['label' => 'Add section', 'url' => url('admin/sections/create?page=' . $pageId), 'icon' => 'plus'] : null,
                ['label' => 'Page settings', 'url' => url('admin/pages/edit/' . $pageId), 'icon' => 'settings', 'variant' => 'ghost'],
                ['label' => 'Preview page', 'url' => url(ltrim((string) $pageRow['slug'], '/')), 'icon' => 'eye', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'],
            ])),
        ], [['label' => 'Pages', 'url' => 'admin/pages'], ['label' => $pageRow['title'], 'url' => 'admin/pages/edit/' . $pageId], ['label' => 'Sections']]);
    }

    public function create(): string
    {
        if (!can('pages.update')) {
            throw new HttpException(403, 'You cannot edit sections.');
        }
        $pageId = (int) ($this->queryParam('page') ?? $this->input('page_id', 0));
        $pageRow = app()->get('cms')->page($pageId);
        if ($pageRow === null) {
            throw new HttpException(404, 'Choose a page first.');
        }

        if ($this->isPost()) {
            $this->guardMutation('pages.update');
            $type = (string) $this->input('type', '');
            if (!SectionRegistry::exists($type)) {
                flash('error', 'Choose a valid section type.');
                app()->redirect('admin/sections/create?page=' . $pageId);
            }
            $definition = SectionRegistry::get($type);
            $sort = (int) app()->db()->scalar('SELECT COALESCE(MAX(sort_order),0)+1 FROM sections WHERE page_id = ?', [$pageId], 1);

            $name = trim((string) $this->input('name', ''));
            $id = app()->get('cms')->createSection([
                'page_id' => $pageId,
                'type' => $type,
                'name' => $name !== '' ? $name : (string) $definition['label'],
                'eyebrow' => (string) $this->input('eyebrow', ''),
                'heading' => (string) $this->input('heading', ''),
                'subheading' => (string) $this->input('subheading', ''),
                'body' => (string) $this->input('body', ''),
                'settings' => json_encode($this->collectSettings($definition, [])),
                'background_style' => (string) $this->input('background_style', 'light'),
                'layout' => (string) $this->input('layout', 'default'),
                'button_label' => (string) $this->input('button_label', ''),
                'button_url' => (string) $this->input('button_url', ''),
                'button_style' => (string) $this->input('button_style', 'primary'),
                'secondary_button_label' => (string) $this->input('secondary_button_label', ''),
                'secondary_button_url' => (string) $this->input('secondary_button_url', ''),
                'image' => (string) $this->input('image', ''),
                'is_visible' => 1,
                'sort_order' => $sort,
            ]);
            $this->audit('section.create', 'section', $id, ['page_id' => $pageId, 'type' => $type]);
            app()->flushCache();
            flash('success', 'Section added. Edit its content below.');
            app()->redirect('admin/sections/edit/' . $id);
        }

        return $this->page('sections/create', [
            'pageRow' => $pageRow,
            'registry' => SectionRegistry::all(),
        ], [
            'title' => 'Add a section',
            'subtitle' => 'Choose a building block for “' . $pageRow['title'] . '”.',
            'actions' => [['label' => 'Back to sections', 'url' => url('admin/sections?page=' . $pageId), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'Pages', 'url' => 'admin/pages'], ['label' => $pageRow['title'], 'url' => 'admin/sections?page=' . $pageId], ['label' => 'Add section']]);
    }

    public function edit(string $id): string
    {
        $section = $this->find((int) $id);
        $definition = SectionRegistry::get((string) $section['type']) ?? [
            'label' => ucfirst((string) $section['type']),
            'description' => 'Unknown section type — add a renderer in resources/views/sections/.',
            'icon' => 'sparkles',
            'settings' => [],
            'items' => false,
            'item_fields' => [],
        ];
        $settings = is_array($section['settings'] ?? null) ? $section['settings'] : [];

        if ($this->isPost()) {
            $this->guardMutation('pages.update');
            $this->snapshot('section', (int) $section['id'], 'Before edit');
            app()->get('cms')->updateSection((int) $section['id'], [
                'name' => (string) $this->input('name', $section['name']),
                'eyebrow' => (string) $this->input('eyebrow', ''),
                'heading' => (string) $this->input('heading', ''),
                'subheading' => (string) $this->input('subheading', ''),
                'body' => (string) $this->input('body', ''),
                'settings' => json_encode($this->collectSettings($definition, $settings)),
                'background_style' => (string) $this->input('background_style', 'light'),
                'layout' => (string) $this->input('layout', 'default'),
                'button_label' => (string) $this->input('button_label', ''),
                'button_url' => (string) $this->input('button_url', ''),
                'button_style' => (string) $this->input('button_style', 'primary'),
                'secondary_button_label' => (string) $this->input('secondary_button_label', ''),
                'secondary_button_url' => (string) $this->input('secondary_button_url', ''),
                'image' => (string) $this->input('image', ''),
                'is_visible' => (int) ($this->input('is_visible', '0') === '1'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]);
            $this->audit('section.update', 'section', (int) $section['id']);
            app()->flushCache();

            if ($this->wantsJson()) {
                app()->response()->json(['ok' => true, 'message' => 'Section saved.']);
            }
            flash('success', 'Section saved — the public page has been updated.');
            app()->redirect('admin/sections/edit/' . (int) $section['id']);
        }

        $pageRow = app()->get('cms')->page((int) $section['page_id']);

        return $this->page('sections/form', [
            'section' => $section,
            'pageRow' => $pageRow,
            'definition' => $definition,
            'settings' => $settings,
            'items' => app()->get('cms')->items((int) $section['id'], false),
            'previewUrl' => url('admin/sections/preview/' . (int) $section['id']),
        ], [
            'title' => (string) ($section['heading'] ?: $section['name'] ?: $definition['label']),
            'badge' => $section['type'],
            'subtitle' => 'Page: ' . ($pageRow['title'] ?? '—'),
            'actions' => [
                ['label' => 'Back to sections', 'url' => url('admin/sections?page=' . (int) $section['page_id']), 'icon' => 'arrow-up-right', 'variant' => 'ghost'],
                ['label' => 'View page', 'url' => url(ltrim((string) ($pageRow['slug'] ?? '/'), '/')), 'icon' => 'eye', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'],
            ],
        ], [['label' => 'Pages', 'url' => 'admin/pages'], ['label' => $pageRow['title'] ?? 'Page', 'url' => 'admin/sections?page=' . (int) $section['page_id']], ['label' => 'Edit section']]);
    }

    public function toggle(string $id): string
    {
        $this->guardMutation('pages.update');
        $section = $this->find((int) $id);
        $state = app()->get('cms')->toggleSection((int) $section['id']);
        $this->audit('section.toggle', 'section', (int) $section['id'], ['visible' => $state]);
        app()->flushCache();
        $this->respond(true, $state ? 'Section is now visible.' : 'Section hidden.', [], url('admin/sections?page=' . (int) $section['page_id']));
    }

    public function duplicate(string $id): string
    {
        $this->guardMutation('pages.update');
        $section = $this->find((int) $id);
        $newId = app()->get('cms')->duplicateSection((int) $section['id']);
        $this->audit('section.duplicate', 'section', (int) $section['id'], ['copy_id' => $newId]);
        app()->flushCache();
        $this->respond($newId !== null, $newId !== null ? 'Section duplicated.' : 'The section could not be duplicated.', [], url('admin/sections?page=' . (int) $section['page_id']));
    }

    public function delete(string $id): string
    {
        $this->guardMutation('pages.update');
        $section = $this->find((int) $id);
        $this->snapshot('section', (int) $section['id'], 'Deleted section');
        app()->get('cms')->deleteSection((int) $section['id']);
        $this->audit('section.delete', 'section', (int) $section['id'], ['type' => $section['type']]);
        app()->flushCache();
        $this->respond(true, 'Section removed.', [], url('admin/sections?page=' . (int) $section['page_id']));
    }

    public function move(string $id): string
    {
        $this->guardMutation('pages.update');
        $section = $this->find((int) $id);
        $direction = (string) ($this->queryParam('direction') ?? $this->input('direction', 'up'));
        app()->get('cms')->moveSection((int) $section['id'], $direction === 'down' ? 'down' : 'up');
        $this->audit('section.reorder', 'section', (int) $section['id'], ['direction' => $direction]);
        app()->flushCache();
        $this->respond(true, 'Order updated.', [], url('admin/sections?page=' . (int) $section['page_id']));
    }

    /** Render a single section exactly as the public page renders it. */
    public function preview(string $id): string
    {
        $section = $this->find((int) $id);
        $publicSection = app()->get('cms')->section((int) $section['id']) ?? $section;
        $html = '';
        try {
            $template = 'sections/' . preg_replace('/[^a-z0-9_]/', '', (string) $section['type']);
            if (!app()->view()->exists($template)) {
                $template = 'sections/rich_text';
            }
            $html = app()->view()->render($template, ['section' => $publicSection]);
        } catch (\Throwable $e) {
            $html = '<div style="padding:2rem;font-family:system-ui;color:#991b1b">Preview error: ' . e($e->getMessage()) . '</div>';
        }

        $cssUrl = asset('css/app.css');
        $vars = app()->get('theme')->cssVariables();
        app()->response()->html(<<<HTML
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Section preview</title><link rel="stylesheet" href="{$cssUrl}"><style>{$vars}</style>
<style>body{{margin:0;padding:0;background:#fff}} .admin-preview-badge{{position:fixed;right:12px;bottom:12px;background:#0b2545;color:#fff;font:600 11px/1 system-ui;padding:8px 12px;border-radius:999px;z-index:9999;letter-spacing:.08em;text-transform:uppercase}}</style>
</head><body>{$html}<div class="admin-preview-badge">Draft preview</div></body></html>
HTML);
    }

    /* ------------------------------------------------------------------ */
    /* Custom items                                                       */
    /* ------------------------------------------------------------------ */

    public function items(string $id): string
    {
        $section = $this->find((int) $id);
        if ($this->isPost()) {
            $this->guardMutation('pages.update');
            $action = (string) $this->input('item_action', 'create');
            if ($action === 'delete') {
                $itemId = (int) $this->input('item_id', 0);
                app()->get('cms')->deleteItem($itemId);
                $this->audit('section_item.delete', 'section_item', $itemId);
            } else {
                $payload = [
                    'section_id' => (int) $section['id'],
                    'title' => (string) $this->input('custom_title', ''),
                    'subtitle' => (string) $this->input('custom_subtitle', ''),
                    'body' => (string) $this->input('custom_body', ''),
                    'icon' => (string) $this->input('custom_icon', ''),
                    'link_url' => (string) $this->input('custom_url', ''),
                    'image' => (string) $this->input('custom_image', ''),
                    'is_visible' => 1,
                ];
                $itemId = (int) $this->input('item_id', 0);
                if ($itemId > 0) {
                    app()->get('cms')->updateItem($itemId, $payload);
                    $this->audit('section_item.update', 'section_item', $itemId);
                } else {
                    $payload['sort_order'] = (int) app()->db()->scalar('SELECT COALESCE(MAX(sort_order),0)+1 FROM section_items WHERE section_id = ?', [(int) $section['id']], 1);
                    $itemId = app()->get('cms')->createItem($payload);
                    $this->audit('section_item.create', 'section_item', $itemId);
                }
            }
            app()->flushCache();
            $this->respond(true, 'Items updated.', [], url('admin/sections/items/' . (int) $section['id']));
        }

        return $this->page('sections/items', [
            'section' => $section,
            'items' => app()->get('cms')->items((int) $section['id'], false),
            'definition' => SectionRegistry::get((string) $section['type']) ?? ['item_fields' => [], 'label' => $section['type']],
        ], [
            'title' => 'Items — ' . ($section['title'] ?: $section['type']),
            'subtitle' => 'Custom items rendered inside this section.',
            'actions' => [['label' => 'Back to section', 'url' => url('admin/sections/edit/' . (int) $section['id']), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'Pages', 'url' => 'admin/pages'], ['label' => 'Sections', 'url' => 'admin/sections?page=' . (int) $section['page_id']], ['label' => 'Items']]);
    }

    /* ------------------------------------------------------------------ */
    /* Helpers                                                            */
    /* ------------------------------------------------------------------ */

    private function find(int $id): array
    {
        $section = app()->get('cms')->section($id);
        if ($section === null) {
            throw new HttpException(404, 'Section not found');
        }
        return $section;
    }

    /** Collect registered settings from POST input. */
    private function collectSettings(array $definition, array $existing): array
    {
        $settings = [];
        foreach (($definition['settings'] ?? []) as $key => $meta) {
            $type = $meta['type'] ?? 'text';
            $raw = $this->input('settings_' . $key, null);
            if ($type === 'switch') {
                $settings[$key] = (string) $this->input('settings_' . $key, '0') === '1' ? 1 : 0;
                continue;
            }
            if ($raw === null) {
                if (array_key_exists($key, $existing)) {
                    $settings[$key] = $existing[$key];
                }
                continue;
            }
            $settings[$key] = trim((string) $raw);
        }
        // Preserve unknown existing keys so custom extensions never lose data.
        foreach ($existing as $key => $value) {
            if (!array_key_exists($key, $settings)) {
                $settings[$key] = $value;
            }
        }
        return $settings;
    }
}
