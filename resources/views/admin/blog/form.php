<?php
/** @var array $post $values $errors $categories $head */
require __DIR__ . '/../partials/page-head.php';
$isEdit = !empty($post);
$action = $isEdit ? url('admin/blog/edit/' . (int) $post['id']) : url('admin/blog/create');
?>
<form method="post" action="<?= e($action) ?>" data-guard>
    <?= csrf_field() ?>
    <div class="grid-2" style="grid-template-columns:minmax(0,1.6fr) minmax(300px,1fr);align-items:start">
        <div class="card" style="margin-top:0">
            <div class="card__body">
                <div class="form-grid">
                    <?php foreach ([
                        ['name' => 'title', 'label' => 'Title', 'required' => true, 'full' => true, 'large' => true, 'placeholder' => 'A clear, specific headline', 'attrs' => 'data-slug-source="post_slug"'],
                        ['name' => 'slug', 'label' => 'Slug', 'id' => 'post_slug', 'full' => true],
                    ] as $field) { $field['value'] = $values[$field['name']] ?? ''; require __DIR__ . '/../partials/field.php'; } ?>
                    <div class="form-field form-field--full">
                        <label for="excerpt">Excerpt</label>
                        <textarea class="textarea" id="excerpt" name="excerpt" rows="3" placeholder="One or two sentences shown on cards and search results."><?= e((string) ($values['excerpt'] ?? '')) ?></textarea>
                    </div>
                    <div class="form-field form-field--full">
                        <div class="label-row">
                            <label for="content">Content</label>
                            <span class="form-hint">HTML allowed: h2, h3, p, ul, ol, li, strong, em, a, blockquote, pre, code, img</span>
                        </div>
                        <textarea class="textarea" id="content" name="content" rows="22" style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:.86rem" data-maxlength="60000"><?= e((string) ($values['content'] ?? '')) ?></textarea>
                        <?php foreach (($errors['content'] ?? []) as $message): ?><div class="form-error"><?= e($message) ?></div><?php endforeach; ?>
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
                            ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'options' => ['draft' => 'Draft', 'published' => 'Published', 'scheduled' => 'Scheduled']],
                            ['name' => 'published_at', 'label' => 'Publish date/time', 'type' => 'datetime-local'],
                            ['name' => 'category_id', 'label' => 'Category', 'type' => 'select', 'options' => $categories, 'placeholder' => 'Uncategorised'],
                            ['name' => 'reading_minutes', 'label' => 'Reading minutes', 'type' => 'number', 'min' => 0, 'hint' => 'Leave 0 to estimate automatically.'],
                            ['name' => 'tags', 'label' => 'Tags', 'placeholder' => 'php, revenue, architecture'],
                            ['name' => 'cover_image', 'label' => 'Cover image', 'placeholder' => 'uploads/blog/…'],
                        ] as $field) { $field['value'] = $values[$field['name']] ?? ''; require __DIR__ . '/../partials/field.php'; } ?>
                        <div class="form-field">
                            <input type="hidden" name="allow_comments" value="0">
                            <label class="switch"><input type="checkbox" name="allow_comments" value="1"<?= (int) ($values['allow_comments'] ?? 1) === 1 ? ' checked' : '' ?>><span>Allow comments</span></label>
                        </div>
                        <div class="form-field">
                            <input type="hidden" name="is_featured" value="0">
                            <label class="switch"><input type="checkbox" name="is_featured" value="1"<?= (int) ($values['is_featured'] ?? 0) === 1 ? ' checked' : '' ?>><span>Feature this post</span></label>
                        </div>
                    </div>
                </div>
                <div class="card__foot" style="flex-direction:column;align-items:stretch">
                    <button class="btn btn--primary" type="submit"><?= icon('check') ?> <?= $isEdit ? 'Save post' : 'Create post' ?></button>
                    <?php if ($isEdit && can('blog.delete')): ?>
                        <button class="btn btn--danger" type="submit" formaction="<?= e(url('admin/blog/delete/' . (int) $post['id'])) ?>" formmethod="post" formnovalidate
                                onclick="return confirm('Delete this post and its comments?')"><?= icon('trash') ?> Delete post</button>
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
                        ] as $field) { $field['value'] = $values[$field['name']] ?? ''; require __DIR__ . '/../partials/field.php'; } ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>
