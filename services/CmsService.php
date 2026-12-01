<?php
/**
 * CMS data access for pages, sections and section items.
 *
 * Sections are the reusable page engine: every public page is a list of
 * ordered sections, and each section can hold ordered items. Section renderers
 * live in resources/views/sections/{type}.php and are resolved dynamically, so
 * rendering is data-driven.
 *
 * @package NuraPortfolio\Services
 */

declare(strict_types=1);

namespace Services;

use Core\Database;

final class CmsService
{
    private Database $db;
    private RevisionService $revisions;

    public function __construct(Database $db, RevisionService $revisions)
    {
        $this->db = $db;
        $this->revisions = $revisions;
    }

    // -------------------------------------------------------------------
    // Pages
    // -------------------------------------------------------------------

    public function pages(bool $onlyPublished = false): array
    {
        $sql = 'SELECT * FROM pages';
        if ($onlyPublished) {
            $sql .= " WHERE status = 'published'";
        }
        $sql .= ' ORDER BY sort_order, id';
        return $this->db->select($sql);
    }

    public function pageBySlug(string $slug): ?array
    {
        $slug = $slug === '' ? '/' : '/' . ltrim($slug, '/');
        $page = $this->db->first('SELECT * FROM pages WHERE slug = ? LIMIT 1', [$slug]);
        if ($page === null) {
            $alternate = rtrim($slug, '/');
            $page = $this->db->first('SELECT * FROM pages WHERE slug = ? LIMIT 1', [$alternate !== '' ? $alternate : '/']);
        }
        return $page;
    }

    public function page(int $id): ?array
    {
        return $this->db->first('SELECT * FROM pages WHERE id = ?', [$id]);
    }

    public function homePage(): ?array
    {
        return $this->db->first('SELECT * FROM pages WHERE is_home = 1 ORDER BY id LIMIT 1');
    }

    public function createPage(array $data): int
    {
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_by'] = $data['created_by'] = auth()->id() ?: null;
        return $this->db->insert('pages', $data);
    }

    public function updatePage(int $id, array $data): void
    {
        $this->revisions->snapshot('page', $id, 'Page update');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $data['updated_by'] = auth()->id() ?: null;
        $this->db->update('pages', $data, 'id = ?', [$id]);
        app()->flushCache();
    }

    public function deletePage(int $id): bool
    {
        $page = $this->page($id);
        if ($page === null || (int) $page['is_home'] === 1) {
            return false;
        }
        $this->db->delete('pages', 'id = ?', [$id]);
        app()->flushCache();
        return true;
    }

    // -------------------------------------------------------------------
    // Sections
    // -------------------------------------------------------------------

