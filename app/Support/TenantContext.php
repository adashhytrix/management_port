<?php

namespace App\Support;

final class TenantContext
{
    public static function id(): ?int
    {
        if (! auth()->hasUser()) {
            return null;
        }

        $user = auth()->user();
        if (! $user) {
            return null;
        }

        return $user->organization_id ?? $user->institute_id;
    }
}
