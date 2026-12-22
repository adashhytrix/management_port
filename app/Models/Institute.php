<?php

namespace App\Models;

use App\Enums\InstituteType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Institute extends Model
{
    protected $fillable = ['name', 'slug', 'is_active', 'type', 'contact_email', 'phone', 'address', 'website', 'timezone', 'currency'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'type' => InstituteType::class];
    }

    public function displayName(): string
    {
        $name = trim(preg_replace('/\s+/u', ' ', $this->name));

        return $name === '' ? 'Institute' : Str::title($name);
    }

    public function memberLabel(bool $plural = true): string
    {
        $label = in_array($this->type, [InstituteType::Gym, InstituteType::Library], true) ? 'Member' : 'Student';

        return $plural ? Str::plural($label) : $label;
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

    public function saasSubscriptions(): HasMany
    {
        return $this->hasMany(SaasSubscription::class);
    }
}
