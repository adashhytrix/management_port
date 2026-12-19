<?php

namespace Tests\Feature;

use App\Livewire\InstituteAdmin\ManageStudents;
use App\Livewire\InstituteAdmin\ManageWhatsAppReminders;
use App\Models\FeePayment;
use App\Models\Institute;
use App\Models\Role;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class WhatsAppReminderTest extends TestCase
{
    use RefreshDatabase;

    private Institute $own;

    private Institute $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->seed(RoleSeeder::class);
        $this->own = Institute::create(['name' => 'Institute One', 'slug' => 'one', 'timezone' => 'America/New_York']);
        $this->other = Institute::create(['name' => 'Institute Two', 'slug' => 'two']);
        $this->admin = $this->user('institute-admin', $this->own);
        $this->travelTo(Carbon::parse('2028-03-01 14:15:00', 'UTC'));
        config(['services.whatsapp.enabled' => false, 'services.whatsapp.api_version' => 'v24.0',
            'services.whatsapp.phone_number_id' => '123456', 'services.whatsapp.token' => 'test-only-token',
            'services.whatsapp.allowed_templates' => 'fee_reminder:en_US', 'services.whatsapp.daily_limit' => '500']);
    }

    private function user(string $role, ?Institute $institute): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->firstOrFail()->id, 'institute_id' => $institute?->id]);
    }

    private function enableSender(): void
    {
        config(['services.whatsapp.enabled' => true]);
    }

    private function optedStudent(string $name = 'Student One', string $number = '+15551234567'): Student
    {
        $student = $this->own->students()->create(['name' => $name, 'whatsapp_number' => $number]);
        $student->forceFill(['whatsapp_opted_in_at' => now(), 'whatsapp_opted_in_by' => $this->admin->id, 'whatsapp_consent_note' => 'Written consent'])->save();

        return $student;
    }

    private function fee(Student $student, string $due = '2028-03-01'): StudentFee
    {
        $structure = $this->own->feeStructures()->create(['name' => 'Tuition', 'currency' => 'USD', 'amount_cents' => 10000]);

        return $this->own->studentFees()->create([
            'student_id' => $student->id, 'fee_structure_id' => $structure->id, 'created_by' => $this->admin->id,
            'fee_name' => 'Tuition', 'currency' => 'USD', 'amount_cents' => 10000, 'due_on' => $due,
            'request_token' => (string) Str::uuid(),
        ]);
    }

    private function schedule(int $hour = 9): void
    {
        $template = $this->own->whatsappTemplates()->create(['name' => 'fee_reminder', 'language' => 'en_US']);
        $this->own->whatsappReminderSetting()->create(['whatsapp_template_id' => $template->id, 'hour' => $hour, 'enabled' => true]);
    }

    public function test_recording_and_revoking_consent_requires_confirmation_and_valid_number(): void
    {
        $student = $this->own->students()->create(['name' => 'Member']);
        $component = Livewire::actingAs($this->admin)->test(ManageStudents::class)->call('edit', $student->id)
            ->assertSet('whatsapp_opt_in', false)->set('whatsapp_number', 'invalid')
            ->set('whatsapp_opt_in', true)->set('whatsapp_consent_note', 'Written consent')->call('save')
            ->assertHasErrors(['whatsapp_number']);
        $component->set('whatsapp_number', '+15551234567')->call('save')->assertHasErrors(['whatsapp_consent_note']);
        $component->set('whatsapp_confirm_consent', true)->call('save')->assertHasNoErrors();
        $student->refresh();
        $this->assertNotNull($student->whatsapp_opted_in_at);
        $this->assertSame($this->admin->id, $student->whatsapp_opted_in_by);
        Livewire::actingAs($this->admin)->test(ManageStudents::class)->call('edit', $student->id)
            ->set('whatsapp_number', '+15557654321')->call('save')->assertHasErrors(['whatsapp_consent_note']);
        $this->assertSame('+15551234567', $student->fresh()->whatsapp_number);
        Livewire::actingAs($this->admin)->test(ManageStudents::class)->call('edit', $student->id)
            ->set('whatsapp_opt_in', false)->call('save')->assertHasNoErrors();
        $this->assertNull($student->fresh()->whatsapp_opted_in_at);
        Http::assertNothingSent();
    }

    public function test_stale_student_form_cannot_restore_revoked_consent(): void
    {
        $student = $this->optedStudent();
        $stale = Livewire::actingAs($this->admin)->test(ManageStudents::class)->call('edit', $student->id);
        $student->forceFill(['whatsapp_opted_in_at' => null, 'whatsapp_opted_in_by' => null, 'whatsapp_consent_note' => null])->save();
        $stale->set('name', 'Updated')->call('save')->assertHasErrors(['whatsapp_number']);
        $this->assertNull($student->fresh()->whatsapp_opted_in_at);
    }

    public function test_template_and_schedule_configuration_are_admin_only_and_disabled_by_default(): void
    {
        $this->actingAs($this->admin)->get(route('institute-admin.whatsapp-reminders'))->assertOk();
        $component = Livewire::actingAs($this->admin)->test(ManageWhatsAppReminders::class)
            ->assertSet('enabled', false)->set('template_name', 'not_allowed')->set('language', 'en_US')
            ->call('addTemplate')->assertHasErrors(['template_name'])
            ->set('template_name', 'fee_reminder')
            ->call('addTemplate')->assertHasNoErrors();
        $template = $this->own->whatsappTemplates()->firstOrFail();
        $component->set('selected_template_id', (string) $template->id)->set('enabled', true)
            ->call('saveSettings')->assertHasErrors(['enabled']);
        $this->enableSender();
        $component->call('saveSettings')->assertHasNoErrors();
        $this->assertTrue($this->own->whatsappReminderSetting()->firstOrFail()->enabled);
        $component->call('deleteTemplate', $template->id)->assertSee('cannot be deleted');
        $otherTemplate = $this->other->whatsappTemplates()->create(['name' => 'other_template', 'language' => 'en_US']);
        $component->set('selected_template_id', (string) $otherTemplate->id)->call('saveSettings')
            ->assertHasErrors(['selected_template_id']);
        try {
            $component->call('deleteTemplate', $otherTemplate->id);
            $this->fail('Cross-tenant template access was allowed.');
        } catch (ModelNotFoundException $exception) {
            $this->assertNotEmpty($exception->getModel());
        }
        $staff = $this->user('staff', $this->own);
        Livewire::actingAs($staff)->test(ManageWhatsAppReminders::class)->assertForbidden();
        $this->withMiddleware()->withExceptionHandling();
        $this->actingAs($staff)->get(route('institute-admin.whatsapp-reminders'))->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_due_reminder_uses_outstanding_balance_and_is_not_duplicated(): void
    {
        $this->enableSender();
        $this->schedule();
        $student = $this->optedStudent();
        $fee = $this->fee($student);
        $payment = new FeePayment(['created_by' => $this->admin->id, 'amount_cents' => 2500,
            'paid_on' => '2028-02-28', 'method' => 'cash', 'request_token' => (string) Str::uuid()]);
        $payment->institute_id = $this->own->id;
        $fee->payments()->save($payment);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.example']]], 200)]);
        $this->artisan('reminders:send-due')->assertExitCode(0);
        $this->artisan('reminders:send-due')->assertExitCode(0);
        Http::assertSentCount(1);
        Http::assertSent(function (Request $request) {
            $body = $request->data();

            return $body['to'] === '15551234567' && $body['template']['name'] === 'fee_reminder'
                && $body['template']['language']['code'] === 'en_US'
                && array_column($body['template']['components'][0]['parameters'], 'text') === [
                    'Student One', 'Institute One', 'USD 75.00', '2028-03-01',
                ];
        });
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $fee->id, 'status' => 'accepted',
            'recipient_last_four' => '4567', 'provider_message_id' => 'wamid.example']);
        $this->assertDatabaseCount('whatsapp_reminders', 1);
    }

    public function test_due_time_opt_out_inactive_student_and_paid_fee_are_not_sent(): void
    {
        $this->enableSender();
        $this->schedule();
        $optedOut = $this->own->students()->create(['name' => 'No consent', 'whatsapp_number' => '+15550000001']);
        $withoutConsent = $this->fee($optedOut);
        $deleted = $this->optedStudent('Deleted member', '+15550000002');
        $deletedFee = $this->fee($deleted);
        $deleted->delete();
        $paidFee = $this->fee($this->optedStudent('Paid member', '+15550000003'));
        $payment = new FeePayment(['created_by' => $this->admin->id, 'amount_cents' => 10000, 'paid_on' => '2028-02-28',
            'method' => 'cash', 'request_token' => (string) Str::uuid()]);
        $payment->institute_id = $this->own->id;
        $paidFee->payments()->save($payment);
        $future = $this->fee($this->optedStudent('Future member', '+15550000004'), '2028-03-02');
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'unexpected']]], 200)]);
        $this->travelTo(Carbon::parse('2028-03-01 13:59:00', 'UTC'));
        $this->artisan('reminders:send-due')->assertExitCode(0);
        $this->assertDatabaseCount('whatsapp_reminders', 0);
        $this->travelTo(Carbon::parse('2028-03-01 14:00:00', 'UTC'));
        $this->artisan('reminders:send-due')->assertExitCode(0);
        Http::assertNothingSent();
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $withoutConsent->id, 'status' => 'skipped']);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $deletedFee->id, 'status' => 'skipped']);
        $this->assertDatabaseMissing('whatsapp_reminders', ['student_fee_id' => $paidFee->id]);
        $this->assertDatabaseMissing('whatsapp_reminders', ['student_fee_id' => $future->id]);
    }

    public function test_http_failures_and_unknown_outcomes_are_recorded_without_automatic_retry(): void
    {
        $this->enableSender();
        $this->schedule();
        $rejected = $this->fee($this->optedStudent('Rejected', '+15550000001'));
        $uncertain = $this->fee($this->optedStudent('Unknown', '+15550000002'));
        $timeout = $this->fee($this->optedStudent('Timeout', '+15550000003'));
        Http::fake(function (Request $request) {
            return match ($request['to']) {
                '15550000001' => Http::response(['error' => ['message' => 'private provider detail']], 400),
                '15550000002' => Http::response([], 503),
                '15550000003' => Http::failedConnection('test timeout'),
            };
        });
        $this->artisan('reminders:send-due')->assertExitCode(0);
        $this->artisan('reminders:send-due')->assertExitCode(0);
        Http::assertSentCount(3);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $rejected->id, 'status' => 'failed']);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $uncertain->id, 'status' => 'unknown']);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $timeout->id, 'status' => 'unknown']);
        $this->assertDatabaseMissing('whatsapp_reminders', ['outcome' => 'private provider detail']);
    }

    public function test_pending_reminder_rechecks_payment_and_consent_before_sending(): void
    {
        $this->enableSender();
        $this->schedule();
        $student = $this->optedStudent();
        $fee = $this->fee($student);
        $template = $this->own->whatsappTemplates()->firstOrFail();
        $this->own->whatsappReminders()->create(['student_fee_id' => $fee->id, 'whatsapp_template_id' => $template->id, 'status' => 'pending']);
        $student->forceFill(['whatsapp_opted_in_at' => null])->save();
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'unexpected']]], 200)]);
        $this->artisan('reminders:send-due')->assertExitCode(0);
        Http::assertNothingSent();
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $fee->id, 'status' => 'skipped']);
    }

    public function test_sender_is_disabled_by_default_and_incomplete_enabled_configuration_fails(): void
    {
        $this->schedule();
        $this->fee($this->optedStudent());
        Http::fake(['graph.facebook.com/*' => Http::response([], 200)]);
        $this->artisan('reminders:send-due')->assertExitCode(0);
        $this->assertDatabaseCount('whatsapp_reminders', 0);
        $this->enableSender();
        config(['services.whatsapp.phone_number_id' => 'invalid']);
        $this->artisan('reminders:send-due')->assertExitCode(1);
        Http::assertNothingSent();
    }

    public function test_daily_limit_defers_excess_and_never_sends_after_due_date(): void
    {
        $this->enableSender();
        config(['services.whatsapp.daily_limit' => '1']);
        $this->schedule();
        $first = $this->fee($this->optedStudent('First', '+15550000001'));
        $second = $this->fee($this->optedStudent('Second', '+15550000002'));
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.example']]], 200)]);
        $this->artisan('reminders:send-due')->assertExitCode(0);
        $this->artisan('reminders:send-due')->assertExitCode(0);
        Http::assertSentCount(1);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $first->id, 'status' => 'accepted']);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $second->id, 'status' => 'pending']);
        $this->travelTo(Carbon::parse('2028-03-02 14:15:00', 'UTC'));
        $this->artisan('reminders:send-due')->assertExitCode(0);
        Http::assertSentCount(1);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $second->id, 'status' => 'skipped']);
    }

    public function test_removing_template_from_allowlist_prevents_pending_send(): void
    {
        $this->enableSender();
        $this->schedule();
        $student = $this->optedStudent();
        $fee = $this->fee($student);
        $template = $this->own->whatsappTemplates()->firstOrFail();
        $this->own->whatsappReminders()->create(['student_fee_id' => $fee->id, 'whatsapp_template_id' => $template->id, 'status' => 'pending']);
        config(['services.whatsapp.allowed_templates' => 'another_template:en_US']);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'unexpected']]], 200)]);
        $this->artisan('reminders:send-due')->assertExitCode(0);
        Http::assertNothingSent();
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $fee->id, 'status' => 'skipped']);
    }

    public function test_pending_paid_and_voided_fees_are_not_sent(): void
    {
        $this->enableSender();
        $this->schedule();
        $paidFee = $this->fee($this->optedStudent('Paid', '+15550000001'));
        $voidedFee = $this->fee($this->optedStudent('Voided', '+15550000002'));
        $template = $this->own->whatsappTemplates()->firstOrFail();
        foreach ([$paidFee, $voidedFee] as $fee) {
            $this->own->whatsappReminders()->create(['student_fee_id' => $fee->id, 'whatsapp_template_id' => $template->id, 'status' => 'pending']);
        }
        $payment = new FeePayment(['created_by' => $this->admin->id, 'amount_cents' => 10000, 'paid_on' => '2028-02-28',
            'method' => 'cash', 'request_token' => (string) Str::uuid()]);
        $payment->institute_id = $this->own->id;
        $paidFee->payments()->save($payment);
        $voidedFee->forceFill(['voided_at' => now()])->save();
        Http::fake();
        $this->artisan('reminders:send-due')->assertExitCode(0);
        Http::assertNothingSent();
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $paidFee->id, 'status' => 'skipped']);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $voidedFee->id, 'status' => 'skipped']);
    }

    public function test_daily_limit_is_per_institute_and_history_is_isolated(): void
    {
        $this->enableSender();
        config(['services.whatsapp.daily_limit' => '1']);
        $this->schedule();
        $ownFee = $this->fee($this->optedStudent());
        $otherAdmin = $this->user('institute-admin', $this->other);
        $otherStudent = $this->other->students()->create(['name' => 'Other tenant member', 'whatsapp_number' => '+15550000002']);
        $otherStudent->forceFill(['whatsapp_opted_in_at' => now(), 'whatsapp_opted_in_by' => $otherAdmin->id, 'whatsapp_consent_note' => 'Written consent'])->save();
        $structure = $this->other->feeStructures()->create(['name' => 'Other fee', 'currency' => 'USD', 'amount_cents' => 10000]);
        $otherFee = $this->other->studentFees()->create([
            'student_id' => $otherStudent->id, 'fee_structure_id' => $structure->id, 'created_by' => $otherAdmin->id,
            'fee_name' => 'Other fee', 'currency' => 'USD', 'amount_cents' => 10000, 'due_on' => '2028-03-01',
            'request_token' => (string) Str::uuid(),
        ]);
        $template = $this->other->whatsappTemplates()->create(['name' => 'fee_reminder', 'language' => 'en_US']);
        $this->other->whatsappReminderSetting()->create(['whatsapp_template_id' => $template->id, 'hour' => 9, 'enabled' => true]);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.example']]], 200)]);
        $this->artisan('reminders:send-due')->assertExitCode(0);
        Http::assertSentCount(2);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $ownFee->id, 'status' => 'accepted']);
        $this->assertDatabaseHas('whatsapp_reminders', ['student_fee_id' => $otherFee->id, 'status' => 'accepted']);
        Livewire::actingAs($this->admin)->test(ManageWhatsAppReminders::class)
            ->assertSee('Student One')->assertDontSee('Other tenant member');
    }

    public function test_malformed_allowlist_and_limit_stop_sender(): void
    {
        $this->enableSender();
        $this->schedule();
        $this->fee($this->optedStudent());
        Http::fake();
        config(['services.whatsapp.allowed_templates' => 'fee_reminder:en_US,bad entry']);
        $this->artisan('reminders:send-due')->assertExitCode(1);
        config(['services.whatsapp.allowed_templates' => 'fee_reminder:en_US', 'services.whatsapp.daily_limit' => '0']);
        $this->artisan('reminders:send-due')->assertExitCode(1);
        Http::assertNothingSent();
        $this->assertDatabaseCount('whatsapp_reminders', 0);
    }
}
