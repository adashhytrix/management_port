<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaasPlan extends Model
{
    protected $fillable = ['provider_plan_id', 'billing_mode', 'name', 'amount_cents', 'currency', 'period', 'interval', 'total_count', 'enabled'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'interval' => 'integer', 'total_count' => 'integer', 'enabled' => 'boolean'];
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(SaasSubscription::class);
    }
}
