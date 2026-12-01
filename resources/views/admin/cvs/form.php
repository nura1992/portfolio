<?php
/** @var array $profile $values $errors $templates $sectionOptions $counts $defaultSkeleton $head */
require __DIR__ . '/../partials/page-head.php';
$isEdit = !empty($profile);
$action = $isEdit ? url('admin/cvs/edit/' . (int) $profile['id']) : url('admin/cvs/create');
$templateOptions = [];
foreach ($templates as $template) {
    $templateOptions[(string) $template['slug']] = (string) $template['name'];
}
if ($templateOptions === []) {
    $templateOptions = ['modern' => 'Modern', 'classic' => 'Classic', 'compact' => 'Compact'];
}
?>
<form method="post" action="<?= e($action) ?>" data-guard>
    <?= csrf_field() ?>
    <div class="grid-2" style="grid-template-columns:minmax(0,1.4fr) minmax(300px,1fr);align-items:start">
        <div style="display:grid;gap:1.1rem">
            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Version identity</h3></div>
                <div class="card__body">
                    <div class="form-grid">
                        <?php foreach ([
                            ['name' => 'name', 'label' => 'Version name', 'required' => true, 'placeholder' => 'Fullstack Developer', 'attrs' => 'data-slug-source="cv_slug"'],
                            ['name' => 'slug', 'label' => 'Public slug', 'id' => 'cv_slug', 'hint' => 'e.g. fullstack-developer'],
                            ['name' => 'target_role', 'label' => 'Target role', 'placeholder' => 'Used to keep the version focused'],
                            ['name' => 'headline', 'label' => 'CV headline'],
                        ] as $field) {
                            $field['value'] = $values[$field['name']] ?? '';
                            require __DIR__ . '/../partials/field.php';
                        } ?>
                        <div class="form-field form-field--full">
                            <label for="summary">Professional summary for this version</label>
                            <textarea class="textarea" id="summary" name="summary" rows="6"><?= e((string) ($values['summary'] ?? '')) ?></textarea>
                            <div class="form-hint">Leave blank to use the master profile summary. Tailor it to the role.</div>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ($isEdit): ?>
                <div class="card" style="margin-top:0">
                    <div class="card__head">
                        <h3>Content sections</h3>
                        <a class="btn btn--sm btn--navy" href="<?= e(url('admin/cvs/sections/' . (int) $profile['id'])) ?>"><?= icon('layers') ?> Manage sections</a>
                    </div>
                    <div class="table-wrap">
                        <table class="table table--compact">
                            <tbody>
                            <?php foreach ($sections as $section): ?>
                                <tr>
                                    <td><strong><?= e((string) $section['title']) ?></strong><div class="form-hint"><?= e((string) $section['type']) ?></div></td>
                                    <td class="text-right"><a class="btn btn--sm btn--ghost" href="<?= e(url('admin/cvs/items/' . (int) $section['id'])) ?>">Select records</a></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($sections === []): ?><tr><td class="table-empty">No sections — add the default set from the sections screen.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            <?php endif; ?>
        </div>

        <div style="display:grid;gap:1.1rem">
            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Design</h3></div>
                <div class="card__body">
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <?php foreach ([
                            ['name' => 'template', 'label' => 'Template', 'type' => 'select', 'options' => $templateOptions, 'required' => true],
                            ['name' => 'accent_color', 'label' => 'Accent colour', 'type' => 'color'],
                            ['name' => 'meta_title', 'label' => 'SEO title'],
                        ] as $field) {
                            $field['value'] = $values[$field['name']] ?? '';
                            require __DIR__ . '/../partials/field.php';
                        } ?>
                        <div class="form-field">
                            <input type="hidden" name="is_public" value="0">
                            <label class="switch"><input type="checkbox" name="is_public" value="1"<?= (int) ($values['is_public'] ?? 1) === 1 ? ' checked' : '' ?>><span>Publicly accessible</span></label>
                        </div>
                        <div class="form-field">
                            <input type="hidden" name="is_default" value="0">
                            <label class="switch"><input type="checkbox" name="is_default" value="1"<?= (int) ($values['is_default'] ?? 0) === 1 ? ' checked' : '' ?>><span>Default download on /cv/download</span></label>
                        </div>
                    </div>
                </div>
                <div class="card__foot" style="flex-direction:column;align-items:stretch">
                    <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save version' : 'Create version' ?></button>
                    <?php if ($isEdit): ?>
                        <a class="btn btn--ghost" href="<?= e(url('admin/cvs/preview/' . (int) $profile['id'])) ?>"><?= icon('eye') ?> Preview HTML</a>
                        <?php if (can('cv.delete')): ?>
                            <button class="btn btn--danger" type="submit" formaction="<?= e(url('admin/cvs/delete/' . (int) $profile['id'])) ?>" formmethod="post" formnovalidate
                                    onclick="return confirm('Delete this CV version?')"><?= icon('trash') ?> Delete version</button>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Record library</h3></div>
                <div class="card__body">
                    <dl class="kv" style="grid-template-columns:1fr auto">
                        <?php foreach ($counts as $key => $count): ?>
                            <dt><?= e(ucfirst($key)) ?></dt><dd><?= (int) $count ?></dd>
                        <?php endforeach; ?>
                    </dl>
                    <div class="help-block" style="margin-top:.8rem">CVs reuse the same verified content — update the source record once and every version stays current.</div>
                </div>
            </div>
        </div>
    </div>
</form>
