<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaasPlan extends Model
{
    protected $fillable = ['provider_plan_id', 'name', 'amount_cents', 'currency', 'period', 'interval', 'total_count', 'enabled'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'interval' => 'integer', 'total_count' => 'integer', 'enabled' => 'boolean'];
    }
}
