<?php
/** @var array $message $replies $previous $head */
require __DIR__ . '/../partials/page-head.php';
?>
<div class="grid-2" style="grid-template-columns:minmax(0,1.5fr) minmax(280px,1fr);align-items:start">
    <div style="display:grid;gap:1.1rem">
        <div class="card" style="margin-top:0">
            <div class="card__head">
                <div style="display:flex;align-items:center;gap:.7rem">
                    <span class="avatar"><?= e(mb_strtoupper(mb_substr((string) $message['name'], 0, 1))) ?></span>
                    <div>
                        <h3><?= e((string) $message['name']) ?></h3>
                        <div class="form-hint"><?= e((string) $message['email']) ?><?php if (!empty($message['company'])): ?> · <?= e((string) $message['company']) ?><?php endif; ?></div>
                    </div>
                </div>
                <span class="badge badge--<?= (string) $message['status'] === 'new' ? 'accent' : 'success' ?>"><?= e(ucfirst((string) $message['status'])) ?></span>
            </div>
            <div class="card__body">
                <dl class="kv" style="margin-bottom:1rem">
                    <?php foreach (['phone' => 'Phone', 'company' => 'Company', 'budget' => 'Budget', 'service_interest' => 'Service interest'] as $key => $label): ?>
                        <?php if (!empty($message[$key])): ?><dt><?= e($label) ?></dt><dd style="font-weight:500"><?= e((string) $message[$key]) ?></dd><?php endif; ?>
                    <?php endforeach; ?>
                    <dt>Received</dt><dd style="font-weight:500"><?= e(format_date($message['created_at'], 'd M Y H:i')) ?></dd>
                    <dt>IP</dt><dd style="font-weight:500"><?= e((string) ($message['ip_address'] ?? 'unknown')) ?></dd>
                </dl>
                <div class="divider"></div>
                <p style="white-space:pre-wrap;line-height:1.7"><?= e((string) $message['message']) ?></p>
            </div>
            <div class="card__foot" style="justify-content:space-between">
                <a class="btn btn--ghost btn--sm" href="mailto:<?= e((string) $message['email']) ?>?subject=Re: <?= e(rawurlencode((string) ($message['subject'] ?? 'Your enquiry'))) ?>"><?= icon('mail') ?> Open in mail client</a>
                <div style="display:flex;gap:.4rem">
                    <?php foreach (['archived' => 'Archive', 'spam' => 'Spam'] as $value => $label): ?>
                        <form method="post" action="<?= e(url('admin/messages/update/' . (int) $message['id'])) ?>">
                            <?= csrf_field() ?><input type="hidden" name="message_action" value="<?= e($value) ?>">
                            <button class="btn btn--sm btn--ghost" type="submit"><?= e($label) ?></button>
                        </form>
                    <?php endforeach; ?>
                    <?php if (can('messages.delete')): ?>
                        <form method="post" action="<?= e(url('admin/messages/delete/' . (int) $message['id'])) ?>" onsubmit="return confirm('Delete this message?')">
                            <?= csrf_field() ?>
                            <button class="btn btn--sm btn--danger" type="submit"><?= icon('trash') ?></button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="card" style="margin-top:0">
            <div class="card__head"><h3>Reply</h3><span class="form-hint">Sent from <?= e((string) setting('site.email', '')) ?></span></div>
            <form method="post" action="<?= e(url('admin/messages/show/' . (int) $message['id'])) ?>">
                <?= csrf_field() ?>
                <div class="card__body">
                    <textarea class="textarea" name="body" rows="7" placeholder="Hello <?= e((string) explode(' ', (string) $message['name'])[0]) ?>, thanks for reaching out…" required></textarea>
                </div>
                <div class="card__foot"><button class="btn btn--primary" type="submit"><?= icon('send') ?> Send reply</button></div>
            </form>
        </div>

        <?php if ($replies !== []): ?>
            <div class="card" style="margin-top:0">
                <div class="card__head"><h3>Conversation</h3></div>
                <div class="card__body" style="display:grid;gap:.8rem">
                    <?php foreach ($replies as $reply): ?>
                        <div class="card card--flat" style="margin:0;padding:.8rem 1rem;border-left:3px solid var(--accent)">
                            <div class="form-hint"><?= e((string) ($reply['user_name'] ?? 'Admin')) ?> · <?= e(format_date($reply['created_at'], 'd M Y H:i')) ?><?= empty($reply['sent_at']) ? ' · not sent' : '' ?></div>
                            <p style="margin:.4rem 0 0;white-space:pre-wrap"><?= e((string) $reply['body']) ?></p>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="card" style="margin-top:0">
        <div class="card__head"><h3>History from this sender</h3></div>
        <div class="card__body">
            <?php foreach ($previous as $row): ?>
                <a href="<?= e(url('admin/messages/show/' . (int) $row['id'])) ?>" style="display:block;padding:.55rem 0;border-bottom:1px solid var(--border)">
                    <strong style="font-size:.85rem"><?= e((string) ($row['subject'] ?: 'No subject')) ?></strong>
                    <div class="form-hint"><?= e(format_date($row['created_at'], 'd M Y')) ?></div>
                </a>
            <?php endforeach; ?>
            <?php if ($previous === []): ?><p class="text-muted" style="margin:0">No earlier messages from this sender.</p><?php endif; ?>
        </div>
    </div>
</div>
