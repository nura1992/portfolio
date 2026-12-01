<?php
/** @var array $profile $sections $types $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="grid-2" style="grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);align-items:start">
    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Sections (<?= count($sections) ?>)</h3></div>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Order</th><th>Section</th><th>Records</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($sections as $index => $section): ?>
                    <tr>
                        <td style="width:80px">
                            <div style="display:flex;gap:2px">
                                <form method="post" action="<?= e(url('admin/cvs/sections/' . (int) $profile['id'])) ?>">
                                    <?= csrf_field() ?><input type="hidden" name="cv_action" value="move"><input type="hidden" name="section_id" value="<?= (int) $section['id'] ?>"><input type="hidden" name="direction" value="up">
                                    <button class="btn btn--icon btn--ghost btn--sm" type="submit"<?= $index === 0 ? ' disabled' : '' ?>><?= icon('arrow-up') ?></button>
                                </form>
                                <form method="post" action="<?= e(url('admin/cvs/sections/' . (int) $profile['id'])) ?>">
                                    <?= csrf_field() ?><input type="hidden" name="cv_action" value="move"><input type="hidden" name="section_id" value="<?= (int) $section['id'] ?>"><input type="hidden" name="direction" value="down">
                                    <button class="btn btn--icon btn--ghost btn--sm" type="submit"<?= $index === count($sections) - 1 ? ' disabled' : '' ?>><?= icon('arrow-down') ?></button>
                                </form>
                            </div>
                        </td>
                        <td><strong><?= e((string) $section['title']) ?></strong><div class="form-hint"><?= e((string) $section['type']) ?></div></td>
                        <td>
                            <?php if (!empty($types[$section['type']]['source'])): ?>
                                <a class="badge badge--accent" href="<?= e(url('admin/cvs/items/' . (int) $section['id'])) ?>"><?= (int) $section['item_count'] ?> selected</a>
                            <?php else: ?>
                                <span class="badge">Managed by profile</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-right">
                            <form method="post" action="<?= e(url('admin/cvs/sections/' . (int) $profile['id'])) ?>" onsubmit="return confirm('Remove this section?')">
                                <?= csrf_field() ?><input type="hidden" name="cv_action" value="delete"><input type="hidden" name="section_id" value="<?= (int) $section['id'] ?>">
                                <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>Add a section</h3></div>
        <form method="post" action="<?= e(url('admin/cvs/sections/' . (int) $profile['id'])) ?>">
            <?= csrf_field() ?><input type="hidden" name="cv_action" value="create">
            <div class="card__body">
                <div class="form-grid" style="grid-template-columns:1fr">
                    <div class="form-field">
                        <label for="type">Section type</label>
                        <select class="select" id="type" name="type">
                            <?php foreach ($types as $type => $meta): ?><option value="<?= e($type) ?>"><?= e($meta['label']) ?></option><?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-field">
                        <label for="title">Heading (optional)</label>
                        <input class="input" id="title" name="title" placeholder="Defaults to the section type">
                    </div>
                </div>
            </div>
            <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('plus') ?> Add section</button></div>
        </form>
    </div>
</div>
