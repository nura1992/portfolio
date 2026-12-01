<?php
/**
 * CV builder: multiple versions, section selection & ordering, template and
 * accent colour, live HTML preview, PDF download and public link.
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;

final class CvsController extends AdminController
{
    protected string $activeKey = 'cvs';

    public function index(): string
    {
        $cvService = app()->get('cv');
        $profiles = $cvService->profiles(false);

        return $this->page('cvs/index', [
            'profiles' => $profiles,
            'templates' => $cvService->templates(),
        ], [
            'title' => 'CV builder',
            'subtitle' => 'Each version is assembled from the same verified profile, experience, projects and skills — tailored for a specific role.',
            'actions' => [['label' => 'New CV version', 'url' => url('admin/cvs/create'), 'icon' => 'plus']],
        ], [['label' => 'CV builder']]);
    }

    public function create(): string
    {
        if ($this->isPost()) {
            return $this->store(null);
        }
        return $this->formPage(null);
    }

    public function edit(?string $id = null): string
    {
        $profile = $this->find((int) $id);
        if ($this->isPost()) {
            return $this->store($profile);
        }
        return $this->formPage($profile);
    }

    private function formPage(?array $profile): string
    {
        $cvService = app()->get('cv');
        $db = app()->db();
        $sections = $profile !== null
            ? $db->select('SELECT * FROM cv_sections WHERE cv_profile_id = ? ORDER BY sort_order, id', [(int) $profile['id']])
            : [];
        $defaults = $profile ?? [
            'template' => 'modern',
            'accent_color' => '#2563eb',
            'is_public' => 1,
            'is_default' => 0,
        ];
        $state = $this->formState($defaults);

        $sectionOptions = [];
        foreach ($cvService->availableSectionTypes() as $type => $meta) {
            $sectionOptions[$type] = $meta['label'];
        }

        return $this->page('cvs/form', [
            'profile' => $profile,
            'values' => $state['old'],
            'errors' => $state['errors'],
            'templates' => $cvService->templates(),
            'sections' => $sections,
            'sectionOptions' => $sectionOptions,
            'counts' => $cvService->availableCounts(),
            'defaultSkeleton' => $cvService->defaultSectionSkeleton(),
        ], [
            'title' => $profile !== null ? 'Edit — ' . $profile['name'] : 'New CV version',
            'subtitle' => $profile !== null ? 'Tailor the sections, template and summary for this application.' : 'Give the version a name — for example “PHP Developer”.',
            'actions' => array_values(array_filter([
                ['label' => 'Back to CVs', 'url' => url('admin/cvs'), 'icon' => 'arrow-up-right', 'variant' => 'ghost'],
                $profile !== null ? ['label' => 'Open public CV', 'url' => url('cv/' . $profile['slug']), 'icon' => 'eye', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'] : null,
                $profile !== null ? ['label' => 'Download PDF', 'url' => url('admin/cvs/pdf/' . (int) $profile['id']), 'icon' => 'download', 'variant' => 'navy'] : null,
            ])),
        ], [['label' => 'CV builder', 'url' => 'admin/cvs'], ['label' => $profile !== null ? 'Edit' : 'New']]);
    }

    private function store(?array $profile): string
    {
        $this->guardMutation('cv.manage');
        $data = $this->validateOrReturn([
            'name' => 'required|max:190',
            'slug' => 'nullable|max:190',
            'headline' => 'nullable|max:255',
            'summary' => 'nullable',
            'template' => 'required|max:40',
            'accent_color' => 'nullable|max:20',
            'meta_title' => 'nullable|max:190',
        ], ['name' => 'CV name'], url('admin/cvs'));

        $db = app()->db();
        $id = $profile !== null ? (int) $profile['id'] : 0;
        $slug = trim((string) ($data['slug'] ?? ''));
        $slug = $slug !== '' ? str_slug($slug) : str_slug($data['name']);
        $slug = unique_slug($slug, static fn (string $c): bool => $db->first('SELECT id FROM cv_profiles WHERE slug = ? AND id <> ?', [$c, $id]) !== null);

        $payload = [
            'name' => $data['name'],
            'slug' => $slug,
            'headline' => $data['headline'] ?? '',
            'summary' => $data['summary'] ?? '',
            'template' => $data['template'],
            'accent_color' => $data['accent_color'] ?? '#2563eb',
            'is_public' => (int) ($this->input('is_public', '0') === '1'),
            'is_default' => (int) ($this->input('is_default', '0') === '1'),
            'target_role' => (string) $this->input('target_role', ''),
            'meta_title' => $data['meta_title'] ?? '',
            'profile_id' => (int) app()->db()->scalar('SELECT id FROM profiles ORDER BY is_primary DESC, id LIMIT 1', [], 0) ?: null,
            'updated_at' => date('Y-m-d H:i:s'),
        ];

        if ($payload['is_default'] === 1) {
            $db->execute('UPDATE cv_profiles SET is_default = 0');
        }

        if ($id > 0) {
            $this->snapshot('cv_profile', $id, 'Before edit');
            $db->update('cv_profiles', $payload, 'id = ?', [$id]);
            $this->audit('cv.update', 'cv_profile', $id, ['name' => $payload['name']]);
        } else {
            $payload['created_at'] = date('Y-m-d H:i:s');
            $id = $db->insert('cv_profiles', $payload);
            $this->audit('cv.create', 'cv_profile', $id, ['name' => $payload['name']]);
            // Seed the default section skeleton so the builder is usable immediately.
            foreach (app()->get('cv')->defaultSectionSkeleton() as $index => $section) {
                $db->insert('cv_sections', [
                    'cv_profile_id' => $id,
                    'type' => $section['type'],
                    'title' => $section['title'],
                    'sort_order' => $index + 1,
                    'is_visible' => 1,
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
            }
        }
        app()->flushCache();
        flash('success', 'CV version saved.');
        app()->redirect('admin/cvs/edit/' . $id);
        return '';
    }

    /* ------------------------------------------------------------------ */
    /* Sections                                                           */
    /* ------------------------------------------------------------------ */

    public function sections(?string $id = null): string
    {
        $profile = $this->find((int) $id);
        $db = app()->db();

        if ($this->isPost()) {
            $this->guardMutation('cv.manage');
            $action = (string) $this->input('cv_action', 'save');

            if ($action === 'delete') {
                $sectionId = (int) $this->input('section_id', 0);
                $db->delete('cv_sections', 'id = ? AND cv_profile_id = ?', [$sectionId, (int) $profile['id']]);
                $this->audit('cv_section.delete', 'cv_section', $sectionId);
                flash('success', 'Section removed.');
                app()->redirect('admin/cvs/sections/' . (int) $profile['id']);
            }

            if ($action === 'move') {
                $sectionId = (int) $this->input('section_id', 0);
                $direction = (string) $this->input('direction', 'up');
                $sections = $db->select('SELECT id FROM cv_sections WHERE cv_profile_id = ? ORDER BY sort_order, id', [(int) $profile['id']]);
                $ids = array_map(static fn ($s) => (int) $s['id'], $sections);
                $index = array_search($sectionId, $ids, true);
                $swap = $direction === 'up' ? $index - 1 : $index + 1;
                if ($index !== false && $swap >= 0 && $swap < count($ids)) {
                    [$ids[$index], $ids[$swap]] = [$ids[$swap], $ids[$index]];
                }
                foreach ($ids as $order => $sid) {
                    $db->update('cv_sections', ['sort_order' => $order + 1], 'id = ?', [$sid]);
                }
                $this->audit('cv_section.reorder', 'cv_profile', (int) $profile['id']);
                app()->flushCache();
                flash('success', 'Section order saved.');
                app()->redirect('admin/cvs/sections/' . (int) $profile['id']);
            }

            // save = add a new section
            $type = (string) $this->input('type', 'summary');
            $title = trim((string) $this->input('title', ''));
            $allowed = array_keys(app()->get('cv')->availableSectionTypes());
            if (!in_array($type, $allowed, true)) {
                flash('error', 'Choose a valid section type.');
                back(url('admin/cvs/sections/' . (int) $profile['id']));
            }
            $sort = (int) $db->scalar('SELECT COALESCE(MAX(sort_order),0)+1 FROM cv_sections WHERE cv_profile_id = ?', [(int) $profile['id']], 1);
            $db->insert('cv_sections', [
                'cv_profile_id' => (int) $profile['id'],
                'type' => $type,
                'title' => $title !== '' ? $title : app()->get('cv')->availableSectionTypes()[$type]['label'],
                'sort_order' => $sort,
                'is_visible' => 1,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
            $this->audit('cv_section.create', 'cv_profile', (int) $profile['id'], ['type' => $type]);
            app()->flushCache();
            flash('success', 'Section added.');
            app()->redirect('admin/cvs/sections/' . (int) $profile['id']);
        }

        $sections = $db->select('SELECT * FROM cv_sections WHERE cv_profile_id = ? ORDER BY sort_order, id', [(int) $profile['id']]);
        foreach ($sections as &$section) {
            $section['item_count'] = (int) $db->scalar('SELECT COUNT(*) FROM cv_section_items WHERE cv_section_id = ?', [(int) $section['id']], 0);
        }
        unset($section);

        return $this->page('cvs/sections', [
            'profile' => $profile,
            'sections' => $sections,
            'types' => app()->get('cv')->availableSectionTypes(),
        ], [
            'title' => 'CV sections — ' . $profile['name'],
            'subtitle' => 'Choose what appears, in which order.',
            'actions' => [
                ['label' => 'Edit CV settings', 'url' => url('admin/cvs/edit/' . (int) $profile['id']), 'icon' => 'settings', 'variant' => 'ghost'],
                ['label' => 'Public CV', 'url' => url('cv/' . $profile['slug']), 'icon' => 'eye', 'variant' => 'ghost', 'attrs' => 'target="_blank" rel="noopener"'],
            ],
        ], [['label' => 'CV builder', 'url' => 'admin/cvs'], ['label' => $profile['name'], 'url' => 'admin/cvs/edit/' . (int) $profile['id']], ['label' => 'Sections']]);
    }

    /** Choose which individual records appear inside a CV section. */
    public function items(?string $id = null): string
    {
        $sectionId = (int) $id;
        $db = app()->db();
        $section = $db->first('SELECT * FROM cv_sections WHERE id = ?', [$sectionId]);
        if ($section === null) {
            throw new HttpException(404, 'CV section not found');
        }
        $profile = $this->find((int) $section['cv_profile_id']);
        $cvService = app()->get('cv');
        $type = (string) $section['type'];

        if ($this->isPost()) {
            $this->guardMutation('cv.manage');
            $selected = (array) $this->input('selected', []);
            $db->delete('cv_section_items', 'cv_section_id = ?', [$sectionId]);
            $order = 1;
            foreach ($selected as $raw) {
                $parts = explode(':', (string) $raw);
                $recordId = (int) ($parts[1] ?? 0);
                if ($recordId <= 0) { continue; }
                $column = match ($type) {
                    'experience' => 'experience_id',
                    'projects' => 'project_id',
                    'skills' => 'skill_id',
                    'education' => 'education_id',
                    'certifications' => 'certification_id',
                    'achievements' => 'achievement_id',
                    default => null,
                };
                if ($column === null) { continue; }
                $db->insert('cv_section_items', [
                    'cv_section_id' => $sectionId,
                    $column => $recordId,
                    'sort_order' => $order++,
                ]);
            }
            $this->audit('cv_section.items', 'cv_section', $sectionId, ['count' => $order - 1]);
            app()->flushCache();
            flash('success', 'Selection saved.');
            app()->redirect('admin/cvs/items/' . $sectionId);
        }

        $available = $cvService->availableRecords($type);
        $selectedIds = [];
        foreach ($db->select('SELECT * FROM cv_section_items WHERE cv_section_id = ? ORDER BY sort_order, id', [$sectionId]) as $item) {
            $selectedIds[] = (int) $item['experience_id'] + (int) $item['project_id'] + (int) $item['skill_id'] + (int) $item['education_id'] + (int) $item['certification_id'] + (int) $item['achievement_id'];
        }

        return $this->page('cvs/items', [
            'profile' => $profile,
            'section' => $section,
            'available' => $available,
            'selectedIds' => $selectedIds,
        ], [
            'title' => 'Select records — ' . $section['title'],
            'subtitle' => $profile['name'] . ' · ' . count($selectedIds) . ' selected of ' . count($available),
            'actions' => [['label' => 'Back to sections', 'url' => url('admin/cvs/sections/' . (int) $profile['id']), 'icon' => 'arrow-up-right', 'variant' => 'ghost']],
        ], [['label' => 'CV builder', 'url' => 'admin/cvs'], ['label' => $profile['name'], 'url' => 'admin/cvs/edit/' . (int) $profile['id']], ['label' => 'Select records']]);
    }

    /** HTML preview page (rendered exactly like the PDF). */
    public function preview(?string $id = null): string
    {
        $profile = $this->find((int) $id);
        $data = app()->get('cv')->build($profile);
        $html = app()->view()->render('cv/pdf', ['data' => $data] + $data);

        return $this->page('cvs/preview', [
            'profile' => $profile,
            'html' => $html,
        ], [
            'title' => 'Preview — ' . $profile['name'],
            'subtitle' => 'This is exactly what the PDF renderer receives.',
            'actions' => [
                ['label' => 'Download PDF', 'url' => url('admin/cvs/pdf/' . (int) $profile['id']), 'icon' => 'download'],
                ['label' => 'Back to CV', 'url' => url('admin/cvs/edit/' . (int) $profile['id']), 'icon' => 'arrow-up-right', 'variant' => 'ghost'],
            ],
        ], [['label' => 'CV builder', 'url' => 'admin/cvs'], ['label' => $profile['name'], 'url' => 'admin/cvs/edit/' . (int) $profile['id']], ['label' => 'Preview']]);
    }

    /** Admin-triggered PDF bytes. */
    public function pdf(?string $id = null): string
    {
        $profile = $this->find((int) $id);
        if (!can('cv.generate')) {
            throw new HttpException(403, 'You cannot generate PDFs.');
        }
        $cvService = app()->get('cv');
        try {
            $data = $cvService->build($profile);
            $html = $cvService->renderHtml(['data' => $data] + $data);
            $binary = $cvService->pdf($html);
        } catch (\Throwable $e) {
            app()->log()->error('Admin CV PDF failed: ' . $e->getMessage());
            flash('error', 'PDF generation failed: ' . $e->getMessage());
            back(url('admin/cvs/edit/' . (int) $profile['id']));
        }
        $cvService->recordDownload((int) $profile['id'], 'pdf-admin');
        $this->audit('cv.download', 'cv_profile', (int) $profile['id']);
        app()->response()->pdf($binary, str_slug((string) $profile['name']) . '.pdf');
        return '';
    }

    public function delete(?string $id = null): string
    {
        $this->guardMutation('cv.delete');
        $profile = $this->find((int) $id);
        if ((int) $profile['is_default'] === 1) {
            flash('error', 'Set another version as default before deleting this one.');
            back(url('admin/cvs'));
        }
        app()->db()->delete('cv_profiles', 'id = ?', [(int) $profile['id']]);
        $this->audit('cv.delete', 'cv_profile', (int) $profile['id']);
        app()->flushCache();
        flash('success', 'CV version deleted.');
        app()->redirect('admin/cvs');
        return '';
    }

    private function find(int $id): array
    {
        $db = app()->db();
        $row = $db->first('SELECT * FROM cv_profiles WHERE id = ?', [$id]);
        if ($row === null) {
            throw new HttpException(404, 'CV version not found');
        }
        return $row;
    }
}
