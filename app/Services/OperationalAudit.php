<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class OperationalAudit
{
    public function record(string $event, Model $model, array $before = [], array $after = [], ?int $organizationId = null): void
    {
        $organizationId ??= (int) ($model->organization_id ?? $model->institute_id ?? 0);
        AuditLog::withoutGlobalScopes()->create([
            'organization_id' => $organizationId ?: null,
            'actor_id' => auth()->id(),
            'event' => $event,
            'entity_type' => $model::class,
            'entity_id' => $model->getKey(),
            'before' => $before ?: null,
            'after' => $after ?: null,
            'ip_address' => request()?->ip(),
            'created_at' => now(),
        ]);
    }

    /** @param list<string> $fields */
    public function changed(Model $model, array $fields): array
    {
        $before = [];
        $after = [];
        foreach ($fields as $field) {
            if ($model->wasChanged($field)) {
                $before[$field] = $model->getRawOriginal($field);
                $after[$field] = $model->getAttribute($field);
            }
        }

        return compact('before', 'after');
    }
}
