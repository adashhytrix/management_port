<?php

namespace Tests\Feature;

use App\Livewire\InstituteAdmin\ManageFees;
use App\Livewire\InstituteAdmin\ManageFeeStructures;
use App\Models\FeePayment;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class FeeManagementTest extends TestCase
{
    use RefreshDatabase;

    private Institute $own;

    private Institute $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->own = Institute::create(['name' => 'First', 'slug' => 'first', 'currency' => 'USD', 'timezone' => 'UTC']);
        $this->other = Institute::create(['name' => 'Other', 'slug' => 'other', 'currency' => 'EUR']);
        $this->admin = $this->user('institute-admin', $this->own);
        $this->travelTo(Carbon::parse('2027-01-10 12:00:00', 'UTC'));
    }

    private function user(string $role, ?Institute $institute): User
    {
        return User::factory()->create(['role_id' => Role::where('slug', $role)->firstOrFail()->id, 'institute_id' => $institute?->id]);
    }

    private function structure(int $cents = 10003)
    {
        return $this->own->feeStructures()->create(['name' => 'Tuition', 'amount_cents' => $cents, 'currency' => 'USD']);
    }

    private function assignedFee($student, $structure, string $due = '2027-01-10')
    {
        Livewire::actingAs($this->admin->fresh())->test(ManageFees::class)
            ->set('student_id', (string) $student->id)->set('fee_structure_id', (string) $structure->id)
            ->set('due_on', $due)->call('assign')->assertHasNoErrors();

        return $this->own->studentFees()->latest('id')->firstOrFail();
    }

    public function test_structures_validate_snapshot_and_restrict_deletion(): void
    {
        Livewire::actingAs($this->admin)->test(ManageFeeStructures::class)->call('create')
            ->set('name', 'Tuition')->set('amount', '0')->call('save')->assertHasErrors(['amount']);
        Livewire::actingAs($this->admin)->test(ManageFeeStructures::class)->call('create')
            ->set('name', 'Tuition')->set('amount', '100.03')->call('save')->assertHasNoErrors();
        $structure = $this->own->feeStructures()->firstOrFail();
        $this->assertSame(10003, $structure->amount_cents);
        $student = $this->own->students()->create(['name' => 'Student']);
        $fee = $this->assignedFee($student, $structure);
        $this->own->update(['currency' => 'EUR']);
        Livewire::actingAs($this->admin->fresh())->test(ManageFeeStructures::class)->call('edit', $structure->id)
            ->set('name', 'New tuition')->set('amount', '123.45')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('student_fees', ['id' => $fee->id, 'fee_name' => 'Tuition', 'amount_cents' => 10003, 'currency' => 'USD']);
        $this->assertSame('USD', $structure->fresh()->currency);
        Livewire::actingAs($this->admin->fresh())->test(ManageFeeStructures::class)->call('delete', $structure->id)
            ->assertSee('cannot be deleted');
        $this->assertDatabaseHas('fee_structures', ['id' => $structure->id]);
    }

    public function test_amount_limits_and_intentional_repeat_assignments(): void
    {
        Livewire::actingAs($this->admin)->test(ManageFeeStructures::class)->call('create')
            ->set('name', 'Fee')->set('amount', '0.001')->call('save')->assertHasErrors(['amount']);
        Livewire::actingAs($this->admin)->test(ManageFeeStructures::class)->call('create')
            ->set('name', 'Maximum')->set('amount', '9999999999.99')->call('save')->assertHasNoErrors();
        $structure = $this->own->feeStructures()->firstOrFail();
        $this->assertSame(999999999999, $structure->amount_cents);
        $student = $this->own->students()->create(['name' => 'Member']);
        $this->assignedFee($student, $structure);
        $this->assignedFee($student, $structure);
        $this->assertSame(2, $this->own->studentFees()->count());
    }

    public function test_partial_payments_balances_and_reasoned_voids(): void
    {
        $student = $this->own->students()->create(['name' => 'Student']);
        $fee = $this->assignedFee($student, $this->structure());
        $component = Livewire::actingAs($this->admin->fresh())->test(ManageFees::class)->call('selectFee', $fee->id);
        $component->set('payment_amount', '0.01')->set('paid_on', '2027-01-10')->set('method', 'cash')
            ->call('recordPayment')->assertHasNoErrors()->assertSee('100.02');
        $first = FeePayment::firstOrFail();
        $component->set('payment_amount', '0.02')->set('paid_on', '2027-01-09')->set('method', 'bank_transfer')
            ->set('reference', 'TR-1')->call('recordPayment')->assertHasNoErrors()->assertSee('100.00');
        $component->set('payment_amount', '100.01')->set('paid_on', '2027-01-10')->call('recordPayment')
            ->assertHasErrors(['payment_amount']);
        $this->assertSame(2, FeePayment::count());
        $component->call('startVoidFee', $fee->id)->set('fee_void_reason', 'Wrong charge')->call('voidFee')
            ->assertHasErrors(['fee_void_reason']);
        $component->call('startVoidPayment', $first->id)->set('payment_void_reason', 'Entry error')
            ->call('voidPayment')->assertHasNoErrors()->assertSee('100.01')->assertSee('Entry error');
        $this->assertSame($this->admin->id, $first->fresh()->voided_by);
        $component->set('payment_amount', '100.01')->set('paid_on', '2027-01-10')
            ->call('recordPayment')->assertHasNoErrors()->assertSee('Paid');
        $component->set('filter', 'paid')->assertSee('Tuition');
        foreach (FeePayment::whereNull('voided_at')->get() as $payment) {
            $component->call('startVoidPayment', $payment->id)->set('payment_void_reason', 'Recorded in error')
                ->call('voidPayment')->assertHasNoErrors();
        }
        $component->call('startVoidFee', $fee->id)->set('fee_void_reason', '  ')->call('voidFee')->assertHasErrors(['fee_void_reason']);
        $component->set('fee_void_reason', 'Duplicate fee')->call('voidFee')->assertHasNoErrors();
        $fee->refresh();
        $this->assertNotNull($fee->voided_at);
        $this->assertSame($this->admin->id, $fee->voided_by);
        $this->assertSame('Duplicate fee', $fee->void_reason);
        $this->assertSame(3, FeePayment::count());
        $component->set('filter', 'void')->assertSee('Voided')->assertSee('Duplicate fee');
        $component->set('payment_amount', '1.00')->set('paid_on', '2027-01-10')->call('recordPayment')
            ->assertHasErrors(['payment_amount']);
    }

    public function test_due_filters_use_institute_timezone_and_ignore_voided_payments(): void
    {
        $this->travelTo(Carbon::parse('2027-01-02 07:30:00', 'UTC'));
        $this->own->update(['timezone' => 'America/Los_Angeles']);
        $student = $this->own->students()->create(['name' => 'Member']);
        $structure = $this->structure(100);
        $overdue = $this->assignedFee($student, $structure, '2026-12-31');
        $this->assignedFee($student, $structure, '2027-01-01');
        $this->assignedFee($student, $structure, '2027-01-02');
        Livewire::actingAs($this->admin->fresh())->test(ManageFees::class)
            ->assertSee('Overdue')->assertSee('Due today')->assertSee('Upcoming')
            ->set('filter', 'overdue')->assertSee('2026-12-31')->assertDontSee('2027-01-02')
            ->set('filter', 'outstanding')->assertSee('2026-12-31')->assertSee('2027-01-02');
        $component = Livewire::actingAs($this->admin->fresh())->test(ManageFees::class)->call('selectFee', $overdue->id);
        $component->set('payment_amount', '1.00')->set('paid_on', '2027-01-01')->call('recordPayment')->assertHasNoErrors();
        $component->set('filter', 'overdue')->assertDontSee('2026-12-31');
        $payment = FeePayment::firstOrFail();
        $component->call('startVoidPayment', $payment->id)->set('payment_void_reason', 'Incorrect entry')->call('voidPayment')
            ->assertHasNoErrors()->assertSee('2026-12-31');
    }

    public function test_pending_fees_link_filters_out_paid_fees(): void
    {
        $student = $this->own->students()->create(['name' => 'Member']);
        $structure = $this->structure(100);
        $pending = $this->assignedFee($student, $structure);
        $pending->update(['fee_name' => 'Pending tuition']);
        $paid = $this->assignedFee($student, $structure);
        $paid->update(['fee_name' => 'Paid tuition']);

        Livewire::actingAs($this->admin)->test(ManageFees::class)->call('selectFee', $paid->id)
            ->set('payment_amount', '1.00')->set('paid_on', '2027-01-10')->call('recordPayment')->assertHasNoErrors();

        $this->actingAs($this->admin)->get(route('institute-admin.fees', ['filter' => 'outstanding']))
            ->assertOk()->assertSee('Pending tuition')->assertDontSee('Paid tuition')
            ->assertSee('id="fee-balances"', false);
        $this->get(route('institute-admin.fees', ['filter' => 'invalid']))->assertUnprocessable();
    }

    public function test_invalid_inputs_missing_currency_and_cross_tenant_access(): void
    {
        $this->own->update(['currency' => null]);
        Livewire::actingAs($this->admin->fresh())->test(ManageFeeStructures::class)->call('create')
            ->set('name', 'Fee')->set('amount', '1.00')->call('save')->assertHasErrors(['amount']);
        $otherStructure = $this->other->feeStructures()->create(['name' => 'Other fee', 'amount_cents' => 100, 'currency' => 'EUR']);
        $otherStudent = $this->other->students()->create(['name' => 'Other student']);
        $ownStudent = $this->own->students()->create(['name' => 'Own student']);
        $ownStructure = $this->structure();
        $otherFee = $this->other->studentFees()->create([
            'student_id' => $otherStudent->id, 'fee_structure_id' => $otherStructure->id, 'created_by' => $this->admin->id,
            'fee_name' => 'Other fee', 'amount_cents' => 100, 'currency' => 'EUR', 'due_on' => '2027-01-01',
            'request_token' => (string) Str::uuid(),
        ]);
        Livewire::actingAs($this->admin->fresh())->test(ManageFees::class)->assertDontSee('Other fee')
            ->set('student_id', (string) $otherStudent->id)->set('fee_structure_id', (string) $ownStructure->id)
            ->set('due_on', '2027-01-01')->call('assign')->assertHasErrors(['student_id']);
        Livewire::actingAs($this->admin->fresh())->test(ManageFees::class)
            ->set('student_id', (string) $ownStudent->id)->set('fee_structure_id', (string) $otherStructure->id)
            ->set('due_on', '2027-01-01')->call('assign')->assertHasErrors(['fee_structure_id']);
        foreach ([[ManageFees::class, 'selectFee', $otherFee->id], [ManageFeeStructures::class, 'edit', $otherStructure->id]] as [$class, $method, $id]) {
            try {
                Livewire::actingAs($this->admin->fresh())->test($class)->call($method, $id);
                $this->fail('Cross-tenant record was accessible.');
            } catch (ModelNotFoundException $exception) {
                $this->assertNotEmpty($exception->getModel());
            }
        }
        $fee = $this->assignedFee($ownStudent, $ownStructure);
        $otherPayment = new FeePayment([
            'created_by' => $this->admin->id, 'amount_cents' => 100, 'paid_on' => '2027-01-01',
            'method' => 'cash', 'request_token' => (string) Str::uuid(),
        ]);
        $otherPayment->institute_id = $this->other->id;
        $otherFee->payments()->save($otherPayment);
        try {
            Livewire::actingAs($this->admin->fresh())->test(ManageFees::class)->call('selectFee', $fee->id)
                ->call('startVoidPayment', $otherPayment->id);
            $this->fail('Cross-tenant payment was accessible.');
        } catch (ModelNotFoundException $exception) {
            $this->assertSame(FeePayment::class, $exception->getModel());
        }
        Livewire::actingAs($this->admin->fresh())->test(ManageFees::class)->call('selectFee', $fee->id)
            ->set('payment_amount', '1.001')->set('paid_on', '2027-01-11')->set('method', 'invalid')
            ->call('recordPayment')->assertHasErrors(['payment_amount', 'paid_on', 'method']);
        $this->assertDatabaseCount('fee_payments', 1);
        $ownStudent->delete();
        Livewire::actingAs($this->admin->fresh())->test(ManageFees::class)
            ->set('student_id', (string) $ownStudent->id)->set('fee_structure_id', (string) $ownStructure->id)
            ->set('due_on', '2027-01-10')->call('assign')->assertHasErrors(['student_id']);
    }

    public function test_roles_and_real_livewire_deactivation(): void
    {
        foreach ([$this->user('staff', $this->own), $this->user('super-admin', null)] as $user) {
            Livewire::actingAs($user)->test(ManageFees::class)->assertForbidden();
            Livewire::actingAs($user)->test(ManageFeeStructures::class)->assertForbidden();
            $this->withMiddleware()->withExceptionHandling();
            $this->actingAs($user)->get(route('institute-admin.fees'))->assertForbidden();
            $this->actingAs($user)->get(route('institute-admin.fee-structures'))->assertForbidden();
        }
        $this->withMiddleware()->withExceptionHandling();
        $response = $this->actingAs($this->admin)->get(route('institute-admin.fees'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $this->own->update(['is_active' => false]);
        $this->actingAs($this->admin->fresh())->withHeader('X-Livewire', 'true')->postJson('/livewire/update', [
            'components' => [['snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5), 'updates' => (object) [], 'calls' => []]],
        ])->assertForbidden();
    }

    public function test_replayed_livewire_requests_do_not_duplicate_assignments_or_payments(): void
    {
        $student = $this->own->students()->create(['name' => 'Student']);
        $structure = $this->structure();
        $response = $this->actingAs($this->admin)->get(route('institute-admin.fees'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $snapshot = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);
        $assignment = ['components' => [[
            'snapshot' => $snapshot,
            'updates' => ['student_id' => (string) $student->id, 'fee_structure_id' => (string) $structure->id, 'due_on' => '2027-01-10'],
            'calls' => [['method' => 'assign', 'params' => []]],
        ]]];
        $this->withHeader('X-Livewire', 'true')->postJson('/livewire/update', $assignment)->assertOk();
        $this->withHeader('X-Livewire', 'true')->postJson('/livewire/update', $assignment)->assertOk();
        $this->assertDatabaseCount('student_fees', 1);
        $fee = $this->own->studentFees()->firstOrFail();
        $select = $this->withHeader('X-Livewire', 'true')->postJson('/livewire/update', ['components' => [[
            'snapshot' => $snapshot, 'updates' => (object) [], 'calls' => [['method' => 'selectFee', 'params' => [$fee->id]]],
        ]]])->assertOk();
        $payment = ['components' => [[
            'snapshot' => $select->json('components.0.snapshot'),
            'updates' => ['payment_amount' => '10.00', 'paid_on' => '2027-01-10'],
            'calls' => [['method' => 'recordPayment', 'params' => []]],
        ]]];
        $this->withHeader('X-Livewire', 'true')->postJson('/livewire/update', $payment)->assertOk();
        $this->withHeader('X-Livewire', 'true')->postJson('/livewire/update', $payment)->assertOk();
        $payment['components'][0]['updates']['payment_amount'] = '9.00';
        $this->withHeader('X-Livewire', 'true')->postJson('/livewire/update', $payment)->assertOk()->assertSee('already used');
        $this->assertDatabaseCount('fee_payments', 1);
    }

    public function test_fee_structure_currency_can_be_set_inline(): void
    {
        $this->own->update(['currency' => null]);
        Livewire::actingAs($this->admin)->test(ManageFeeStructures::class)
            ->set('newCurrency', 'inr')
            ->call('saveCurrency')
            ->assertHasNoErrors()
            ->assertSee('Institute currency set to INR.');
        $this->assertSame('INR', $this->own->fresh()->currency);
    }
}
