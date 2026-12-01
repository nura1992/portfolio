<?php
/**
 * Testimonials, services and FAQs (shared "content blocks" module).
 */

declare(strict_types=1);

namespace Controllers\Admin;

use Core\AdminController;
use Core\HttpException;
use Core\Validator;

final class TestimonialsController extends AdminController
{
    protected string $activeKey = 'testimonials';

    public function index(): string
    {
        return $this->tab('testimonials');
    }

    public function services(): string
    {
        return $this->tab('services');
    }

    public function faqs(): string
    {
        return $this->tab('faqs');
    }

    private function tab(string $tab): string
    {
        $db = app()->db();
        $tabs = [
            'testimonials' => ['label' => 'Testimonials', 'url' => 'admin/testimonials'],
            'services' => ['label' => 'Services', 'url' => 'admin/testimonials/services'],
            'faqs' => ['label' => 'FAQs', 'url' => 'admin/testimonials/faqs'],
        ];
        $table = match ($tab) {
            'services' => 'services',
            'faqs' => 'faqs',
            default => 'testimonials',
        };
        $permission = match ($tab) {
            'services' => 'services.manage',
            'faqs' => 'faqs.manage',
            default => 'testimonials.manage',
        };
        if (!can($permission)) {
            throw new HttpException(403, 'You cannot manage ' . $tab . '.');
        }

        if ($this->isPost()) {
            $this->guardMutation($permission);
            $id = (int) $this->input('id', 0);
            if ((string) $this->input('_action', 'save') === 'delete') {
                if ($id > 0) {
                    $db->delete($table, 'id = ?', [$id]);
                    $this->audit($tab . '.delete', $tab, $id);
                }
                app()->flushCache();
                flash('success', 'Deleted.');
                app()->redirect($tabs[$tab]['url']);
            }

            $input = app()->request()->all();
            $input['is_visible'] = (string) ($input['is_visible'] ?? '0');
            $input['is_featured'] = (string) ($input['is_featured'] ?? '0');

            if ($tab === 'testimonials') {
                $validator = Validator::make($input, [
                    'name' => 'required|max:150',
                    'role' => 'nullable|max:150',
                    'company' => 'nullable|max:150',
                    'email' => 'nullable|email|max:190',
                    'quote' => 'required|max:2000',
                    'avatar' => 'nullable|max:255',
                    'rating' => 'nullable|integer|min:1|max:5',
                    'is_featured' => 'nullable|in:0,1',
                    'is_visible' => 'nullable|in:0,1',
                    'sort_order' => 'nullable|integer|min:0',
                ], ['quote' => 'Testimonial text']);
            } elseif ($tab === 'services') {
                $validator = Validator::make($input, [
                    'title' => 'required|max:190',
                    'slug' => 'nullable|max:190',
                    'short_description' => 'nullable|max:600',
                    'description' => 'nullable',
                    'icon' => 'nullable|max:60',
                    'image' => 'nullable|max:255',
                    'price_label' => 'nullable|max:120',
                    'features' => 'nullable',
                    'cta_label' => 'nullable|max:120',
                    'cta_url' => 'nullable|max:500',
                    'is_visible' => 'nullable|in:0,1',
                    'is_featured' => 'nullable|in:0,1',
                    'sort_order' => 'nullable|integer|min:0',
                ]);
            } else {
                $validator = Validator::make($input, [
                    'question' => 'required|max:255',
                    'answer' => 'required|max:4000',
                    'category' => 'nullable|max:60',
                    'is_visible' => 'nullable|in:0,1',
                    'sort_order' => 'nullable|integer|min:0',
                ]);
            }

            if ($validator->fails()) {
                session()->flashOldInput($input);
                session()->flashErrors($validator->errors());
                flash('error', $validator->firstError() ?? 'Please check the form.');
                back(url($tabs[$tab]['url']));
            }

            $payload = $validator->validated();
            $payload['is_visible'] = (int) ($payload['is_visible'] ?? 0);
            if (array_key_exists('is_featured', $payload)) {
                $payload['is_featured'] = (int) ($payload['is_featured'] ?? 0);
            }
            if (array_key_exists('sort_order', $payload)) {
                $payload['sort_order'] = (int) ($payload['sort_order'] ?? 0);
            }
            if (array_key_exists('rating', $payload)) {
                $payload['rating'] = (int) ($payload['rating'] ?? 5) ?: 5;
            }
            if ($tab === 'services') {
                $payload['slug'] = unique_slug(str_slug($payload['slug'] ?? '' ?: $payload['title']), static fn (string $c): bool => $db->first('SELECT id FROM services WHERE slug = ? AND id <> ?', [$c, $id]) !== null);
                $lines = preg_split('/\r\n|\r|\n/', (string) ($payload['features'] ?? '')) ?: [];
                $payload['features'] = json_encode(array_values(array_filter(array_map('trim', $lines))), JSON_UNESCAPED_UNICODE);
            }
            $payload['updated_at'] = date('Y-m-d H:i:s');

            if ($id > 0) {
                $this->snapshot($tab, $id, 'Before edit');
                $db->update($table, $payload, 'id = ?', [$id]);
            } else {
                $payload['created_at'] = date('Y-m-d H:i:s');
                $db->insert($table, $payload);
            }
            $this->audit($tab . '.save', $tab, $id ?: null);
            app()->flushCache();
            flash('success', 'Saved.');
            app()->redirect($tabs[$tab]['url']);
        }

        $records = $db->select('SELECT * FROM ' . $table . ' ORDER BY sort_order, id');
        $editing = null;
        $editId = (int) ($this->queryParam('id') ?? 0);
        foreach ($records as $record) {
            if ((int) $record['id'] === $editId) {
                $editing = $record;
            }
        }

        return $this->page('testimonials/index', [
            'tab' => $tab,
            'tabs' => $tabs,
            'records' => $records,
            'editing' => $editing,
        ], [
            'title' => $tab === 'faqs' ? 'FAQs' : ucfirst($tab),
            'subtitle' => match ($tab) {
                'services' => 'Service offers shown on the site — outcome first, deliverables second.',
                'faqs' => 'Questions shown on the services and contact pages.',
                default => 'Client quotes. Only publish testimonials you actually received.',
            },
        ], [['label' => 'Content blocks']]);
    }
}
