<?php
/**
 * Public CV: versions list, online preview, PDF generation and download.
 */

declare(strict_types=1);

namespace Controllers\Public;

use Core\Controller;
use Core\HttpException;

final class CvController extends Controller
{
    public function index(): string
    {
        $page = app()->get('cms')->pageBySlug('/cv');
        if ($page === null) {
            throw new HttpException(404);
        }
        app()->get('analytics')->record('/cv', (int) $page['id']);
        return $this->renderPage($page);
    }

    public function show(string $slug): string
    {
        $cvService = app()->get('cv');
        $profile = $cvService->find($slug);
        if ($profile === null || (!(int) $profile['is_public'] && !auth()->check())) {
            $this->notFound('CV not found');
        }
        $data = $cvService->build($profile);
        $cvService->recordView((int) $profile['id']);
        return $this->renderView('public/cv-preview', $data, [
            'title' => $profile['meta_title'] ?: ($profile['name'] . ' — Curriculum Vitae'),
            'description' => $profile['summary'] ?? '',
            'canonical' => url('cv/' . $profile['slug']),
            'bodyClass' => 'page-cv',
            'page' => ['slug' => '/cv/' . $slug, 'title' => $profile['name']],
        ]);
    }

    public function download(string $slug = ''): string
    {
        $cvService = app()->get('cv');
        if ($slug === '' || $slug === 'download') {
            $profile = $cvService->defaultProfile() ?? $cvService->find((string) setting('site.default_cv', ''));
        } else {
            $profile = $cvService->find($slug);
        }
        if ($profile === null || (!(int) $profile['is_public'] && !auth()->check())) {
            $this->notFound('CV not found');
        }
        return $this->generate($profile, false);
    }

    /** Inline PDF preview (opens in browser tab). */
    public function preview(string $slug): string
    {
        $cvService = app()->get('cv');
        $profile = $cvService->find($slug);
        if ($profile === null) {
            $this->notFound('CV not found');
        }
        return $this->generate($profile, true);
    }

    private function generate(array $profile, bool $inline): string
    {
        $cvService = app()->get('cv');
        try {
            $data = $cvService->build($profile);
            $html = $cvService->renderHtml(['data' => $data, 'inline' => $inline]);
            $pdf = $cvService->pdf($html);
        } catch (\Throwable $e) {
            app()->log()->error('CV PDF generation failed: ' . $e->getMessage());
            if (auth()->check()) {
                app()->response()->html(app()->view()->render('errors/500', ['message' => 'PDF generation failed: ' . $e->getMessage()]), 500);
            }
            $this->notFound('The PDF could not be generated. Please try again later.');
        }

        $cvService->recordDownload((int) $profile['id']);
        app()->get('analytics')->logDownload('cv:' . $profile['slug']);
        $filename = str_slug((string) ($data['master']['full_name'] ?? 'cv') . '-' . $profile['name']) . '.pdf';

        $path = config('paths.storage') . '/cv-' . $profile['slug'] . '.pdf';
        @file_put_contents($path, $pdf);

        app()->response()->pdf($pdf, $filename, $inline);
    }
}
