<?php

namespace App\Models\Concerns;

use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToOrganization
{
    protected static function bootBelongsToOrganization(): void
    {
        static::addGlobalScope('organization', function (Builder $query) {
            if ($organizationId = TenantContext::id()) {
                $query->where($query->getModel()->qualifyColumn('organization_id'), $organizationId);
            }
        });

        static::creating(function (Model $model) {
            $organizationId = $model->organization_id ?? $model->getAttribute('institute_id');
            if ($organizationId === null && $model->getTable() !== 'users') {
                $organizationId = TenantContext::id();
            }
            if ($organizationId !== null) {
                $model->setAttribute('organization_id', $organizationId);
                if (in_array($model->getTable(), [
                    'users', 'students', 'courses', 'batches', 'batch_student', 'membership_plans',
                    'memberships', 'fee_structures', 'student_fees', 'fee_payments', 'attendances',
                    'whatsapp_templates', 'whatsapp_reminder_settings', 'whatsapp_reminders',
                    'saas_subscriptions',
                ], true) && $model->getAttribute('institute_id') === null) {
                    $model->setAttribute('institute_id', $organizationId);
                }
            }
        });
    }

    public function organization(): BelongsTo
    {
        return $this->belongsTo(\App\Models\Institute::class, 'organization_id');
    }
}
