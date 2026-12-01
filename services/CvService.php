<?php
/**
 * CV data assembly and PDF generation (Dompdf).
 *
 * A CV profile references reusable records (experiences, projects, skills,
 * education, certifications, achievements) through cv_section_items so the
 * same master data can feed role-specific CV versions.
 *
 * @package NuraPortfolio\Services
 */

declare(strict_types=1);

namespace Services;

use Core\Database;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;

final class CvService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function profiles(bool $publicOnly = true): array
    {
        $sql = 'SELECT * FROM cv_profiles';
        if ($publicOnly) {
            $sql .= ' WHERE is_public = 1';
        }
        $sql .= ' ORDER BY is_default DESC, name ASC';
        return $this->db->select($sql);
    }

    public function find(string $slugOrId): ?array
    {
        if (ctype_digit((string) $slugOrId)) {
            return $this->db->first('SELECT * FROM cv_profiles WHERE id = ?', [(int) $slugOrId]);
        }
        return $this->db->first('SELECT * FROM cv_profiles WHERE slug = ?', [(string) $slugOrId]);
    }

    public function defaultProfile(): ?array
    {
        $profile = $this->db->first('SELECT * FROM cv_profiles WHERE is_default = 1 ORDER BY id LIMIT 1');
        if ($profile === null) {
            $profile = $this->db->first('SELECT * FROM cv_profiles WHERE is_public = 1 ORDER BY id LIMIT 1');
        }
        return $profile;
    }

    /**
     * Build the complete data structure used by both the HTML preview and the PDF.
     */
    public function build(array $cvProfile): array
    {
        $master = $this->db->first('SELECT * FROM profiles WHERE is_primary = 1 ORDER BY id LIMIT 1')
            ?? $this->db->first('SELECT * FROM profiles ORDER BY id LIMIT 1')
            ?? [];

        $sections = $this->db->select(
            'SELECT * FROM cv_sections WHERE cv_profile_id = ? AND is_visible = 1 ORDER BY sort_order, id',
            [(int) $cvProfile['id']]
        );

        $result = [];
        foreach ($sections as $section) {
            $type = (string) $section['type'];
            $items = $this->db->select(
                'SELECT * FROM cv_section_items WHERE cv_section_id = ? ORDER BY sort_order, id',
                [(int) $section['id']]
            );
            $resolved = [];
            foreach ($items as $item) {
                $record = $this->resolveItem($type, $item);
                if ($record !== null) {
                    $resolved[] = $record;
                }
            }
            $section['items'] = $resolved;
            $result[] = $section;
        }

        $social = $this->db->select('SELECT * FROM social_links WHERE is_visible = 1 ORDER BY sort_order');

        return [
            'cv' => $cvProfile,
            'master' => $master,
            'sections' => $result,
            'social' => $social,
            'generated_at' => date('Y-m-d'),
        ];
    }

    private function resolveItem(string $type, array $item): ?array
    {
        switch ($type) {
            case 'experience':
                if ($item['experience_id'] === null) {
                    break;
                }
                $exp = $this->db->first('SELECT * FROM experiences WHERE id = ? AND is_visible = 1', [(int) $item['experience_id']]);
                if ($exp === null) {
                    return null;
                }
                $exp['highlights'] = json_decode((string) ($exp['highlights'] ?? '[]'), true) ?: [];
                return $exp;
            case 'project':
            case 'projects':
                if ($item['project_id'] === null) {
                    break;
                }
                $project = $this->db->first('SELECT * FROM projects WHERE id = ? AND is_published = 1', [(int) $item['project_id']]);
                if ($project === null) {
                    return null;
                }
                $project['features'] = json_decode((string) ($project['features'] ?? '[]'), true) ?: [];
                return $project;
            case 'skills':
                if ($item['skill_id'] === null) {
                    break;
                }
                return $this->db->first('SELECT s.*, c.name AS category_name FROM skills s LEFT JOIN skill_categories c ON c.id = s.category_id WHERE s.id = ? AND s.is_visible = 1', [(int) $item['skill_id']]);
            case 'education':
                if ($item['education_id'] === null) {
                    break;
                }
                return $this->db->first('SELECT * FROM education WHERE id = ? AND is_visible = 1', [(int) $item['education_id']]);
            case 'certifications':
                if ($item['certification_id'] === null) {
                    break;
                }
                return $this->db->first('SELECT * FROM certifications WHERE id = ? AND is_visible = 1', [(int) $item['certification_id']]);
            case 'achievements':
                if ($item['achievement_id'] === null) {
                    break;
                }
                return $this->db->first('SELECT * FROM achievements WHERE id = ? AND is_visible = 1', [(int) $item['achievement_id']]);
            case 'custom':
            case 'languages':
            case 'summary':
                return [
                    'custom_title' => $item['custom_title'],
                    'custom_subtitle' => $item['custom_subtitle'],
                    'custom_body' => $item['custom_body'],
                ];
        }
        return null;
    }

    /** Render the HTML that Dompdf converts. */
    public function renderHtml(array $data): string
    {
        return app()->view()->render('cv/pdf', $data);
    }

    /** Generate the PDF binary. */
    public function pdf(string $html, array $options = []): string
    {
        if (!class_exists(Dompdf::class)) {
            throw new RuntimeException('The PDF library is not installed. Run composer install or restore the bundled vendor folder.');
        }

        $fontDir = config('paths.storage') . '/dompdf';
        if (!is_dir($fontDir)) {
            @mkdir($fontDir, 0775, true);
        }

        $dompdfOptions = new Options();
        $dompdfOptions->setChroot([config('paths.storage'), config('paths.uploads'), config('paths.root')]);
        $dompdfOptions->setFontDir($fontDir);
        $dompdfOptions->setFontCache($fontDir);
        $dompdfOptions->setTempDir(config('paths.storage') . '/tmp');
        $dompdfOptions->setIsRemoteEnabled(false);
        $dompdfOptions->setIsHtml5ParserEnabled(true);
        $dompdfOptions->setDefaultPaperSize('A4');
        $dompdfOptions->setDpi(150);

        $dompdf = new Dompdf($dompdfOptions);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper((string) ($options['paper'] ?? 'A4'), (string) ($options['orientation'] ?? 'portrait'));
        $dompdf->render();
        return (string) $dompdf->output();
    }

    public function recordDownload(int $cvProfileId, string $format = 'pdf'): void
    {
        try {
            $this->db->execute('UPDATE cv_profiles SET downloads = downloads + 1 WHERE id = ?', [$cvProfileId]);
            $this->db->insert('cv_downloads', [
                'cv_profile_id' => $cvProfileId,
                'ip_address' => app()->request()->ip(),
                'user_agent' => mb_substr(app()->request()->userAgent(), 0, 255),
                'format' => $format,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
        }
    }

    public function recordView(int $cvProfileId): void
    {
        try {
            $this->db->execute('UPDATE cv_profiles SET views = views + 1 WHERE id = ?', [$cvProfileId]);
        } catch (\Throwable) {
        }
    }

    public function templates(): array
    {
        return $this->db->select('SELECT * FROM cv_templates WHERE is_active = 1 ORDER BY sort_order, id');
    }

    /** Section types that can be added to a CV version. */
    public function availableSectionTypes(): array
    {
        return [
            'summary' => ['label' => 'Professional summary', 'source' => null],
            'experience' => ['label' => 'Professional experience', 'source' => 'experiences'],
            'projects' => ['label' => 'Selected projects', 'source' => 'projects'],
            'skills' => ['label' => 'Technical skills', 'source' => 'skills'],
            'education' => ['label' => 'Education', 'source' => 'education'],
            'certifications' => ['label' => 'Certifications', 'source' => 'certifications'],
            'achievements' => ['label' => 'Achievements', 'source' => 'achievements'],
            'languages' => ['label' => 'Languages', 'source' => null],
            'custom' => ['label' => 'Custom content', 'source' => null],
        ];
    }

    /** Default section skeleton created for a brand-new CV version. */
    public function defaultSectionSkeleton(): array
    {
        return [
            ['type' => 'summary', 'title' => 'Professional summary'],
            ['type' => 'experience', 'title' => 'Professional experience'],
            ['type' => 'projects', 'title' => 'Selected projects'],
            ['type' => 'skills', 'title' => 'Technical skills'],
            ['type' => 'education', 'title' => 'Education'],
            ['type' => 'certifications', 'title' => 'Certifications'],
        ];
    }

    /** Count records available for each CV source table. */
    public function availableCounts(): array
    {
        return [
            'experiences' => (int) $this->db->scalar('SELECT COUNT(*) FROM experiences WHERE is_visible = 1', [], 0),
            'projects' => (int) $this->db->scalar('SELECT COUNT(*) FROM projects WHERE is_published = 1', [], 0),
            'skills' => (int) $this->db->scalar('SELECT COUNT(*) FROM skills WHERE is_visible = 1', [], 0),
            'education' => (int) $this->db->scalar('SELECT COUNT(*) FROM education WHERE is_visible = 1', [], 0),
            'certifications' => (int) $this->db->scalar('SELECT COUNT(*) FROM certifications WHERE is_visible = 1', [], 0),
            'achievements' => (int) $this->db->scalar('SELECT COUNT(*) FROM achievements WHERE is_visible = 1', [], 0),
        ];
    }

    /** Selectable records for a CV section type. */
    public function availableRecords(string $type): array
    {
        return match ($type) {
            'experience' => $this->db->select('SELECT id, role AS title, company AS subtitle, CONCAT(start_date, " → ", COALESCE(end_date, "present")) AS meta FROM experiences ORDER BY sort_order, start_date DESC'),
            'projects' => $this->db->select('SELECT id, title, organization AS subtitle, technologies AS meta FROM projects ORDER BY is_featured DESC, display_order'),
            'skills' => $this->db->select('SELECT s.id, s.name AS title, c.name AS subtitle, CONCAT(s.level, "%") AS meta FROM skills s LEFT JOIN skill_categories c ON c.id = s.category_id ORDER BY s.sort_order, s.name'),
            'education' => $this->db->select('SELECT id, qualification AS title, institution AS subtitle, CONCAT(COALESCE(start_year, ""), "–", COALESCE(end_year, "")) AS meta FROM education ORDER BY sort_order, end_year DESC'),
            'certifications' => $this->db->select('SELECT id, name AS title, issuer AS subtitle, issue_date AS meta FROM certifications ORDER BY sort_order'),
            'achievements' => $this->db->select('SELECT id, title, issuer AS subtitle, achieved_on AS meta FROM achievements ORDER BY is_featured DESC, sort_order'),
            default => [],
        };
    }
}
