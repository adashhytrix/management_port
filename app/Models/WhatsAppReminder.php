<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsAppReminder extends Model
{
    use BelongsToOrganization;
    protected $table = 'whatsapp_reminders';

    protected $fillable = ['student_fee_id', 'whatsapp_template_id', 'status'];

    protected function casts(): array
    {
        return ['attempted_at' => 'datetime'];
    }

    public function studentFee(): BelongsTo
    {
        return $this->belongsTo(StudentFee::class);
    }

    public function template(): BelongsTo
    {
        return $this->belongsTo(WhatsAppTemplate::class, 'whatsapp_template_id');
    }
}
