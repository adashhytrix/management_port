<?php

namespace App\Services;

use App\Models\OperationalEvent;
use Illuminate\Database\Eloquent\Model;

class OperationalEvents
{
    public function record(string $eventKey, string $eventType, Model $subject, array $payload): OperationalEvent
    {
        return OperationalEvent::withoutGlobalScopes()->firstOrCreate(
            ['event_key' => $eventKey],
            [
                'organization_id' => $subject->organization_id ?? $subject->institute_id,
                'event_type' => $eventType,
                'subject_type' => $subject::class,
                'subject_id' => $subject->getKey(),
                'payload' => $payload,
                'available_at' => now(),
            ]
        );
    }
}