    public function sections(int $pageId, bool $visibleOnly = true): array
    {
        $sql = 'SELECT * FROM sections WHERE page_id = ?';
        if ($visibleOnly) {
            $sql .= ' AND is_visible = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        return $this->db->select($sql, [$pageId]);
    }

    /** Sections with their items resolved and JSON settings decoded. */
    public function renderSections(int $pageId, bool $visibleOnly = true): array
    {
        $sections = $this->sections($pageId, $visibleOnly);
        foreach ($sections as &$section) {
            $section['settings'] = json_decode((string) ($section['settings'] ?? '[]'), true) ?: [];
            $section['items'] = $this->items((int) $section['id'], $visibleOnly);
        }
        return $sections;
    }

    public function section(int $id): ?array
    {
        $section = $this->db->first('SELECT * FROM sections WHERE id = ?', [$id]);
        if ($section !== null) {
            $section['settings'] = json_decode((string) ($section['settings'] ?? '[]'), true) ?: [];
        }
        return $section;
    }

    public function items(int $sectionId, bool $visibleOnly = true): array
    {
        $sql = 'SELECT * FROM section_items WHERE section_id = ?';
        if ($visibleOnly) {
            $sql .= ' AND is_visible = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        $items = $this->db->select($sql, [$sectionId]);
        foreach ($items as &$item) {
            $item['meta'] = json_decode((string) ($item['meta'] ?? '[]'), true) ?: [];
        }
        return $items;
    }

    public function createSection(array $data): int
    {
        $maxOrder = (int) $this->db->scalar('SELECT COALESCE(MAX(sort_order), 0) FROM sections WHERE page_id = ?', [(int) $data['page_id']], 0);
        $data['sort_order'] = $data['sort_order'] ?? ($maxOrder + 1);
        $data['created_at'] = date('Y-m-d H:i:s');
        $id = $this->db->insert('sections', $data);
        app()->flushCache();
        return $id;
    }

    public function updateSection(int $id, array $data): void
    {
        $this->revisions->snapshot('section', $id, 'Section update');
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->update('sections', $data, 'id = ?', [$id]);
        app()->flushCache();
    }

    public function duplicateSection(int $id): ?int
    {
        $section = $this->section($id);
        if ($section === null) {
            return null;
        }
        $items = $this->items($id, false);
        unset($section['id']);
        $section['name'] = $section['name'] . ' (copy)';
        $section['sort_order'] = ((int) $section['sort_order']) + 1;
        $section['created_at'] = date('Y-m-d H:i:s');
        $section['settings'] = json_encode($section['settings']);
        $newId = $this->db->insert('sections', $section);
        foreach ($items as $item) {
            unset($item['id']);
            $item['section_id'] = $newId;
            $item['meta'] = json_encode($item['meta']);
            $item['created_at'] = date('Y-m-d H:i:s');
            $this->db->insert('section_items', $item);
        }
        $this->normalizeOrder((int) $section['page_id']);
        app()->flushCache();
        return $newId;
    }

    public function deleteSection(int $id): void
    {
        $this->db->delete('sections', 'id = ?', [$id]);
        app()->flushCache();
    }

    public function toggleSection(int $id): bool
    {
        $section = $this->section($id);
        if ($section === null) {
            return false;
        }
        $visible = (int) $section['is_visible'] === 1 ? 0 : 1;
        $this->db->update('sections', ['is_visible' => $visible, 'updated_at' => date('Y-m-d H:i:s')], 'id = ?', [$id]);
        app()->flushCache();
        return (bool) $visible;
    }

    /**
     * Persist a new order for a page's sections.
     *
     * @param array<int, int> $orderedIds
     */
    public function reorderSections(array $orderedIds): void
    {
        foreach (array_values($orderedIds) as $index => $id) {
            $this->db->update('sections', ['sort_order' => $index + 1], 'id = ?', [(int) $id]);
        }
        app()->flushCache();
    }

    public function moveSection(int $id, string $direction): void
    {
        $section = $this->section($id);
        if ($section === null) {
            return;
        }
        $pageId = (int) $section['page_id'];
        $sections = $this->sections($pageId, false);
        $ids = array_map(static fn ($s) => (int) $s['id'], $sections);
        $index = array_search($id, $ids, true);
        if ($index === false) {
            return;
        }
        $swapWith = $direction === 'up' ? $index - 1 : $index + 1;
        if ($swapWith < 0 || $swapWith >= count($ids)) {
            return;
        }
        [$ids[$index], $ids[$swapWith]] = [$ids[$swapWith], $ids[$index]];
        $this->reorderSections($ids);
    }

    // -------------------------------------------------------------------
    // Section items
    // -------------------------------------------------------------------

    public function createItem(array $data): int
    {
        $maxOrder = (int) $this->db->scalar('SELECT COALESCE(MAX(sort_order), 0) FROM section_items WHERE section_id = ?', [(int) $data['section_id']], 0);
        $data['sort_order'] = $data['sort_order'] ?? ($maxOrder + 1);
        $data['created_at'] = date('Y-m-d H:i:s');
        $id = $this->db->insert('section_items', $data);
        app()->flushCache();
        return $id;
    }

    public function updateItem(int $id, array $data): void
    {
        $data['updated_at'] = date('Y-m-d H:i:s');
        $this->db->update('section_items', $data, 'id = ?', [$id]);
        app()->flushCache();
    }

    public function deleteItem(int $id): void
    {
        $this->db->delete('section_items', 'id = ?', [$id]);
        app()->flushCache();
    }

    /** @param array<int, int> $orderedIds */
    public function reorderItems(array $orderedIds): void
    {
        foreach (array_values($orderedIds) as $index => $id) {
            $this->db->update('section_items', ['sort_order' => $index + 1], 'id = ?', [(int) $id]);
        }
        app()->flushCache();
    }

    private function normalizeOrder(int $pageId): void
    {
        $sections = $this->sections($pageId, false);
        foreach ($sections as $index => $section) {
            $this->db->update('sections', ['sort_order' => $index + 1], 'id = ?', [(int) $section['id']]);
        }
    }

    // -------------------------------------------------------------------
    // Navigation
    // -------------------------------------------------------------------

    /**
     * Resolve a menu by semantic key: slug first ("footer-services"),
     * then location ("header", "footer", "footer_legal", …).
     *
     * Several menus can share a location (footer columns), so slug wins.
     */
    public function menu(string $location): array
    {
        $key = str_replace('_', '-', $location);
        $menu = $this->db->first(
            'SELECT * FROM nav_menus WHERE slug = ? AND is_active = 1 ORDER BY id LIMIT 1',
            [$key]
        );
        if ($menu === null) {
            $menu = $this->db->first(
                'SELECT * FROM nav_menus WHERE (location = ? OR location = ?) AND is_active = 1 ORDER BY id LIMIT 1',
                [$location, $key]
            );
        }
        if ($menu === null) {
            return ['menu' => null, 'items' => []];
        }
        $items = $this->navItems((int) $menu['id']);
        return ['menu' => $menu, 'items' => $items];
    }

    public function navItems(int $menuId, bool $visibleOnly = true): array
    {
        $sql = 'SELECT * FROM nav_items WHERE menu_id = ?';
        if ($visibleOnly) {
            $sql .= ' AND is_visible = 1';
        }
        $sql .= ' ORDER BY sort_order, id';
        $rows = $this->db->select($sql, [$menuId]);
        $tree = [];
        foreach ($rows as $row) {
            $row['children'] = [];
            $tree[(int) $row['id']] = $row;
        }
        $ordered = [];
        foreach ($tree as $id => &$item) {
            $parent = (int) ($item['parent_id'] ?? 0);
            if ($parent !== 0 && isset($tree[$parent])) {
                $tree[$parent]['children'][] = &$item;
            } else {
                $ordered[] = &$item;
            }
        }
        unset($item);
        return $ordered;
    }

    public function menus(): array
    {
        return $this->db->select('SELECT m.*, (SELECT COUNT(*) FROM nav_items i WHERE i.menu_id = m.id) AS item_count FROM nav_menus m ORDER BY m.id');
    }
}
