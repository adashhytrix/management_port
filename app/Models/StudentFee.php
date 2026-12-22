<?php

namespace App\Models;

use App\Models\Concerns\BelongsToOrganization;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StudentFee extends Model
{
    use BelongsToOrganization;
    protected $fillable = ['student_id', 'fee_structure_id', 'created_by', 'fee_name', 'amount_cents', 'currency', 'due_on', 'request_token'];

    protected function casts(): array
    {
        return ['amount_cents' => 'integer', 'due_on' => 'date', 'voided_at' => 'datetime'];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class)->withTrashed();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(FeePayment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function voider(): BelongsTo
    {
        return $this->belongsTo(User::class, 'voided_by');
    }
}
