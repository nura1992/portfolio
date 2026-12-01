<?php
/**
 * Page create/edit form with SEO, hero and section management.
 *
 * @var array $old $errors $pageRecord $templates $sections $head
 */
require __DIR__ . '/../partials/page-head.php';
$isEdit = !empty($pageRecord);
$action = $isEdit ? url('admin/pages/edit/' . (int) $pageRecord['id']) : url('admin/pages/create');
$val = static fn (string $key, mixed $default = '') => e((string) ($old[$key] ?? $default));
?>
<form method="post" action="<?= e($action) ?>" data-guard>
    <?= csrf_field() ?>
    <div class="grid-2" style="grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);align-items:start">
        <div class="card" style="margin-top:0">
            <div class="card__head"><h3>Page content</h3><span class="badge badge--dot <?= ($old['status'] ?? '') === 'published' ? 'badge--success' : 'badge--warning' ?>"><?= e(ucfirst((string) ($old['status'] ?? 'draft'))) ?></span></div>
            <div class="card__body">
                <div class="form-grid">
                    <?php
                    $fields = [
                        ['name' => 'title', 'label' => 'Page title', 'required' => true, 'full' => true, 'placeholder' => 'e.g. About me', 'attrs' => 'data-slug-source="page_slug"'],
                        ['name' => 'slug', 'label' => 'URL slug', 'full' => true, 'placeholder' => '/about', 'hint' => 'Use slashes for nested paths, e.g. /services/audit. Leave blank to generate from the title.', 'id' => 'page_slug'],
                        ['name' => 'hero_eyebrow', 'label' => 'Hero eyebrow', 'placeholder' => 'About me'],
                        ['name' => 'hero_title', 'label' => 'Hero headline', 'placeholder' => 'A product-focused engineer.'],
                        ['name' => 'hero_subtitle', 'label' => 'Hero sub-heading', 'type' => 'textarea', 'rows' => 3, 'full' => true],
                        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => $statuses ?? ['draft' => 'Draft', 'published' => 'Published', 'archived' => 'Archived'], 'required' => true],
                        ['name' => 'template', 'label' => 'Layout template', 'type' => 'select', 'options' => $templates, 'required' => true],
                    ];
                    foreach ($fields as $field) {
                        $field['value'] = $old[$field['name']] ?? '';
                        require __DIR__ . '/../partials/field.php';
                    }
                    ?>
                </div>
            </div>
        </div>

        <div style="display:grid;gap:1.1rem;margin-top:0">
            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Search engine</h3></div>
                <div class="card__body">
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <?php
                        foreach ([
                            ['name' => 'meta_title', 'label' => 'SEO title', 'placeholder' => '60 characters ideal', 'hint' => 'Falls back to the page title.'],
                            ['name' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea', 'rows' => 3, 'hint' => '150–160 characters is ideal.'],
                            ['name' => 'meta_keywords', 'label' => 'Keywords', 'placeholder' => 'keyword, another keyword'],
                            ['name' => 'og_image', 'label' => 'Social share image', 'placeholder' => 'uploads/og/page.jpg', 'hint' => 'Absolute URL or uploads/ path.'],
                            ['name' => 'canonical_url', 'label' => 'Canonical URL', 'placeholder' => 'https://example.com/about'],
                        ] as $field) {
                            $field['value'] = $old[$field['name']] ?? '';
                            require __DIR__ . '/../partials/field.php';
                        }
                        ?>
                        <div class="form-field">
                            <label>Robots</label>
                            <div style="display:flex;gap:1rem;flex-wrap:wrap">
                                <input type="hidden" name="robots_index" value="0">
                                <label class="checkline"><input type="checkbox" name="robots_index" value="1"<?= (int) ($old['robots_index'] ?? 1) === 1 ? ' checked' : '' ?>> Index</label>
                                <input type="hidden" name="robots_follow" value="0">
                                <label class="checkline"><input type="checkbox" name="robots_follow" value="1"<?= (int) ($old['robots_follow'] ?? 1) === 1 ? ' checked' : '' ?>> Follow</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Publishing</h3></div>
                <div class="card__body">
                    <p class="form-hint" style="margin-top:0">Drafts stay hidden from the public site. Published pages appear in navigation if they are linked from a menu, the sitemap and search engines (when indexing is enabled).</p>
                    <button class="btn btn--primary w-100" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save page' : 'Create page' ?></button>
                    <?php if ($isEdit && can('pages.publish')): ?>
                        <button class="btn w-100 mt-1 <?= (string) $pageRecord['status'] === 'published' ? 'btn--ghost' : 'btn--success' ?>" type="submit"
                                formaction="<?= e(url('admin/pages/publish/' . (int) $pageRecord['id'])) ?>" formmethod="post" formnovalidate
                                onclick="return confirm('Change the publish state of this page?')">
                            <?= icon((string) $pageRecord['status'] === 'published' ? 'eye' : 'check') ?>
                            <?= (string) $pageRecord['status'] === 'published' ? 'Unpublish page' : 'Publish page' ?>
                        </button>
                    <?php endif; ?>
                    <?php if ($isEdit): ?>
                        <div class="divider"></div>
                        <div style="display:grid;gap:.5rem">
                            <a class="btn btn--ghost" href="<?= e(url(ltrim((string) $pageRecord['slug'], '/'))) ?>" target="_blank" rel="noopener"><?= icon('eye') ?> Preview page</a>
                            <?php if (can('pages.create')): ?>
                                <button class="btn btn--ghost" type="submit" formaction="<?= e(url('admin/pages/duplicate/' . (int) $pageRecord['id'])) ?>" formmethod="post" formnovalidate
                                        onclick="return confirm('Create a draft copy of this page with all its sections?')"><?= icon('copy') ?> Duplicate page</button>
                            <?php endif; ?>
                            <?php if (can('pages.delete') && !(int) $pageRecord['is_home'] && !(int) $pageRecord['is_system']): ?>
                                <button class="btn btn--danger" type="submit" formaction="<?= e(url('admin/pages/delete/' . (int) $pageRecord['id'])) ?>" formmethod="post" formnovalidate
                                        onclick="return confirm('Delete this page and all of its sections? This cannot be undone.')"><?= icon('trash') ?> Delete page</button>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</form>

<?php if ($isEdit): ?>
<div class="card">
    <div class="card__head">
        <h3>Page sections (<?= count($sections) ?>)</h3>
        <a class="btn btn--sm btn--primary" href="<?= e(url('admin/sections/create?page=' . (int) $pageRecord['id'])) ?>"><?= icon('plus') ?> Add section</a>
    </div>
    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Order</th><th>Section</th><th>Type</th><th>Visible</th><th></th></tr></thead>
            <tbody>
            <?php foreach ($sections as $i => $section): ?>
                <tr>
                    <td class="text-muted"><?= $i + 1 ?></td>
                    <td><strong><?= e((string) ($section['title'] ?: ucfirst(str_replace('_', ' ', (string) $section['type'])))) ?></strong>
                        <?php if (!empty($section['eyebrow'])): ?><div class="form-hint"><?= e((string) $section['eyebrow']) ?></div><?php endif; ?>
                    </td>
                    <td><span class="badge"><?= e((string) $section['type']) ?></span></td>
                    <td><?php if ((int) $section['is_visible'] === 1): ?><span class="badge badge--success badge--dot">Shown</span><?php else: ?><span class="badge badge--warning">Hidden</span><?php endif; ?></td>
                    <td class="text-right">
                        <div class="table__actions">
                            <a class="btn btn--sm btn--ghost" href="<?= e(url('admin/sections/edit/' . (int) $section['id'])) ?>"><?= icon('edit') ?> Edit</a>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if ($sections === []): ?>
                <tr><td colspan="5" class="table-empty">No sections yet — add a hero, rich text or project grid to build this page.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card__foot" style="justify-content:flex-start">
        <a class="btn btn--navy" href="<?= e(url('admin/sections?page=' . (int) $pageRecord['id'])) ?>"><?= icon('layers') ?> Manage sections &amp; order</a>
    </div>
</div>
<?php endif; ?>
