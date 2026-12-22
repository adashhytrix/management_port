<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WhatsAppTemplate extends Model
{
    use BelongsToOrganization;
    protected $table = 'whatsapp_templates';

    protected $fillable = ['name', 'language'];

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function reminders(): HasMany
    {
        return $this->hasMany(WhatsAppReminder::class, 'whatsapp_template_id');
    }
}
