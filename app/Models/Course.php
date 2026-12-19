<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Course extends Model
{
    protected $fillable = ['name', 'description'];

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }
}
