<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    use BelongsToOrganization;
    protected $fillable = ['student_id', 'attended_on', 'status', 'created_by', 'updated_by'];

    protected function casts(): array
    {
        return ['attended_on' => 'date', 'status' => AttendanceStatus::class];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }
}
