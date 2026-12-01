<?php
/**
 * Reusable form field renderer.
 *
 * Supported $field keys:
 *  name, label, type (text|email|url|password|number|tel|date|datetime|textarea|select|checkbox|switch|file|hidden|color|json|tags),
 *  value, options (select), hint, required, full, rows, placeholder, min, max, step, accept, readonly, disabled, id, attrs
 *
 * @var array $field
 * @var array $errors
 */
$name = (string) ($field['name'] ?? '');
$type = (string) ($field['type'] ?? 'text');
$id = (string) ($field['id'] ?? 'f_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name));
$label = $field['label'] ?? null;
$value = $field['value'] ?? '';
$required = !empty($field['required']);
$full = !empty($field['full']) || in_array($type, ['textarea', 'json'], true);
$hint = $field['hint'] ?? '';
$placeholder = $field['placeholder'] ?? '';
$attrs = (string) ($field['attrs'] ?? '');
$class = 'form-field' . ($full ? ' form-field--full' : '');
$fieldErrors = $errors[$name] ?? [];
$invalid = $fieldErrors !== [] ? ' is-invalid' : '';
$aria = $fieldErrors !== [] ? ' aria-invalid="true" aria-describedby="' . e($id) . '_error"' : '';
?>
<?php if ($type === 'hidden'): ?>
    <input type="hidden" name="<?= e($name) ?>" id="<?= e($id) ?>" value="<?= e((string) $value) ?>">
<?php else: ?>
<div class="<?= $class ?>">
    <?php if ($label !== null && $type !== 'checkbox' && $type !== 'switch'): ?>
        <div class="label-row">
            <label for="<?= e($id) ?>"><?= e($label) ?><?php if ($required): ?> <span class="req">*</span><?php endif; ?></label>
            <?php if (!empty($field['label_extra'])): ?><?= $field['label_extra'] ?><?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($type === 'textarea'): ?>
        <textarea class="textarea<?= $invalid ?>" id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= (int) ($field['rows'] ?? 5) ?>"
            placeholder="<?= e($placeholder) ?>"<?= $required ? ' required' : '' ?><?= $aria ?><?= !empty($field['readonly']) ? ' readonly' : '' ?><?= $attrs !== '' ? ' ' . $attrs : '' ?>><?= e((string) $value) ?></textarea>
    <?php elseif ($type === 'select'): ?>
        <select class="select<?= $invalid ?>" id="<?= e($id) ?>" name="<?= e($name) ?>"<?= $required ? ' required' : '' ?><?= $aria ?><?= $attrs !== '' ? ' ' . $attrs : '' ?>>
            <?php if (!empty($field['placeholder'])): ?><option value=""><?= e($placeholder) ?></option><?php endif; ?>
            <?php foreach ((array) ($field['options'] ?? []) as $optValue => $optLabel): ?>
                <?php $selected = (string) $optValue === (string) $value; ?>
                <option value="<?= e((string) $optValue) ?>"<?= $selected ? ' selected' : '' ?>><?= e((string) $optLabel) ?></option>
            <?php endforeach; ?>
        </select>
    <?php elseif ($type === 'checkbox' || $type === 'switch'): ?>
        <input type="hidden" name="<?= e($name) ?>" value="0">
        <label class="<?= $type === 'switch' ? 'switch' : 'checkline' ?>" for="<?= e($id) ?>">
            <input type="checkbox" id="<?= e($id) ?>" name="<?= e($name) ?>" value="1"<?= !empty($value) ? ' checked' : '' ?><?= $attrs !== '' ? ' ' . $attrs : '' ?>>
            <span><?= e((string) ($label ?? 'Enable')) ?></span>
        </label>
    <?php elseif ($type === 'file'): ?>
        <input class="input<?= $invalid ?>" type="file" id="<?= e($id) ?>" name="<?= e($name) ?>" accept="<?= e((string) ($field['accept'] ?? 'image/*')) ?>"<?= $attrs !== '' ? ' ' . $attrs : '' ?>>
        <?php if (!empty($field['file_label_id'])): ?><span class="form-hint" id="<?= e($field['file_label_id']) ?>">No file selected</span><?php endif; ?>
    <?php else: ?>
        <input class="input<?= $invalid ?><?= !empty($field['large']) ? ' input--lg' : '' ?>" type="<?= e($type) ?>" id="<?= e($id) ?>" name="<?= e($name) ?>"
            value="<?= e((string) $value) ?>" placeholder="<?= e($placeholder) ?>"<?= $required ? ' required' : '' ?>
            <?php if (isset($field['min'])): ?>min="<?= e((string) $field['min']) ?>"<?php endif; ?>
            <?php if (isset($field['max'])): ?>max="<?= e((string) $field['max']) ?>"<?php endif; ?>
            <?php if (isset($field['step'])): ?>step="<?= e((string) $field['step']) ?>"<?php endif; ?>
            <?= $aria ?><?= !empty($field['readonly']) ? ' readonly' : '' ?><?= $attrs !== '' ? ' ' . $attrs : '' ?>>
    <?php endif; ?>

    <?php if ($hint !== ''): ?><div class="form-hint"><?= e($hint) ?></div><?php endif; ?>
    <?php foreach ($fieldErrors as $message): ?>
        <div class="form-error" id="<?= e($id) ?>_error"><?= e((string) $message) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>
