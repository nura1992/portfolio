<?php
/**
 * Catalogue of every available section type, its icon, description and the
 * editable settings it supports. The admin section editor renders its form
 * from this registry, so adding a new section type only requires an entry here
 * plus a matching renderer in resources/views/sections/.
 *
 * @package NuraPortfolio\Services
 */

declare(strict_types=1);

namespace Services;

final class SectionRegistry
{
    /**
     * @return array<string, array{label: string, description: string, icon: string, group: string, settings: array<string, array<string, mixed>>, items: bool, item_fields: array<string, array<string, mixed>>}>
     */
    public static function all(): array
    {
        $text = ['type' => 'text'];
        $richText = ['type' => 'textarea', 'rows' => 6];
        $media = ['type' => 'media'];
        $url = ['type' => 'text'];
        $switch = ['type' => 'switch'];

        return [
            'hero' => [
                'label' => 'Hero banner',
                'description' => 'Full-width headline, sub-copy, call-to-action buttons and an optional visual card.',
                'icon' => 'sparkles',
                'group' => 'Headers',
                'items' => false,
                'settings' => [
                    'badge' => $text + ['label' => 'Badge text', 'hint' => 'Small pill above the headline.'],
                    'headline' => $text + ['label' => 'Headline (supports <span class="grad">gradient</span>)'],
                    'subheading' => $richText + ['label' => 'Sub-heading'],
                    'primary_label' => $text + ['label' => 'Primary button label'],
                    'primary_url' => $url + ['label' => 'Primary button URL'],
                    'secondary_label' => $text + ['label' => 'Secondary button label'],
                    'secondary_url' => $url + ['label' => 'Secondary button URL'],
                    'image' => $media + ['label' => 'Hero image / portrait'],
                    'show_card' => $switch + ['label' => 'Show the floating profile card'],
                    'card_name' => $text + ['label' => 'Card name'],
                    'card_role' => $text + ['label' => 'Card role'],
                    'card_code' => $text + ['label' => 'Card code snippet'],
                    'trust' => $richText + ['label' => 'Trust line', 'hint' => 'One item per line, e.g. “Government revenue systems”.'],
                ],
                'item_fields' => [],
            ],
            'stats' => [
                'label' => 'Statistics band',
                'description' => 'Numeric proof points pulled from the statistics table.',
                'icon' => 'trend',
                'group' => 'Proof',
                'items' => false,
                'settings' => [
                    'limit' => ['type' => 'number', 'label' => 'How many stats', 'default' => 4],
                    'variant' => ['type' => 'select', 'label' => 'Style', 'options' => ['navy' => 'Navy band', 'light' => 'Light cards']],
                ],
                'item_fields' => [],
            ],
            'page_header' => [
                'label' => 'Page header',
                'description' => 'Compact page title band with breadcrumb.',
                'icon' => 'layout',
                'group' => 'Headers',
                'items' => false,
                'settings' => [
                    'eyebrow' => $text + ['label' => 'Eyebrow'],
                    'headline' => $text + ['label' => 'Headline'],
                    'subheading' => $richText + ['label' => 'Sub-heading'],
                ],
                'item_fields' => [],
            ],
            'intro_split' => [
                'label' => 'Intro split (text + media)',
                'description' => 'Two-column introduction with copy on one side and an image on the other.',
                'icon' => 'split',
                'group' => 'Content',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'body' => $richText + ['label' => 'Body copy'],
                    'image' => $media + ['label' => 'Image'],
                    'button_label' => $text + ['label' => 'Button label'],
                    'button_url' => $url + ['label' => 'Button URL'],
                    'reverse' => $switch + ['label' => 'Reverse the columns'],
                    'checklist' => $richText + ['label' => 'Checklist', 'hint' => 'One item per line.'],
                ],
                'item_fields' => [],
            ],
            'rich_text' => [
                'label' => 'Rich text',
                'description' => 'Formatted article content with a heading.',
                'icon' => 'align-left',
                'group' => 'Content',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'body' => $richText + ['label' => 'Body (HTML allowed: p, ul, li, strong, a, h3, blockquote)'],
                    'width' => ['type' => 'select', 'label' => 'Width', 'options' => ['narrow' => 'Narrow', 'wide' => 'Wide']],
                ],
                'item_fields' => [],
            ],
            'bio' => [
                'label' => 'Biography',
                'description' => 'Profile photo, summary and quick facts from the master profile.',
                'icon' => 'user',
                'group' => 'Content',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'show_facts' => $switch + ['label' => 'Show quick facts'],
                    'button_label' => $text + ['label' => 'Button label'],
                    'button_url' => $url + ['label' => 'Button URL'],
                ],
                'item_fields' => [],
            ],
            'values' => [
                'label' => 'Principles / values',
                'description' => 'Grid of working principles with icons.',
                'icon' => 'compass',
                'group' => 'Content',
                'items' => true,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                ],
                'item_fields' => [
                    'title' => $text + ['label' => 'Title'],
                    'body' => $richText + ['label' => 'Body'],
                    'icon' => $text + ['label' => 'Icon key', 'hint' => 'e.g. shield, rocket, users, code'],
                ],
            ],
            'services_grid' => [
                'label' => 'Services grid',
                'description' => 'Offered services with icons, outcomes and links.',
                'icon' => 'briefcase',
                'group' => 'Commerce',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 6],
                    'columns' => ['type' => 'select', 'label' => 'Columns', 'options' => [2 => 'Two', 3 => 'Three']],
                ],
                'item_fields' => [],
            ],
            'projects_featured' => [
                'label' => 'Featured projects',
                'description' => 'Selected project cards, typically the home page showcase.',
                'icon' => 'folder',
                'group' => 'Portfolio',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 3],
                    'featured_only' => $switch + ['label' => 'Featured only'],
                    'button_label' => $text + ['label' => 'View-all label'],
                    'button_url' => $url + ['label' => 'View-all URL'],
                ],
                'item_fields' => [],
            ],
            'projects_grid' => [
                'label' => 'Projects grid',
                'description' => 'Filterable grid of all published projects.',
                'icon' => 'grid',
                'group' => 'Portfolio',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 9],
                    'show_filters' => $switch + ['label' => 'Show category filters'],
                ],
                'item_fields' => [],
            ],
            'case_studies_list' => [
                'label' => 'Case studies list',
                'description' => 'Alternating case study rows with problem, solution and metrics.',
                'icon' => 'book',
                'group' => 'Portfolio',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 4],
                ],
                'item_fields' => [],
            ],
            'skills_cloud' => [
                'label' => 'Skill chips',
                'description' => 'Grouped skill chips with proficiency.',
                'icon' => 'zap',
                'group' => 'Capabilities',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'grouped' => $switch + ['label' => 'Group by category'],
                ],
                'item_fields' => [],
            ],
            'skills_matrix' => [
                'label' => 'Skill matrix',
                'description' => 'Grouped progress bars for core competencies.',
                'icon' => 'activity',
                'group' => 'Capabilities',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'limit' => ['type' => 'number', 'label' => 'Max skills', 'default' => 12],
                ],
                'item_fields' => [],
            ],
            'timeline' => [
                'label' => 'Experience timeline',
                'description' => 'Full career timeline built from the experience table.',
                'icon' => 'clock',
                'group' => 'Career',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 20],
                ],
                'item_fields' => [],
            ],
            'timeline_preview' => [
                'label' => 'Timeline preview',
                'description' => 'Condensed experience list for the home page.',
                'icon' => 'clock',
                'group' => 'Career',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 3],
                    'button_label' => $text + ['label' => 'Button label'],
                    'button_url' => $url + ['label' => 'Button URL'],
                ],
                'item_fields' => [],
            ],
            'education_list' => [
                'label' => 'Education',
                'description' => 'Degrees and qualifications from the education table.',
                'icon' => 'graduation',
                'group' => 'Career',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                ],
                'item_fields' => [],
            ],
            'certifications_grid' => [
                'label' => 'Certifications',
                'description' => 'Professional certifications and licences.',
                'icon' => 'award',
                'group' => 'Career',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                ],
                'item_fields' => [],
            ],
            'achievements_preview' => [
                'label' => 'Achievements preview',
                'description' => 'A compact preview of notable achievements.',
                'icon' => 'star',
                'group' => 'Proof',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 3],
                ],
                'item_fields' => [],
            ],
            'achievements_grid' => [
                'label' => 'Achievements grid',
                'description' => 'Full grid of achievements and awards.',
                'icon' => 'star',
                'group' => 'Proof',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                ],
                'item_fields' => [],
            ],
            'testimonials_slider' => [
                'label' => 'Testimonials slider',
                'description' => 'Rotating client testimonials.',
                'icon' => 'quote',
                'group' => 'Proof',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 6],
                ],
                'item_fields' => [],
            ],
            'testimonials_grid' => [
                'label' => 'Testimonials grid',
                'description' => 'Card grid of client testimonials.',
                'icon' => 'quote',
                'group' => 'Proof',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 6],
                ],
                'item_fields' => [],
            ],
            'blog_preview' => [
                'label' => 'Blog preview',
                'description' => 'Latest three articles for the home page.',
                'icon' => 'file-text',
                'group' => 'Editorial',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 3],
                    'button_label' => $text + ['label' => 'Button label'],
                    'button_url' => $url + ['label' => 'Button URL'],
                ],
                'item_fields' => [],
            ],
            'blog_list' => [
                'label' => 'Blog archive',
                'description' => 'Full article archive with filters.',
                'icon' => 'file-text',
                'group' => 'Editorial',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'per_page' => ['type' => 'number', 'label' => 'Articles per page', 'default' => 9],
                ],
                'item_fields' => [],
            ],
            'process' => [
                'label' => 'Process steps',
                'description' => 'How you work — numbered or icon steps.',
                'icon' => 'compass',
                'group' => 'Content',
                'items' => true,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                ],
                'item_fields' => [
                    'title' => $text + ['label' => 'Step title'],
                    'body' => $richText + ['label' => 'Description'],
                    'icon' => $text + ['label' => 'Icon key'],
                ],
            ],
            'faq' => [
                'label' => 'FAQ accordion',
                'description' => 'Frequently asked questions from the FAQ table.',
                'icon' => 'help',
                'group' => 'Content',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'limit' => ['type' => 'number', 'label' => 'Limit', 'default' => 10],
                ],
                'item_fields' => [],
            ],
            'cta_band' => [
                'label' => 'Call-to-action band',
                'description' => 'Navy conversion band with two buttons.',
                'icon' => 'send',
                'group' => 'Conversion',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'body' => $richText + ['label' => 'Body'],
                    'primary_label' => $text + ['label' => 'Primary label'],
                    'primary_url' => $url + ['label' => 'Primary URL'],
                    'secondary_label' => $text + ['label' => 'Secondary label'],
                    'secondary_url' => $url + ['label' => 'Secondary URL'],
                ],
                'item_fields' => [],
            ],
            'care_note' => [
                'label' => 'Honesty note',
                'description' => 'Small note explaining placeholders or verification.',
                'icon' => 'shield',
                'group' => 'Content',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'body' => $richText + ['label' => 'Body'],
                ],
                'item_fields' => [],
            ],
            'cv_versions' => [
                'label' => 'CV versions',
                'description' => 'Public links to each downloadable CV version.',
                'icon' => 'download',
                'group' => 'Career',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                ],
                'item_fields' => [],
            ],
            'contact_form' => [
                'label' => 'Contact form',
                'description' => 'Enquiry form with spam protection.',
                'icon' => 'mail',
                'group' => 'Conversion',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'success_message' => $text + ['label' => 'Success message'],
                    'show_budget' => $switch + ['label' => 'Show budget field'],
                ],
                'item_fields' => [],
            ],
            'contact_details' => [
                'label' => 'Contact details',
                'description' => 'Email, phone, location and social links.',
                'icon' => 'map-pin',
                'group' => 'Conversion',
                'items' => false,
                'settings' => [
                    'heading' => $text + ['label' => 'Heading'],
                    'intro' => $richText + ['label' => 'Intro'],
                    'show_social' => $switch + ['label' => 'Show social links'],
                ],
                'item_fields' => [],
            ],
        ];
    }

    public static function get(string $type): ?array
    {
        return self::all()[$type] ?? null;
    }

    public static function exists(string $type): bool
    {
        return isset(self::all()[$type]);
    }

    /** @return array<string, string> type => label */
    public static function options(): array
    {
        $options = [];
        foreach (self::all() as $type => $definition) {
            $options[$type] = $definition['label'];
        }
        return $options;
    }

    /** Grouped options for a grouped select. */
    public static function groupedOptions(): array
    {
        $groups = [];
        foreach (self::all() as $type => $definition) {
            $groups[$definition['group']][$type] = $definition['label'];
        }
        return $groups;
    }

    public static function backgroundOptions(): array
    {
        return [
            '' => 'Default',
            'muted' => 'Light grey',
            'navy' => 'Navy',
            'grid' => 'Grid pattern',
            'tight' => 'Tight spacing',
        ];
    }

    public static function layoutOptions(): array
    {
        return ['' => 'Default', 'left' => 'Text left / media right', 'right' => 'Media left / text right', 'center' => 'Centred'];
    }
}
