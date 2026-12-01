<?php
/**
 * Professional experience manager.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminModule;

final class ExperienceController extends AdminModule
{
    protected string $table = 'experiences';
    protected string $singular = 'experience';
    protected string $plural = 'experience';
    protected string $key = 'experience';
    protected string $permissionPrefix = 'experience';
    protected string $order = 'sort_order ASC, start_date DESC, id DESC';
    protected array $searchable = ['company', 'role', 'summary'];

    protected array $toggles = ['is_visible' => 'Visible', 'is_featured' => 'Featured'];

    protected array $listColumns = [
        'role' => ['label' => 'Role', 'type' => 'text'],
        'company' => ['label' => 'Company', 'type' => 'text'],
        'start_date' => ['label' => 'Period', 'type' => 'text', 'callback' => [self::class, 'periodCell']],
        'is_visible' => ['label' => 'Visible', 'type' => 'bool'],
    ];

    public static function periodCell(array $row): string
    {
        $range = date_range($row['start_date'] ?? null, $row['end_date'] ?? null, (bool) ($row['is_current'] ?? false));
        return '<span class="text-muted">' . e($range !== '' ? $range : '—') . '</span>';
    }

    protected function description(): string
    {
        return 'Career history shown on the timeline, about page and every CV. Leave dates blank if you prefer not to publish them.';
    }

    public function __construct()
    {
        parent::__construct();
        $this->fields = [
            'company' => ['label' => 'Organisation / company', 'rules' => 'required|max:190', 'required' => true, 'placeholder' => 'e.g. Zamfara State Internal Revenue Service'],
            'role' => ['label' => 'Role / title', 'rules' => 'required|max:190', 'required' => true],
            'employment_type' => ['label' => 'Employment type', 'rules' => 'nullable|max:60', 'placeholder' => 'Full-time, Contract, Freelance'],
            'location' => ['label' => 'Location', 'rules' => 'nullable|max:190'],
            'sector' => ['label' => 'Sector', 'rules' => 'nullable|max:120', 'placeholder' => 'Government, Fintech, Education'],
            'start_date' => ['label' => 'Start date', 'type' => 'date', 'rules' => 'nullable|date'],
            'end_date' => ['label' => 'End date', 'type' => 'date', 'rules' => 'nullable|date', 'hint' => 'Leave blank while this is your current role.'],
            'is_current' => ['label' => 'Current role', 'type' => 'switch', 'side' => true, 'rules' => 'nullable|in:0,1'],
            'summary' => ['label' => 'Summary', 'type' => 'textarea', 'rows' => 4, 'full' => true, 'rules' => 'nullable|max:1200', 'hint' => 'One or two sentences describing your remit.'],
            'highlights' => ['label' => 'Highlights (one per line)', 'type' => 'textarea', 'rows' => 6, 'full' => true, 'rules' => 'nullable', 'hint' => 'Each line becomes a bullet. Write only what you can verify.'],
            'technologies' => ['label' => 'Technologies', 'rules' => 'nullable|max:500', 'placeholder' => 'PHP, Laravel, MySQL, REST API'],
            'company_url' => ['label' => 'Organisation website', 'rules' => 'nullable|url|max:255', 'side' => true],
            'company_logo' => ['label' => 'Organisation logo', 'rules' => 'nullable|max:255', 'side' => true, 'hint' => 'uploads/… path'],
            'sort_order' => ['label' => 'Display order', 'type' => 'number', 'side' => true, 'rules' => 'nullable|integer|min:0'],
            'is_visible' => ['label' => 'Visible on site', 'type' => 'switch', 'side' => true, 'default' => 1, 'rules' => 'nullable|in:0,1'],
            'is_featured' => ['label' => 'Featured', 'type' => 'switch', 'side' => true, 'rules' => 'nullable|in:0,1'],
        ];
    }

    protected function extraIndexData(): array
    {
        return ['singularIcon' => 'briefcase', 'permissionPrefix' => $this->permissionPrefix, 'toggles' => $this->toggles, 'plural' => $this->plural, 'singular' => $this->singular];
    }

    protected function extraFormData(?array $record): array
    {
        return ['permissionPrefix' => $this->permissionPrefix];
    }

    /** Highlights are stored as JSON. */
    protected function prepareForSave(array $data, ?array $previous): array
    {
        $payload = parent::prepareForSave($data, $previous);
        $lines = preg_split('/\r\n|\r|\n/', (string) ($data['highlights'] ?? '')) ?: [];
        $payload['highlights'] = json_encode(array_values(array_filter(array_map('trim', $lines))), JSON_UNESCAPED_UNICODE);
        unset($payload['highlights_lines']);
        $payload['profile_id'] = $this->primaryProfileId();
        return $payload;
    }

    protected function primaryProfileId(): ?int
    {
        $id = app()->db()->scalar('SELECT id FROM profiles ORDER BY is_primary DESC, id LIMIT 1', [], 0);
        return $id ? (int) $id : null;
    }
}
