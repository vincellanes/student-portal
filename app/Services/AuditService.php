<?php
declare(strict_types=1);

namespace App\Services;

use App\Core\App;

/** Append-only audit trail for grade, lock, roster, account and reviewer changes. */
final class AuditService
{
    private App $app;

    public function __construct(App $app)
    {
        $this->app = $app;
    }

    public function log(?int $actorId, string $action, string $entityType, ?int $entityId, ?array $before, ?array $after): void
    {
        $this->app->db->exec(
            'INSERT INTO audit_logs (actor_id, action, entity_type, entity_id, before_json, after_json, created_at)
             VALUES (?, ?, ?, ?, ?, ?, UTC_TIMESTAMP())',
            [
                $actorId,
                $action,
                $entityType,
                $entityId,
                $before === null ? null : json_encode($before, JSON_UNESCAPED_UNICODE),
                $after === null ? null : json_encode($after, JSON_UNESCAPED_UNICODE),
            ]
        );
    }
}
