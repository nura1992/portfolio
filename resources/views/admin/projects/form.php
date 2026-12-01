<?php
/** @var array $project $values $errors $categories $statuses $media $head */
require __DIR__ . '/../partials/page-head.php';
$isEdit = !empty($project);
$action = $isEdit ? url('admin/projects/edit/' . (int) $project['id']) : url('admin/projects/create');
$featuresText = '';
if (is_array($values['features'] ?? null)) {
    $featuresText = implode("\n", $values['features']);
} elseif (is_string($values['features'] ?? null)) {
    $decoded = json_decode((string) $values['features'], true);
    $featuresText = is_array($decoded) ? implode("\n", $decoded) : (string) $values['features'];
}
?>
<form method="post" action="<?= e($action) ?>" data-guard>
    <?= csrf_field() ?>
    <div class="grid-2" style="grid-template-columns:minmax(0,1.55fr) minmax(300px,1fr);align-items:start">
        <div style="display:grid;gap:1.1rem">
            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Project identity</h3></div>
                <div class="card__body">
                    <div class="form-grid">
                        <?php foreach ([
                            ['name' => 'title', 'label' => 'Project title', 'required' => true, 'full' => true, 'attrs' => 'data-slug-source="project_slug"'],
                            ['name' => 'slug', 'label' => 'URL slug', 'id' => 'project_slug', 'hint' => 'Leave blank to generate from the title.'],
                            ['name' => 'tagline', 'label' => 'Tagline'],
                            ['name' => 'client', 'label' => 'Client', 'placeholder' => 'Leave blank if internal'],
                            ['name' => 'organization', 'label' => 'Organisation', 'placeholder' => 'e.g. Zamfara State Internal Revenue Service'],
                            ['name' => 'role', 'label' => 'Your role'],
                            ['name' => 'duration', 'label' => 'Duration', 'placeholder' => 'e.g. 6 months (2024)'],
                            ['name' => 'start_date', 'label' => 'Start date', 'type' => 'date'],
                            ['name' => 'end_date', 'label' => 'End date', 'type' => 'date'],
                            ['name' => 'short_description', 'label' => 'Short description (cards)', 'type' => 'textarea', 'rows' => 3, 'full' => true, 'hint' => 'Around 140–180 characters.'],
                        ] as $field) {
                            $field['value'] = $values[$field['name']] ?? '';
                            require __DIR__ . '/../partials/field.php';
                        }
                    ?>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Case study narrative</h3><span class="form-hint">Plain text or basic HTML</span></div>
                <div class="card__body">
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <?php foreach ([
                            ['name' => 'description', 'label' => 'Full description', 'type' => 'textarea', 'rows' => 7, 'hint' => 'The overview of the build. HTML paragraphs allowed.'],
                            ['name' => 'problem_statement', 'label' => 'The problem', 'type' => 'textarea', 'rows' => 4],
                            ['name' => 'solution', 'label' => 'The solution', 'type' => 'textarea', 'rows' => 4],
                        ] as $field) {
                            $field['value'] = $values[$field['name']] ?? '';
                            require __DIR__ . '/../partials/field.php';
                        }
                        ?>
                        <div class="form-field form-field--full">
                            <label for="features">Key features (one per line)</label>
                            <textarea class="textarea" id="features" name="features" rows="6" placeholder="Multi-terminal revenue collection&#10;Automated assessment &#10;Real-time dashboard"><?= e($featuresText) ?></textarea>
                            <div class="form-hint">Each line becomes a feature bullet on the case study page.</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Stack &amp; links</h3></div>
                <div class="card__body">
                    <div class="form-grid">
                        <?php foreach ([
                            ['name' => 'technologies', 'label' => 'Technologies', 'full' => true, 'placeholder' => 'PHP, Laravel, MySQL, REST API, Paystack', 'hint' => 'Comma separated — also feeds the CV.'],
                            ['name' => 'live_url', 'label' => 'Live URL', 'placeholder' => 'https://…'],
                            ['name' => 'github_url', 'label' => 'Repository URL', 'placeholder' => 'https://github.com/…'],
                        ] as $field) {
                            $field['value'] = $values[$field['name']] ?? '';
                            require __DIR__ . '/../partials/field.php';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>

        <div style="display:grid;gap:1.1rem">
            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Publish</h3></div>
                <div class="card__body">
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <?php foreach ([
                            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => $statuses, 'required' => true],
                            ['name' => 'category_id', 'label' => 'Category', 'type' => 'select', 'options' => $categories, 'placeholder' => 'Uncategorised'],
                            ['name' => 'display_order', 'label' => 'Display order', 'type' => 'number', 'min' => 0],
                        ] as $field) {
                            $field['value'] = $values[$field['name']] ?? '';
                            require __DIR__ . '/../partials/field.php';
                        } ?>
                        <div class="form-field">
                            <input type="hidden" name="is_published" value="0">
                            <label class="switch"><input type="checkbox" name="is_published" value="1"<?= (int) ($values['is_published'] ?? 1) === 1 ? ' checked' : '' ?>><span>Published</span></label>
                        </div>
                        <div class="form-field">
                            <input type="hidden" name="is_featured" value="0">
                            <label class="switch"><input type="checkbox" name="is_featured" value="1"<?= (int) ($values['is_featured'] ?? 0) === 1 ? ' checked' : '' ?>><span>Featured on home</span></label>
                        </div>
                        <div class="form-field">
                            <input type="hidden" name="case_study_enabled" value="0">
                            <label class="switch"><input type="checkbox" name="case_study_enabled" value="1"<?= (int) ($values['case_study_enabled'] ?? 1) === 1 ? ' checked' : '' ?>><span>Case study page enabled</span></label>
                        </div>
                    </div>
                </div>
                <div class="card__foot" style="flex-direction:column;align-items:stretch">
                    <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save project' : 'Create project' ?></button>
                    <?php if ($isEdit && can('projects.delete')): ?>
                        <button class="btn btn--danger" type="submit" formaction="<?= e(url('admin/projects/delete/' . (int) $project['id'])) ?>" formmethod="post" formnovalidate
                                onclick="return confirm('Delete this project and its gallery?')"><?= icon('trash') ?> Delete project</button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Visuals</h3></div>
                <div class="card__body">
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <?php foreach ([
                            ['name' => 'cover_image', 'label' => 'Cover image', 'placeholder' => 'uploads/projects/…'],
                            ['name' => 'logo', 'label' => 'Logo', 'placeholder' => 'uploads/projects/logo.png'],
                        ] as $field) {
                            $field['value'] = $values[$field['name']] ?? '';
                            require __DIR__ . '/../partials/field.php';
                        } ?>
                    </div>
                    <?php if ($isEdit): ?>
                        <a class="btn btn--ghost w-100 mt-2" href="<?= e(url('admin/projects/media/' . (int) $project['id'])) ?>"><?= icon('image') ?> Manage gallery (<?= count($media) ?>)</a>
                    <?php else: ?>
                        <div class="help-block mt-2">Save the project first to upload gallery images.</div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>SEO</h3></div>
                <div class="card__body">
                    <div class="form-grid" style="grid-template-columns:1fr">
                        <?php foreach ([
                            ['name' => 'meta_title', 'label' => 'Meta title'],
                            ['name' => 'meta_description', 'label' => 'Meta description', 'type' => 'textarea', 'rows' => 3],
                            ['name' => 'og_image', 'label' => 'Social image'],
                        ] as $field) {
                            $field['value'] = $values[$field['name']] ?? '';
                            require __DIR__ . '/../partials/field.php';
                        } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
