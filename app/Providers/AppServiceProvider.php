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
use App\Services\OperationalAudit;
use App\Services\OperationalEvents;
use App\Services\PlatformSettings;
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
        app(PlatformSettings::class)->apply();
        config()->set('livewire.temporary_file_upload.disk', 'local');
        Gate::define('view-documents', fn (User $user) => $user->canAccessArea('institute-admin') || $user->canAccessArea('staff'));
        Gate::define('view-institute-reports', fn (User $user) => $user->canAccessArea('institute-admin') || $user->canAccessArea('staff'));
        Gate::policy(Attendance::class, AttendancePolicy::class);
        foreach ([Course::class, Batch::class, MembershipPlan::class, Membership::class, FeeStructure::class, StudentFee::class, FeePayment::class, WhatsAppTemplate::class, WhatsAppReminder::class, WhatsAppReminderSetting::class] as $model) {
            Gate::policy($model, InstituteRecordPolicy::class);
        }
        Livewire::addPersistentMiddleware([EnsureAreaAccess::class]);

        User::created(function (User $user) {
            app(OperationalAudit::class)->record('user.created', $user, after: [
                'role_id' => $user->role_id,
                'is_active' => $user->is_active,
            ]);
        });
        User::updated(function (User $user) {
            $changes = app(OperationalAudit::class)->changed($user, ['role_id', 'is_active', 'email']);
            if ($changes['before'] !== []) {
                app(OperationalAudit::class)->record('user.access_changed', $user, $changes['before'], $changes['after']);
            }
        });
        FeeStructure::saved(function (FeeStructure $structure) {
            $audit = app(OperationalAudit::class);
            $changes = $structure->wasRecentlyCreated
                ? ['before' => [], 'after' => $structure->only(['name', 'amount_cents', 'currency'])]
                : $audit->changed($structure, ['name', 'amount_cents', 'currency']);
            $audit->record($structure->wasRecentlyCreated ? 'fee_structure.created' : 'fee_structure.updated', $structure, $changes['before'], $changes['after']);
        });
        FeeStructure::deleted(function (FeeStructure $structure) {
            app(OperationalAudit::class)->record('fee_structure.deleted', $structure, $structure->only([
                'name', 'amount_cents', 'currency',
            ]));
        });
        StudentFee::saved(function (StudentFee $fee) {
            $audit = app(OperationalAudit::class);
            $changes = $fee->wasRecentlyCreated
                ? ['before' => [], 'after' => $fee->only(['student_id', 'fee_structure_id', 'amount_cents', 'due_on'])]
                : $audit->changed($fee, ['amount_cents', 'due_on', 'voided_at', 'voided_by', 'void_reason']);
            $audit->record($fee->wasRecentlyCreated ? 'fee.assigned' : 'fee.updated', $fee, $changes['before'], $changes['after']);
        });
        FeePayment::saved(function (FeePayment $payment) {
            $audit = app(OperationalAudit::class);
            $changes = $payment->wasRecentlyCreated
                ? ['before' => [], 'after' => $payment->only(['student_fee_id', 'amount_cents', 'paid_on', 'method', 'reference'])]
                : $audit->changed($payment, ['amount_cents', 'paid_on', 'method', 'reference', 'voided_at', 'voided_by', 'void_reason']);
            $audit->record($payment->wasRecentlyCreated ? 'payment.recorded' : 'payment.updated', $payment, $changes['before'], $changes['after']);
            $event = $payment->voided_at ? 'payment.voided' : 'payment.recorded';
            app(OperationalEvents::class)->record("payment.{$payment->id}.{$event}", $event, $payment, [
                'payment_id' => $payment->id,
                'student_fee_id' => $payment->student_fee_id,
                'amount_cents' => $payment->amount_cents,
                'paid_on' => $payment->paid_on?->toDateString(),
                'method' => $payment->method,
                'voided_at' => $payment->voided_at?->toIso8601String(),
            ]);
        });
        WhatsAppReminder::saved(function (WhatsAppReminder $reminder) {
            if (! $reminder->wasChanged('status')) {
                return;
            }
            app(OperationalEvents::class)->record(
                "whatsapp.{$reminder->id}.{$reminder->status}",
                'whatsapp.'.$reminder->status,
                $reminder,
                [
                    'reminder_id' => $reminder->id,
                    'student_fee_id' => $reminder->student_fee_id,
                    'status' => $reminder->status,
                    'provider_message_id' => $reminder->provider_message_id,
                    'outcome' => $reminder->outcome,
                ]
            );
        });
    }
}
