<?php

namespace App\Providers;

use App\Http\Middleware\EnsureAreaAccess;
use App\Models\Attendance;
use App\Models\Batch;
use App\Models\Course;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\StudentFee;
use App\Models\User;
use App\Models\WhatsAppReminder;
use App\Models\WhatsAppReminderSetting;
use App\Models\WhatsAppTemplate;
use App\Policies\AttendancePolicy;
use App\Policies\InstituteRecordPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        config()->set('livewire.temporary_file_upload.disk', 'local');
        Gate::define('view-documents', fn (User $user) => $user->canAccessArea('institute-admin') || $user->canAccessArea('staff'));
        Gate::define('view-institute-reports', fn (User $user) => $user->canAccessArea('institute-admin') || $user->canAccessArea('staff'));
        Gate::policy(Attendance::class, AttendancePolicy::class);
        foreach ([Course::class, Batch::class, MembershipPlan::class, Membership::class, FeeStructure::class, StudentFee::class, FeePayment::class, WhatsAppTemplate::class, WhatsAppReminder::class, WhatsAppReminderSetting::class] as $model) {
            Gate::policy($model, InstituteRecordPolicy::class);
        }
        Livewire::addPersistentMiddleware([EnsureAreaAccess::class]);
    }
}
