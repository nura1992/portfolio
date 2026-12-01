<?php
/**
 * Navigation menus: header, mobile, footer, footer services and legal links.
 * Supports nested items, visibility, ordering, external links and highlights.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;

final class NavigationController extends AdminController
{
    protected string $activeKey = 'navigation';

    public function index(): string
    {
        $db = app()->db();
        $menus = $db->select('SELECT m.*, (SELECT COUNT(*) FROM nav_items i WHERE i.menu_id = m.id) AS item_count FROM nav_menus m ORDER BY m.id');
        $activeMenu = (int) ($this->queryParam('menu') ?? ($menus[0]['id'] ?? 0));
        $menu = null;
        foreach ($menus as $candidate) {
            if ((int) $candidate['id'] === $activeMenu) {
                $menu = $candidate;
            }
        }
        if ($menu === null && $menus !== []) {
            $menu = $menus[0];
        }

        if ($this->isPost()) {
            $this->guardMutation('navigation.manage');
            return $this->save($menu, $menus);
        }

        $items = $menu !== null ? app()->get('cms')->navItems((int) $menu['id'], false) : [];
        $flat = [];
        $walk = static function (array $nodes, int $depth = 0) use (&$walk, &$flat): void {
            foreach ($nodes as $node) {
                $node['depth'] = $depth;
                $flat[] = $node;
                if (!empty($node['children'])) {
                    $walk($node['children'], $depth + 1);
                }
            }
        };
        $walk($items);

        return $this->page('navigation/index', [
            'menus' => $menus,
            'menu' => $menu,
            'items' => $flat,
            'pages' => $db->select("SELECT title, slug FROM pages WHERE status = 'published' ORDER BY is_home DESC, sort_order"),
        ], [
            'title' => 'Navigation',
            'subtitle' => 'Control the header, mobile drawer and footer link groups. Drag-free ordering with arrow buttons.',
        ], [['label' => 'Navigation']]);
    }

    private function save(?array $menu, array $menus): string
    {
        $db = app()->db();
        $action = (string) $this->input('nav_action', 'save_item');

        if ($action === 'create_menu') {
            $name = trim((string) $this->input('menu_name', ''));
            if ($name === '') {
                flash('error', 'Give the menu a name.');
                back(url('admin/navigation'));
            }
            $slug = unique_slug(str_slug($name), static fn (string $c): bool => $db->first('SELECT id FROM nav_menus WHERE slug = ?', [$c]) !== null);
            $location = (string) $this->input('location', 'footer');
            if (!in_array($location, ['header', 'footer', 'mobile', 'footer_legal', 'footer_social'], true)) {
                $location = 'footer';
            }
            $newId = $db->insert('nav_menus', [
                'name' => mb_substr($name, 0, 120),
                'slug' => $slug,
                'location' => $location,
                'is_active' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->audit('nav_menu.create', 'nav_menu', $newId);
            app()->flushCache();
            flash('success', 'Menu created.');
            app()->redirect('admin/navigation?menu=' . $newId);
        }

        if ($menu === null) {
            throw new HttpException(400, 'No menu selected.');
        }
        $menuId = (int) $menu['id'];

        if ($action === 'delete_item') {
            $itemId = (int) $this->input('item_id', 0);
            $db->delete('nav_items', 'id = ? AND menu_id = ?', [$itemId, $menuId]);
            $this->audit('nav_item.delete', 'nav_item', $itemId);
            app()->flushCache();
            flash('success', 'Link removed.');
            app()->redirect('admin/navigation?menu=' . $menuId);
        }

        if ($action === 'move') {
            $itemId = (int) $this->input('item_id', 0);
            $direction = (string) $this->input('direction', 'up');
            $siblings = $db->select('SELECT id FROM nav_items WHERE menu_id = ? AND (parent_id IS NULL OR parent_id = 0) ORDER BY sort_order, id', [$menuId]);
            $ids = array_map(static fn ($row) => (int) $row['id'], $siblings);
            $index = array_search($itemId, $ids, true);
            $swap = $direction === 'up' ? $index - 1 : $index + 1;
            if ($index !== false && $swap >= 0 && $swap < count($ids)) {
                [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
            }
            foreach ($ids as $order => $id) {
                $db->update('nav_items', ['sort_order' => $order + 1], 'id = ?', [$id]);
            }
            $this->audit('nav_item.reorder', 'nav_item', $itemId);
            app()->flushCache();
            app()->redirect('admin/navigation?menu=' . $menuId);
        }

        // Save existing rows + optional new row
        foreach ((array) $this->input('items', []) as $id => $row) {
            $id = (int) $id;
            if ($id <= 0 || !is_array($row)) {
                continue;
            }
            $db->update('nav_items', [
                'label' => mb_substr((string) ($row['label'] ?? ''), 0, 120),
                'url' => mb_substr((string) ($row['url'] ?? ''), 0, 500),
                'icon' => mb_substr((string) ($row['icon'] ?? ''), 0, 60) ?: null,
                'parent_id' => (int) ($row['parent_id'] ?? 0) ?: null,
                'target' => ($row['target'] ?? '_self') === '_blank' ? '_blank' : '_self',
                'highlight' => isset($row['highlight']) ? 1 : 0,
                'is_visible' => isset($row['is_visible']) ? 1 : 0,
                'sort_order' => (int) ($row['sort_order'] ?? 0),
            ], 'id = ?', [$id]);
        }

        $newLabel = trim((string) $this->input('new_label', ''));
        if ($newLabel !== '') {
            $maxOrder = (int) $db->scalar('SELECT COALESCE(MAX(sort_order),0)+1 FROM nav_items WHERE menu_id = ?', [$menuId], 1);
            $db->insert('nav_items', [
                'menu_id' => $menuId,
                'parent_id' => (int) $this->input('new_parent_id', 0) ?: null,
                'label' => mb_substr($newLabel, 0, 120),
                'url' => mb_substr((string) $this->input('new_url', '/'), 0, 500),
                'icon' => (string) $this->input('new_icon', '') ?: null,
                'target' => '_self',
                'highlight' => (string) $this->input('new_highlight', '0') === '1' ? 1 : 0,
                'is_visible' => 1,
                'sort_order' => $maxOrder,
            ]);
        }

        $location = (string) $this->input('location', $menu['location']);
        if (!in_array($location, ['header', 'footer', 'mobile', 'footer_legal', 'footer_social'], true)) {
            $location = (string) $menu['location'];
        }
        $db->update('nav_menus', [
            'name' => mb_substr((string) $this->input('menu_name', $menu['name']), 0, 120),
            'location' => $location,
            'is_active' => (string) $this->input('is_active', '0') === '1' ? 1 : 0,
        ], 'id = ?', [$menuId]);

        $this->audit('nav.save', 'nav_menu', $menuId);
        app()->flushCache();
        flash('success', 'Navigation saved.');
        app()->redirect('admin/navigation?menu=' . $menuId);
        return '';
    }
}
