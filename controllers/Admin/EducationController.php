<?php
/**
 * Education, certifications and achievements manager (tabbed).
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminModule;
use Core\HttpException;

final class EducationController extends AdminModule
{
    protected string $table = 'education';
    protected string $singular = 'education record';
    protected string $plural = 'education';
    protected string $key = 'education';
    protected string $permissionPrefix = 'education';
    protected string $order = 'sort_order ASC, end_year DESC, id DESC';
    protected array $searchable = ['institution', 'qualification', 'field_of_study'];
    protected array $toggles = ['is_visible' => 'Visible'];

    protected array $listColumns = [
        'qualification' => ['label' => 'Qualification', 'type' => 'text'],
        'institution' => ['label' => 'Institution', 'type' => 'text'],
        'end_year' => ['label' => 'Year', 'type' => 'number'],
        'is_visible' => ['label' => 'Visible', 'type' => 'bool'],
    ];

    protected function description(): string
    {
        return 'Degrees, diplomas and training. Add only qualifications you have completed — leave blank until verified.';
    }

    public function __construct()
    {
        parent::__construct();
        $this->fields = [
            'qualification' => ['label' => 'Qualification', 'rules' => 'required|max:190', 'required' => true, 'placeholder' => 'B.Sc. Computer Science'],
            'institution' => ['label' => 'Institution', 'rules' => 'required|max:190', 'required' => true],
            'field_of_study' => ['label' => 'Field of study', 'rules' => 'nullable|max:190'],
            'start_year' => ['label' => 'Start year', 'type' => 'number', 'min' => 1950, 'max' => 2100, 'rules' => 'nullable|integer|min:1950|max:2100'],
            'end_year' => ['label' => 'End year', 'type' => 'number', 'min' => 1950, 'max' => 2100, 'rules' => 'nullable|integer|min:1950|max:2100', 'hint' => 'Leave blank if in progress.'],
            'grade' => ['label' => 'Grade / classification', 'rules' => 'nullable|max:60', 'side' => true],
            'location' => ['label' => 'Location', 'rules' => 'nullable|max:190', 'side' => true],
            'description' => ['label' => 'Notes', 'type' => 'textarea', 'rows' => 3, 'full' => true, 'rules' => 'nullable|max:1000'],
            'logo' => ['label' => 'Institution logo', 'rules' => 'nullable|max:255', 'side' => true],
            'certificate_url' => ['label' => 'Certificate file/URL', 'rules' => 'nullable|max:255', 'side' => true, 'hint' => 'Upload to media, then paste the path.'],
            'sort_order' => ['label' => 'Display order', 'type' => 'number', 'side' => true, 'rules' => 'nullable|integer|min:0'],
            'is_visible' => ['label' => 'Visible', 'type' => 'switch', 'side' => true, 'default' => 1, 'rules' => 'nullable|in:0,1'],
        ];
    }

    public function index(): string
    {
        return $this->tab('education');
    }

    public function certifications(): string
    {
        return $this->tab('certifications');
    }

    public function achievements(): string
    {
        return $this->tab('achievements');
    }

    private function tab(string $tab): string
    {
        $db = app()->db();
        if ($this->isPost()) {
            $this->guardMutation($this->permissionPrefix . '.manage');
            $action = (string) $this->input('_action', 'save');
            $id = (int) $this->input('id', 0);
            $table = match ($tab) {
                'certifications' => 'certifications',
                'achievements' => 'achievements',
                default => 'education',
            };
            $redirect = 'admin/education' . ($tab === 'education' ? '' : '/' . $tab);
            if ($action === 'delete' && $id > 0) {
                $this->snapshot($table, $id, 'Deleted');
                $db->delete($table, 'id = ?', [$id]);
                $this->audit($table . '.delete', $table, $id);
                app()->flushCache();
                flash('success', 'Record deleted.');
                app()->redirect($redirect);
            }

            $input = app()->request()->all();
            $input['is_visible'] = (string) ($input['is_visible'] ?? '0');
            $input['is_featured'] = (string) ($input['is_featured'] ?? '0');
            $rules = $tab === 'certifications'
                ? ['name' => 'required|max:190', 'issuer' => 'required|max:190', 'issue_date' => 'nullable|date', 'expiry_date' => 'nullable|date', 'credential_id' => 'nullable|max:190', 'credential_url' => 'nullable|max:500', 'image' => 'nullable|max:255', 'description' => 'nullable|max:2000', 'sort_order' => 'nullable|integer|min:0', 'is_visible' => 'nullable|in:0,1']
                : ($tab === 'achievements'
                    ? ['title' => 'required|max:190', 'issuer' => 'nullable|max:190', 'achieved_on' => 'nullable|date', 'icon' => 'nullable|max:60', 'link_url' => 'nullable|max:500', 'image' => 'nullable|max:255', 'description' => 'nullable|max:2000', 'sort_order' => 'nullable|integer|min:0', 'is_visible' => 'nullable|in:0,1']
                    : ['qualification' => 'required|max:190', 'institution' => 'required|max:190', 'field_of_study' => 'nullable|max:190', 'start_year' => 'nullable|integer|min:1950|max:2100', 'end_year' => 'nullable|integer|min:1950|max:2100', 'grade' => 'nullable|max:60', 'location' => 'nullable|max:190', 'logo' => 'nullable|max:255', 'certificate_url' => 'nullable|max:255', 'description' => 'nullable|max:2000', 'sort_order' => 'nullable|integer|min:0', 'is_visible' => 'nullable|in:0,1']);
            $validator = \Core\Validator::make($input, $rules);
            if ($validator->fails()) {
                session()->flashErrors($validator->errors());
                session()->flashOldInput($input);
                flash('error', $validator->firstError() ?? 'Please check the form.');
                back(url($redirect));
            }
            $payload = $validator->validated();
            foreach (['start_year', 'end_year', 'sort_order'] as $intField) {
                if (array_key_exists($intField, $payload)) {
                    $payload[$intField] = $payload[$intField] === null || $payload[$intField] === '' ? null : (int) $payload[$intField];
                }
            }
            $payload['is_visible'] = (int) ($payload['is_visible'] ?? 0);
            if (array_key_exists('issue_date', $payload) && $payload['issue_date'] === '') { $payload['issue_date'] = null; }
            if (array_key_exists('expiry_date', $payload) && $payload['expiry_date'] === '') { $payload['expiry_date'] = null; }
            if (array_key_exists('achieved_on', $payload) && $payload['achieved_on'] === '') { $payload['achieved_on'] = null; }
            $payload['profile_id'] = $this->primaryProfileId();
            if ($id > 0) {
                $db->update($table, $payload, 'id = ?', [$id]);
            } else {
                $db->insert($table, $payload);
            }
            $this->audit($table . '.save', $table, $id ?: null);
            app()->flushCache();
            flash('success', 'Saved.');
            app()->redirect($redirect);
        }

        $view = match ($tab) {
            'certifications' => 'education/certifications',
            'achievements' => 'education/achievements',
            default => 'education/index',
        };

        $tabs = [
            'education' => ['label' => 'Education', 'url' => 'admin/education'],
            'certifications' => ['label' => 'Certifications', 'url' => 'admin/education/certifications'],
            'achievements' => ['label' => 'Achievements', 'url' => 'admin/education/achievements'],
        ];

        $data = [
            'tab' => $tab,
            'tabs' => $tabs,
            'records' => $db->select('SELECT * FROM ' . $table . ' ORDER BY sort_order, id'),
            'profile' => $db->first('SELECT * FROM profiles ORDER BY is_primary DESC, id LIMIT 1') ?? [],
        ];

        return $this->page($view, $data, [
            'title' => 'Education & credentials',
            'subtitle' => 'Qualifications, certifications and achievements used on the site and in CVs.',
        ], [['label' => 'Education']]);
    }

    private function primaryProfileId(): ?int
    {
        $id = app()->db()->scalar('SELECT id FROM profiles ORDER BY is_primary DESC, id LIMIT 1', [], 0);
        return $id ? (int) $id : null;
    }

    protected function extraIndexData(): array
    {
        return ['singularIcon' => 'graduation', 'permissionPrefix' => $this->permissionPrefix, 'toggles' => $this->toggles, 'plural' => 'education records', 'singular' => 'education record'];
    }
}
