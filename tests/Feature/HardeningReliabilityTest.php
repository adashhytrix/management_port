<?php

namespace Tests\Feature;

use App\Livewire\Auth\AcceptStaffInvitation;
use App\Livewire\InstituteAdmin\ManageStaff;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Institute;
use App\Models\OperationalEvent;
use App\Models\Role;
use App\Models\StaffInvitation;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class HardeningReliabilityTest extends TestCase
{
    use RefreshDatabase;

    private Institute $own;

    private Institute $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->own = Institute::create(['name' => 'Own Academy', 'slug' => 'own', 'currency' => 'INR']);
        $this->other = Institute::create(['name' => 'Other Academy', 'slug' => 'other', 'currency' => 'INR']);
        $this->admin = $this->user('institute-admin', $this->own);
    }

    private function user(string $role, Institute $institute): User
    {
        return User::factory()->create([
            'institute_id' => $institute->id,
            'role_id' => Role::where('slug', $role)->firstOrFail()->id,
        ]);
    }

    public function test_tenant_models_are_automatically_scoped_by_organization(): void
    {
        $local = $this->own->students()->create(['name' => 'Local Student']);
        $foreign = $this->other->students()->create(['name' => 'Foreign Student']);

        $this->actingAs($this->admin);
        $this->assertSame([$local->id], Student::query()->pluck('id')->all());
        $this->assertNull(Student::find($foreign->id));
        $this->assertSame($this->own->id, $local->organization_id);
    }

    public function test_role_and_fee_changes_write_tenant_audit_records_and_operational_events(): void
    {
        $staff = $this->user('staff', $this->own);
        $this->actingAs($this->admin);
        $staff->update(['is_active' => false]);
        $structure = $this->own->feeStructures()->create([
            'name' => 'Monthly', 'amount_cents' => 10000, 'currency' => 'INR',
        ]);
        $student = $this->own->students()->create(['name' => 'Audited Student']);
        $fee = $this->own->studentFees()->create([
            'student_id' => $student->id,
            'fee_structure_id' => $structure->id,
            'created_by' => $this->admin->id,
            'fee_name' => 'Monthly',
            'amount_cents' => 10000,
            'currency' => 'INR',
            'due_on' => '2026-12-31',
            'request_token' => (string) str()->uuid(),
        ]);
        $fee->payments()->create([
            'organization_id' => $this->own->id,
            'institute_id' => $this->own->id,
            'created_by' => $this->admin->id,
            'amount_cents' => 2500,
            'paid_on' => '2026-12-22',
            'method' => 'cash',
            'request_token' => (string) str()->uuid(),
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'organization_id' => $this->own->id,
            'event' => 'user.access_changed',
            'entity_type' => User::class,
            'entity_id' => $staff->id,
        ]);
        $this->assertDatabaseHas('audit_logs', [
            'organization_id' => $this->own->id,
            'event' => 'fee_structure.created',
            'entity_type' => FeeStructure::class,
            'entity_id' => $structure->id,
        ]);
        $this->assertDatabaseHas('operational_events', [
            'organization_id' => $this->own->id,
            'event_type' => 'payment.recorded',
            'subject_type' => FeePayment::class,
        ]);
    }

    public function test_single_use_staff_invite_is_revocable_and_offboarding_revokes_sessions(): void
    {
        $component = Livewire::actingAs($this->admin)->test(ManageStaff::class)
            ->set('invite_name', 'Invited Teacher')
            ->set('invite_email', 'teacher@example.test')
            ->call('invite')
            ->assertHasNoErrors();
        $url = $component->get('latestInviteUrl');
        $token = basename(parse_url($url, PHP_URL_PATH));
        $invitation = StaffInvitation::withoutGlobalScopes()->where('email', 'teacher@example.test')->firstOrFail();
        $this->assertTrue($invitation->isOpen());
        $this->assertSame(48, strlen($token));

        Livewire::test(AcceptStaffInvitation::class, ['token' => $token])
            ->set('password', 'a-secure-password')
            ->set('password_confirmation', 'a-secure-password')
            ->call('accept')
            ->assertRedirect(route('staff.dashboard'));
        $teacher = User::withoutGlobalScopes()->where('email', 'teacher@example.test')->firstOrFail();
        $this->assertSame($this->own->id, $teacher->organization_id);
        $this->assertAuthenticatedAs($teacher);
        $this->assertNotNull($invitation->fresh()->accepted_at);
        auth()->logout();
        $this->get(route('staff.invitation.accept', ['token' => $token]))->assertNotFound();

        DB::table('sessions')->insert([
            'id' => 'teacher-session', 'user_id' => $teacher->id, 'ip_address' => '127.0.0.1',
            'user_agent' => 'test', 'payload' => 'x', 'last_activity' => now()->timestamp,
        ]);
        Livewire::actingAs($this->admin)->test(ManageStaff::class)->call('setActive', $teacher->id, false);
        $this->assertDatabaseMissing('sessions', ['id' => 'teacher-session']);
        $this->assertFalse($teacher->fresh()->is_active);
    }

    public function test_operational_webhook_dispatch_is_signed_and_idempotent(): void
    {
        config()->set('services.operational_webhook', [
            'url' => 'https://hooks.example.test/operations',
            'secret' => 'test-secret',
        ]);
        $event = OperationalEvent::withoutGlobalScopes()->create([
            'organization_id' => $this->own->id,
            'event_key' => 'payment.1.recorded',
            'event_type' => 'payment.recorded',
            'subject_type' => FeePayment::class,
            'subject_id' => 1,
            'payload' => ['amount_cents' => 100],
            'available_at' => now(),
        ]);
        Http::fake(['https://hooks.example.test/*' => Http::response('', 204)]);

        $this->artisan('webhooks:dispatch-operational')->assertSuccessful();
        Http::assertSent(function ($request) {
            $body = $request->body();

            return $request->hasHeader('Idempotency-Key', 'payment.1.recorded')
                && $request->hasHeader('X-Event-Signature', hash_hmac('sha256', $body, 'test-secret'));
        });
        $this->assertNotNull($event->fresh()->delivered_at);
        $this->artisan('webhooks:dispatch-operational')->assertSuccessful();
        Http::assertSentCount(1);
    }
}
