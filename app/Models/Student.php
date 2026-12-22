<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Student extends Model
{
    use BelongsToOrganization, SoftDeletes;

    protected $fillable = [
        'name', 'date_of_birth', 'email', 'phone', 'address',
        'guardian_name', 'guardian_relationship', 'guardian_email', 'guardian_phone', 'photo_path', 'whatsapp_number',
    ];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date', 'whatsapp_opted_in_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (Student $student) {
            $student->search_key = mb_strtolower(preg_replace('/\s+/u', ' ', trim($student->name)));
            $student->normalized_phone = preg_replace('/\D+/', '', (string) ($student->phone ?? ''));
        });
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }
}
