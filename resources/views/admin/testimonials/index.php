<?php
/** @var array $tab $tabs $records $editing $head */
require __DIR__ . '/../partials/page-head.php';
$action = url($tabs[$tab]['url']);
$val = static fn (string $key, mixed $fallback = '') => (string) ($editing[$key] ?? $fallback);
?>
<div class="tabs">
    <?php foreach ($tabs as $key => $item): ?><a class="<?= $tab === $key ? 'is-active' : '' ?>" href="<?= e(url($item['url'])) ?>"><?= e($item['label']) ?></a><?php endforeach; ?>
</div>

<div class="grid-2" style="grid-template-columns:minmax(0,1fr) minmax(0,1.15fr);align-items:start">
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3><?= $editing ? 'Edit' : 'Add' ?> <?= e(rtrim($tabs[$tab]['label'], 's')) ?></h3>
            <?php if ($editing): ?><a class="btn btn--sm btn--ghost" href="<?= e($action) ?>"><?= icon('plus') ?> New</a><?php endif; ?>
        </div>
        <form method="post" action="<?= e($action) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="_action" value="save">
            <input type="hidden" name="id" value="<?= (int) ($editing['id'] ?? 0) ?>">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <?php if ($tab === 'testimonials'): ?>
                        <?php foreach ([
                            ['name' => 'name', 'label' => 'Client name', 'required' => true, 'value' => $val('name')],
                            ['name' => 'role', 'label' => 'Role', 'value' => $val('role')],
                            ['name' => 'company', 'label' => 'Company', 'value' => $val('company')],
                            ['name' => 'email', 'label' => 'Email (private)', 'type' => 'email', 'value' => $val('email')],
                            ['name' => 'quote', 'label' => 'Testimonial', 'type' => 'textarea', 'rows' => 5, 'required' => true, 'value' => $val('quote')],
                            ['name' => 'avatar', 'label' => 'Avatar path', 'value' => $val('avatar')],
                            ['name' => 'rating', 'label' => 'Rating (1–5)', 'type' => 'number', 'min' => 1, 'max' => 5, 'value' => $val('rating', 5)],
                            ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'value' => $val('sort_order', 0)],
                        ] as $field) { require __DIR__ . '/../partials/field.php'; } ?>
                        <input type="hidden" name="is_featured" value="0">
                        <label class="switch"><input type="checkbox" name="is_featured" value="1"<?= (int) ($editing['is_featured'] ?? 0) === 1 ? ' checked' : '' ?>><span>Featured</span></label>
                    <?php elseif ($tab === 'services'): ?>
                        <?php foreach ([
                            ['name' => 'title', 'label' => 'Service title', 'required' => true, 'value' => $val('title')],
                            ['name' => 'slug', 'label' => 'Slug', 'value' => $val('slug')],
                            ['name' => 'short_description', 'label' => 'Short description', 'type' => 'textarea', 'rows' => 3, 'value' => $val('short_description')],
                            ['name' => 'description', 'label' => 'Full description (HTML)', 'type' => 'textarea', 'rows' => 6, 'value' => $val('description')],
                            ['name' => 'icon', 'label' => 'Icon key', 'value' => $val('icon', 'briefcase')],
                            ['name' => 'price_label', 'label' => 'Price label', 'value' => $val('price_label')],
                            ['name' => 'features', 'label' => 'Deliverables (one per line)', 'type' => 'textarea', 'rows' => 6, 'value' => $val('features')],
                            ['name' => 'cta_label', 'label' => 'CTA label', 'value' => $val('cta_label')],
                            ['name' => 'cta_url', 'label' => 'CTA URL', 'value' => $val('cta_url')],
                            ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'value' => $val('sort_order', 0)],
                        ] as $field) { require __DIR__ . '/../partials/field.php'; } ?>
                        <input type="hidden" name="is_featured" value="0">
                        <label class="switch"><input type="checkbox" name="is_featured" value="1"<?= (int) ($editing['is_featured'] ?? 0) === 1 ? ' checked' : '' ?>><span>Featured</span></label>
                    <?php else: ?>
                        <?php foreach ([
                            ['name' => 'question', 'label' => 'Question', 'required' => true, 'value' => $val('question')],
                            ['name' => 'answer', 'label' => 'Answer', 'type' => 'textarea', 'rows' => 5, 'required' => true, 'value' => $val('answer')],
                            ['name' => 'category', 'label' => 'Category', 'value' => $val('category', 'general')],
                            ['name' => 'sort_order', 'label' => 'Order', 'type' => 'number', 'value' => $val('sort_order', 0)],
                        ] as $field) { require __DIR__ . '/../partials/field.php'; } ?>
                    <?php endif; ?>
                    <input type="hidden" name="is_visible" value="0">
                    <label class="switch"><input type="checkbox" name="is_visible" value="1"<?= (int) ($editing['is_visible'] ?? 1) === 1 ? ' checked' : '' ?>><span>Visible on site</span></label>
                </div>
            </div>
            <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('check') ?> Save</button></div>
        </form>
    </div>

    <div class="card" style="margin-top:0">
        <div class="card__head"><h3><?= count($records) ?> <?= e($tabs[$tab]['label']) ?></h3></div>
        <div class="card__body" style="display:grid;gap:.7rem">
            <?php foreach ($records as $record): ?>
                <?php
                $primary = $tab === 'testimonials' ? (string) $record['name'] : ($tab === 'services' ? (string) $record['title'] : (string) $record['question']);
                $secondary = $tab === 'testimonials' ? (string) $record['quote'] : ($tab === 'services' ? (string) $record['short_description'] : (string) $record['answer']);
                ?>
                <div class="card card--flat" style="margin:0;padding:.85rem 1rem">
                    <div style="display:flex;justify-content:space-between;gap:.6rem;align-items:flex-start">
                        <div style="min-width:0">
                            <strong style="font-size:.9rem"><?= e($primary) ?></strong>
                            <p class="form-hint" style="margin:.25rem 0 0"><?= e(truncate_text($secondary, 130)) ?></p>
                        </div>
                        <div style="display:flex;gap:.25rem;flex:flex-none">
                            <?php if ((int) $record['is_visible'] !== 1): ?><span class="badge badge--warning">Hidden</span><?php endif; ?>
                            <a class="btn btn--icon btn--ghost btn--sm" href="<?= e($action . '?id=' . (int) $record['id']) ?>"><?= icon('edit') ?></a>
                            <form method="post" action="<?= e($action) ?>" onsubmit="return confirm('Delete this item?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="_action" value="delete"><input type="hidden" name="id" value="<?= (int) $record['id'] ?>">
                                <button class="btn btn--icon btn--ghost btn--sm" type="submit"><?= icon('trash') ?></button>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            <?php if ($records === []): ?><p class="text-muted">Nothing here yet.</p><?php endif; ?>
        </div>
    </div>
</div>
