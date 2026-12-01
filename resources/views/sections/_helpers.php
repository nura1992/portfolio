<?php
/**
 * Shared helpers available to every section renderer.
 *
 * @var array $section The section row (with decoded settings + items)
 */

if (!function_exists('section_style_class')) {
    function section_style_class(array $section, string $extra = ''): string
    {
        $style = (string) ($section['background_style'] ?? 'light');
        $classes = ['section'];
        $classes[] = match ($style) {
            'navy', 'dark' => 'section--navy',
            'muted', 'grey' => 'section--muted',
            'grid' => 'section--grid-bg',
            default => '',
        };
        if ($style === 'grid') {
            $classes[] = 'section--grid-bg';
        }
        if ($extra !== '') {
            $classes[] = $extra;
        }
        return trim(implode(' ', array_filter($classes)));
    }
}

if (!function_exists('section_button')) {
    /**
     * Render a section CTA button. Button style/label/url are dashboard fields.
     */
    function section_button(array $section, bool $secondary = false): string
    {
        if ($secondary) {
            $label = trim((string) ($section['secondary_button_label'] ?? ''));
            $href = trim((string) ($section['secondary_button_url'] ?? ''));
            $style = 'ghost';
        } else {
            $label = trim((string) ($section['button_label'] ?? ''));
            $href = trim((string) ($section['button_url'] ?? ''));
            $style = (string) ($section['button_style'] ?? 'primary');
        }
        if ($label === '' || $href === '') {
            return '';
        }
        $isDark = in_array((string) ($section['background_style'] ?? ''), ['navy', 'dark'], true);
        $class = match ($style) {
            'secondary' => 'btn--secondary',
            'ghost' => $isDark ? 'btn--outline-light' : 'btn--ghost',
            'white' => 'btn--white',
            'outline' => 'btn--outline-light',
            default => 'btn--primary',
        };
        $external = preg_match('#^https?://#i', $href) === 1;
        if (!$external && !str_starts_with($href, 'mailto:') && !str_starts_with($href, 'tel:')) {
            $href = url(ltrim($href, '/'));
        }
        return '<a class="btn ' . e($class) . '" href="' . e($href) . '"' . ($external ? ' target="_blank" rel="noopener"' : '') . '>' . e($label) . (str_starts_with($style, 'primary') ? icon('arrow-right') : '') . '</a>';
    }
}

if (!function_exists('section_head')) {
    /**
     * Section heading block. Every heading/eyebrow/subheading is editable.
     */
    function section_head(array $section, bool $center = false): string
    {
        $eyebrow = trim((string) ($section['eyebrow'] ?? ''));
        $heading = trim((string) ($section['heading'] ?? ''));
        $sub = trim((string) ($section['subheading'] ?? ''));
        if ($eyebrow === '' && $heading === '' && $sub === '') {
            return '';
        }
        $html = '<div class="section-head' . ($center ? ' section-head--center' : '') . '" data-reveal>';
        if ($eyebrow !== '') {
            $html .= '<span class="eyebrow">' . e($eyebrow) . '</span>';
        }
        if ($heading !== '') {
            $html .= '<h2>' . e($heading) . '</h2>';
        }
        if ($sub !== '') {
            $html .= '<p>' . e($sub) . '</p>';
        }
        $html .= '</div>';
        return $html;
    }
}

if (!function_exists('section_image')) {
    function section_image(array $section, string $fallback = 'assets/img/profile-placeholder.svg'): string
    {
        $image = trim((string) ($section['image'] ?? ''));
        return media_url($image !== '' ? $image : $fallback);
    }
}

if (!function_exists('tag_list')) {
    /** Split a comma-separated technology string into chips. */
    function tag_list(?string $list, int $limit = 4): array
    {
        if (!$list) {
            return [];
        }
        $items = array_filter(array_map('trim', explode(',', $list)));
        return array_slice($items, 0, $limit);
    }
}
