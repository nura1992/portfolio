<?php
/**
 * Skills & categories manager.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminModule;
use Core\HttpException;

final class SkillsController extends AdminModule
{
    protected string $table = 'skills';
    protected string $singular = 'skill';
    protected string $plural = 'skills';
    protected string $key = 'skills';
    protected string $permissionPrefix = 'skills';
    protected array $searchable = ['s.name', 's.description', 's.group_label'];
    protected array $toggles = ['is_visible' => 'Visible', 'is_featured' => 'Featured'];

    protected string $listFrom = 'skills s LEFT JOIN skill_categories c ON c.id = s.category_id';
    protected string $listSelect = 's.*, c.name AS category_name';
    protected string $order = 's.sort_order ASC, s.name ASC';

    protected array $listColumns = [
        'name' => ['label' => 'Skill', 'type' => 'text'],
        'category_name' => ['label' => 'Category', 'type' => 'text'],
        'level' => ['label' => 'Level', 'type' => 'number'],
        'is_visible' => ['label' => 'Visible', 'type' => 'bool'],
    ];

    protected function description(): string
    {
        return 'Skills used in the matrix, chips and CV versions. Level is a self-assessed percentage — keep it honest.';
    }

    public function __construct()
    {
        parent::__construct();
        $this->fields = [
            'name' => ['label' => 'Skill', 'rules' => 'required|max:120', 'required' => true],
            'slug' => ['label' => 'Slug', 'rules' => 'nullable|max:120', 'hint' => 'Auto-generated when blank.'],
            'level' => ['label' => 'Level (0–100)', 'type' => 'number', 'min' => 0, 'max' => 100, 'rules' => 'nullable|integer|min:0|max:100', 'default' => 80],
            'years' => ['label' => 'Years of experience', 'type' => 'number', 'min' => 0, 'max' => 50, 'rules' => 'nullable|integer|min:0|max:50', 'side' => true],
            'category_id' => ['label' => 'Category', 'type' => 'select', 'options' => [], 'rules' => 'nullable|integer', 'side' => true],
            'group_label' => ['label' => 'Group label', 'rules' => 'nullable|max:60', 'side' => true, 'hint' => 'Optional grouping chip.'],
            'icon' => ['label' => 'Icon key', 'rules' => 'nullable|max:60', 'side' => true, 'placeholder' => 'code'],
            'description' => ['label' => 'Description', 'type' => 'textarea', 'rows' => 3, 'full' => true, 'rules' => 'nullable|max:500'],
            'sort_order' => ['label' => 'Display order', 'type' => 'number', 'side' => true, 'rules' => 'nullable|integer|min:0'],
            'is_visible' => ['label' => 'Visible', 'type' => 'switch', 'side' => true, 'default' => 1, 'rules' => 'nullable|in:0,1'],
            'is_featured' => ['label' => 'Featured', 'type' => 'switch', 'side' => true, 'rules' => 'nullable|in:0,1'],
        ];
    }

    public function index(): string
    {
        $categories = app()->db()->select('SELECT c.*, COUNT(s.id) AS skill_count FROM skill_categories c LEFT JOIN skills s ON s.category_id = c.id GROUP BY c.id ORDER BY c.sort_order, c.name');
        return $this->page('skills/index', [
            'rows' => app()->db()->select('SELECT s.*, c.name AS category_name FROM skills s LEFT JOIN skill_categories c ON c.id = s.category_id ORDER BY s.sort_order, s.name'),
            'categories' => $categories,
        ], [
            'title' => 'Skills',
            'subtitle' => 'Capabilities shown across the site and selectable in CV versions.',
            'actions' => [
                ['label' => 'New skill', 'url' => url('admin/skills/create'), 'icon' => 'plus'],
            ],
        ], [['label' => 'Skills']]);
    }

    public function categories(): string
    {
        if ($this->isPost()) {
            $this->guardMutation('skills.manage');
            $db = app()->db();
            if ((string) $this->input('action') === 'delete') {
                $id = (int) $this->input('id', 0);
                if ($id > 0) {
                    $db->delete('skill_categories', 'id = ?', [$id]);
                    $this->audit('skill_category.delete', 'skill_category', $id);
                }
            } else {
                $payload = [
                    'name' => mb_substr(trim((string) $this->input('name', '')), 0, 120),
                    'slug' => str_slug((string) $this->input('name', 'category')),
                    'description' => mb_substr((string) $this->input('description', ''), 0, 500),
                    'icon' => mb_substr((string) $this->input('icon', 'zap'), 0, 60),
                    'sort_order' => (int) $this->input('sort_order', 0),
                ];
                $id = (int) $this->input('id', 0);
                if ($id > 0) {
                    $db->update('skill_categories', $payload, 'id = ?', [$id]);
                } else {
                    $db->insert('skill_categories', $payload);
                }
                $this->audit('skill_category.save', 'skill_category', $id ?: null);
            }
            app()->flushCache();
            flash('success', 'Categories updated.');
            app()->redirect('admin/skills/categories');
        }

        return $this->page('skills/categories', [
            'categories' => app()->db()->select('SELECT c.*, COUNT(s.id) AS skill_count FROM skill_categories c LEFT JOIN skills s ON s.category_id = c.id GROUP BY c.id ORDER BY c.sort_order, c.name'),
        ], [
            'title' => 'Skill categories',
            'subtitle' => 'Group skills so the matrix and chips read cleanly.',
            'actions' => [['label' => 'Back to skills', 'url' => url('admin/skills'), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'Skills', 'url' => 'admin/skills'], ['label' => 'Categories']]);
    }

    protected function prepareForSave(array $data, ?array $previous): array
    {
        $payload = parent::prepareForSave($data, $previous);
        if (empty($payload['slug'])) {
            $base = str_slug((string) $data['name']);
            $id = (int) ($previous['id'] ?? 0);
            $exists = static function (string $candidate) use ($id): bool {
                return app()->db()->first('SELECT id FROM skills WHERE slug = ? AND id <> ?', [$candidate, $id]) !== null;
            };
            $payload['slug'] = unique_slug($base, $exists);
        }
        $payload['category_id'] = ($payload['category_id'] ?? null) ?: null;
        return $payload;
    }

    protected function extraFormData(?array $record): array
    {
        $categories = [];
        foreach (app()->db()->select('SELECT id, name FROM skill_categories ORDER BY sort_order, name') as $cat) {
            $categories[(int) $cat['id']] = (string) $cat['name'];
        }
        $this->fields['category_id']['options'] = $categories;
        return ['permissionPrefix' => $this->permissionPrefix];
    }

    protected function extraIndexData(): array
    {
        return ['singularIcon' => 'zap', 'permissionPrefix' => $this->permissionPrefix, 'toggles' => $this->toggles, 'plural' => $this->plural, 'singular' => $this->singular];
    }
}
