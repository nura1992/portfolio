<?php
/**
 * Plain, inline-styled HTML email for contact form notifications.
 *
 * @var array $data   Submitted contact payload
 * @var array $meta   Request metadata (ip, user agent, time)
 */
$meta = $meta ?? [];
$rows = [
    'Name' => $data['name'] ?? '',
    'Email' => $data['email'] ?? '',
    'Phone' => $data['phone'] ?? '',
    'Company' => $data['company'] ?? '',
    'Service' => $data['service'] ?? '',
    'Budget' => $data['budget'] ?? '',
    'Subject' => $data['subject'] ?? '',
];
$siteName = (string) setting('site.name', 'Portfolio');
$accent = (string) setting('theme.accent', '#2563eb');
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="utf-8"><title>New enquiry</title></head>
<body style="margin:0;padding:24px;background:#f1f5f9;font-family:Arial,Helvetica,sans-serif;color:#0f172a">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:640px;margin:0 auto;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e2e8f0">
    <tr>
        <td style="background:#0b2545;padding:22px 26px">
            <div style="font-size:12px;letter-spacing:.14em;text-transform:uppercase;color:#93c5fd;font-weight:700">New website enquiry</div>
            <div style="font-size:20px;font-weight:700;color:#ffffff;margin-top:4px"><?= e($siteName) ?></div>
        </td>
    </tr>
    <tr>
        <td style="padding:24px 26px">
            <p style="margin:0 0 16px;font-size:14px;color:#475569">
                A visitor submitted the contact form at <strong><?= e($meta['time'] ?? date('Y-m-d H:i:s')) ?></strong>.
            </p>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="font-size:14px;border-collapse:collapse">
                <?php foreach ($rows as $label => $value): ?>
                    <?php if (trim((string) $value) === '') { continue; } ?>
                    <tr>
                        <td style="padding:7px 0;color:#64748b;width:120px;vertical-align:top;border-top:1px solid #f1f5f9"><?= e($label) ?></td>
                        <td style="padding:7px 0;font-weight:600;border-top:1px solid #f1f5f9"><?= e((string) $value) ?></td>
                    </tr>
                <?php endforeach; ?>
            </table>
            <div style="margin-top:20px;padding:16px;background:#f8fafc;border-left:3px solid <?= e($accent) ?>;border-radius:6px">
                <div style="font-size:12px;text-transform:uppercase;letter-spacing:.1em;color:#64748b;font-weight:700;margin-bottom:6px">Message</div>
                <div style="font-size:14px;line-height:1.6;white-space:pre-wrap"><?= e((string) ($data['message'] ?? '')) ?></div>
            </div>
            <?php if (!empty($data['email'])): ?>
                <p style="margin:20px 0 0">
                    <a href="mailto:<?= e((string) $data['email']) ?>" style="display:inline-block;background:<?= e($accent) ?>;color:#ffffff;text-decoration:none;padding:10px 18px;border-radius:8px;font-size:14px;font-weight:700">Reply to <?= e((string) $data['name']) ?></a>
                </p>
            <?php endif; ?>
        </td>
    </tr>
    <tr>
        <td style="padding:16px 26px;background:#f8fafc;border-top:1px solid #e2e8f0;font-size:12px;color:#94a3b8">
            Sent from the <?= e($siteName) ?> contact form · IP <?= e((string) ($meta['ip'] ?? 'unknown')) ?> · <?= e((string) ($meta['user_agent'] ?? '')) ?>
        </td>
    </tr>
</table>
</body>
</html>
