<?php
/** @var string $status */
$map = [
    'published' => ['success', 'Published'],
    'draft' => ['warning', 'Draft'],
    'scheduled' => ['accent', 'Scheduled'],
    'archived' => ['', 'Archived'],
    'active' => ['success', 'Active'],
    'inactive' => ['danger', 'Inactive'],
    'suspended' => ['danger', 'Suspended'],
    'unread' => ['accent', 'Unread'],
    'read' => ['', 'Read'],
    'replied' => ['success', 'Replied'],
    'archived_msg' => ['warning', 'Archived'],
    'approved' => ['success', 'Approved'],
    'pending' => ['warning', 'Pending'],
    'spam' => ['danger', 'Spam'],
    'subscribed' => ['success', 'Subscribed'],
    'unsubscribed' => ['', 'Unsubscribed'],
    'bounced' => ['danger', 'Bounced'],
    'completed' => ['success', 'Completed'],
    'running' => ['accent', 'Running'],
    'failed' => ['danger', 'Failed'],
    'live' => ['success', 'Live'],
    'maintenance' => ['warning', 'Maintenance'],
    'completed_project' => ['success', 'Completed'],
    'in_progress' => ['accent', 'In progress'],
    'concept' => ['warning', 'Concept'],
];
[$variant, $label] = $map[$status] ?? ['', ucfirst(str_replace('_', ' ', $status))];
?>
<span class="badge<?= $variant !== '' ? ' badge--' . $variant : '' ?> badge--dot"><?= e($label) ?></span>
