<?php
/**
 * Section editor with live preview iframe.
 *
 * @var array $section $pageRow $definition $settings $items $previewUrl $head
 */
require __DIR__ . '/../partials/page-head.php';
$def = $definition;
$type = (string) $section['type'];
$value = static fn (string $key, mixed $fallback = '') => e((string) ($section[$key] ?? $fallback));
$setting = static fn (string $key, mixed $fallback = '') => e((string) ($settings[$key] ?? $fallback));
$fieldTypes = $def['settings'] ?? [];
?>
<form method="post" action="<?= e(url('admin/sections/edit/' . (int) $section['id'])) ?>" data-guard>
    <?= csrf_field() ?>
    <div class="grid-2" style="grid-template-columns:minmax(0,1.35fr) minmax(320px,1fr);align-items:start">
        <div style="display:grid;gap:1.1rem">
            <div class="card" style="margin-top:0">
                <div class="card__head">
                    <h3>Section content</h3>
                    <span class="badge badge--accent"><?= e($type) ?></span>
                </div>
                <div class="card__body">
                    <div class="form-grid">
                        <?php
                        $core = [
                            ['name' => 'name', 'label' => 'Internal name', 'hint' => 'Shown only in the dashboard.', 'value' => $section['name'] ?? ''],
                            ['name' => 'eyebrow', 'label' => 'Eyebrow', 'value' => $section['eyebrow'] ?? '', 'placeholder' => 'Small label above the heading'],
                            ['name' => 'heading', 'label' => 'Heading', 'full' => true, 'value' => $section['heading'] ?? ''],
                            ['name' => 'subheading', 'label' => 'Sub-heading / intro', 'type' => 'textarea', 'rows' => 3, 'full' => true, 'value' => $section['subheading'] ?? ''],
                        ];
                        if (in_array($type, ['rich_text', 'care_note', 'intro_split'], true)) {
                            $core[] = ['name' => 'body', 'label' => 'Body content (HTML allowed)', 'type' => 'textarea', 'rows' => 8, 'full' => true, 'value' => $section['body'] ?? ''];
                        }
                        $core[] = ['name' => 'button_label', 'label' => 'Primary button label', 'value' => $section['button_label'] ?? ''];
                        $core[] = ['name' => 'button_url', 'label' => 'Primary button URL', 'value' => $section['button_url'] ?? '', 'placeholder' => '/contact or https://…'];
                        $core[] = ['name' => 'secondary_button_label', 'label' => 'Secondary button label', 'value' => $section['secondary_button_label'] ?? ''];
                        $core[] = ['name' => 'secondary_button_url', 'label' => 'Secondary button URL', 'value' => $section['secondary_button_url'] ?? ''];
                        $core[] = ['name' => 'button_style', 'label' => 'Primary button style', 'type' => 'select', 'value' => $section['button_style'] ?? 'primary', 'options' => ['primary' => 'Electric blue', 'secondary' => 'Navy', 'ghost' => 'Outline', 'white' => 'White']];
                        $core[] = ['name' => 'image', 'label' => 'Image', 'value' => $section['image'] ?? '', 'placeholder' => 'uploads/… or https://…', 'hint' => 'Used by hero, media and split sections.'];
                        foreach ($core as $field) {
                            require __DIR__ . '/../partials/field.php';
                        }
                        ?>
                    </div>
                </div>
            </div>

            <?php if ($fieldTypes !== []): ?>
                <div class="card" style="margin-top:0">
                    <div class="card__head"><h3>Display settings</h3><span class="form-hint">Specific to “<?= e($def['label']) ?>”</span></div>
                    <div class="card__body">
                        <div class="form-grid">
                            <?php foreach ($fieldTypes as $key => $meta): ?>
                                <?php
                                $field = [
                                    'name' => 'settings_' . $key,
                                    'label' => $meta['label'] ?? $key,
                                    'type' => $meta['type'] ?? 'text',
                                    'value' => $settings[$key] ?? ($meta['default'] ?? ''),
                                    'hint' => $meta['hint'] ?? '',
                                    'rows' => $meta['rows'] ?? 4,
                                    'options' => $meta['options'] ?? [],
                                ];
                                if (($meta['type'] ?? '') === 'number') { $field['min'] = 1; }
                                if (($meta['type'] ?? '') === 'textarea') { $field['full'] = true; }
                                require __DIR__ . '/../partials/field.php';
                                ?>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($def['items'])): ?>
                <div class="card" style="margin-top:0">
                    <div class="card__head">
                        <h3>Custom items (<?= count($items) ?>)</h3>
                        <a class="btn btn--sm btn--primary" href="<?= e(url('admin/sections/items/' . (int) $section['id'])) ?>"><?= icon('plus') ?> Add item</a>
                    </div>
                    <div class="table-wrap">
                        <table class="table table--compact">
                            <tbody>
                            <?php foreach ($items as $item): ?>
                                <tr>
                                    <td><strong><?= e((string) ($item['title'] ?: $item['label'] ?: 'Untitled')) ?></strong>
                                        <div class="form-hint"><?= e(truncate_text((string) ($item['body'] ?? ''), 70)) ?></div>
                                    </td>
                                    <td class="text-right">
                                        <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/sections/items/' . (int) $section['id'] . '?item=' . (int) $item['id'])) ?>"><?= icon('edit') ?></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($items === []): ?>
                                <tr><td class="table-empty">No custom items yet.</td></tr>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div style="display:grid;gap:1.1rem">
            <div class="card" style="margin-top:0;overflow:hidden">
                <div class="card__head">
                    <h3>Live preview</h3>
                    <a class="btn btn--sm btn--ghost" href="<?= e($previewUrl) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Open</a>
                </div>
                <iframe id="section-preview" data-src="<?= e($previewUrl) ?>" src="<?= e($previewUrl) ?>" title="Section preview"
                        style="width:100%;height:420px;border:0;background:#fff"></iframe>
                <div class="card__body" style="border-top:1px solid var(--border);padding:.7rem 1rem">
                    <span class="form-hint">The preview reloads as you edit and refreshes after saving.</span>
                </div>
            </div>

            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Appearance</h3></div>
                <div class="card__body">
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <?php
                        foreach ([
                            ['name' => 'background_style', 'label' => 'Background', 'type' => 'select', 'value' => $section['background_style'] ?? 'light', 'options' => ['light' => 'White', 'muted' => 'Light grey', 'navy' => 'Navy', 'grid' => 'Grid pattern']],
                            ['name' => 'layout', 'label' => 'Layout', 'type' => 'select', 'value' => $section['layout'] ?? 'default', 'options' => ['default' => 'Default', 'left' => 'Text left', 'right' => 'Media left', 'center' => 'Centred']],
                        ] as $field) {
                            require __DIR__ . '/../partials/field.php';
                        }
                        ?>
                        <div class="form-field">
                            <input type="hidden" name="is_visible" value="0">
                            <label class="switch">
                                <input type="checkbox" name="is_visible" value="1"<?= (int) $section['is_visible'] === 1 ? ' checked' : '' ?>>
                                <span>Visible on the public site</span>
                            </label>
                        </div>
                    </div>
                </div>
                <div class="card__foot" style="flex-direction:column;align-items:stretch">
                    <button class="btn btn--primary" type="submit" data-preview-trigger><?= icon('check') ?> Save section</button>
                    <a class="btn btn--ghost" href="<?= e(url('admin/sections?page=' . (int) $section['page_id'])) ?>">Back to page structure</a>
                </div>
            </div>

            <div class="card" style="margin-top:0">
                <div class="card__body" style="display:grid;gap:.5rem">
                    <div class="form-hint"><strong>Tip:</strong> use the section order arrows on the page structure screen to move blocks up or down.</div>
                    <div class="pill-row">
                        <a class="btn btn--sm btn--ghost" href="<?= e(url(ltrim((string) ($pageRow['slug'] ?? '/'), '/') . '#section-' . (int) $section['id'])) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> View on page</a>
                        <?php if (can('revisions.restore')): ?>
                            <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/revisions?type=section&id=' . (int) $section['id'])) ?>"><?= icon('history') ?> History</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
