<?php

namespace App\Models;

use App\Enums\InstituteType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Institute extends Model
{
    protected $fillable = ['name', 'slug', 'is_active', 'type', 'contact_email', 'phone', 'address', 'website', 'timezone', 'currency'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'type' => InstituteType::class];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class);
    }

    public function membershipPlans(): HasMany
    {
        return $this->hasMany(MembershipPlan::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function feeStructures(): HasMany
    {
        return $this->hasMany(FeeStructure::class);
    }

    public function studentFees(): HasMany
    {
        return $this->hasMany(StudentFee::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function whatsappTemplates(): HasMany
    {
        return $this->hasMany(WhatsAppTemplate::class);
    }

    public function whatsappReminders(): HasMany
    {
        return $this->hasMany(WhatsAppReminder::class);
    }

    public function whatsappReminderSetting(): HasOne
    {
        return $this->hasOne(WhatsAppReminderSetting::class);
    }
}
