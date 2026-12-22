<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SaasSubscription extends Model
{
    use BelongsToOrganization;
    protected $fillable = ['institute_id', 'saas_plan_id', 'request_token', 'provider_subscription_id', 'checkout_url', 'status', 'operation_state', 'current_end'];

    protected function casts(): array
    {
        return ['current_end' => 'datetime'];
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SaasPlan::class, 'saas_plan_id');
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }
}
