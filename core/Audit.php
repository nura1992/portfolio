<?php
/**
 * Activity log writer used by every admin mutation.
 *
 * The logger is intentionally resilient: a logging failure must never break
 * the request that triggered it.
 */

declare(strict_types=1);

namespace Core;

final class Audit
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function record(string $action, ?string $subjectType = null, ?int $subjectId = null, array $meta = [], ?int $userId = null): void
    {
        try {
            $resolvedUser = $userId;
            if ($resolvedUser === null) {
                $resolvedUser = App::hasInstance() ? (auth()->id() ?: null) : null;
            }
            $this->db->insert('activity_logs', [
                'user_id' => $resolvedUser,
                'action' => mb_substr($action, 0, 100),
                'subject_type' => $subjectType !== null ? mb_substr($subjectType, 0, 60) : null,
                'subject_id' => $subjectId,
                'meta' => $meta !== [] ? json_encode($meta, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'ip_address' => App::hasInstance() ? app()->request()->ip() : null,
                'user_agent' => App::hasInstance() ? mb_substr(app()->request()->userAgent(), 0, 255) : null,
                'created_at' => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable) {
            // Never break the request because logging failed.
        }
    }
}
