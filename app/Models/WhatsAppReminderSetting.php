<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppReminderSetting extends Model
{
    use BelongsToOrganization;
    protected $table = 'whatsapp_reminder_settings';

    protected $fillable = ['whatsapp_template_id', 'hour', 'enabled'];

    protected function casts(): array
    {
        return ['enabled' => 'boolean', 'hour' => 'integer'];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplate::class, 'whatsapp_template_id');
    }
}
