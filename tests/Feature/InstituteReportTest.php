<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\FeePayment;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class InstituteReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_report_is_tenant_scoped_and_finances_are_separated_by_currency(): void
    {
        $this->seed(RoleSeeder::class);
        $this->travelTo(Carbon::parse('2028-03-15 12:00:00', 'UTC'));
        $own = Institute::create(['name' => 'First', 'slug' => 'first', 'timezone' => 'UTC']);
        $other = Institute::create(['name' => 'Other', 'slug' => 'other']);
        $admin = User::factory()->create(['role_id' => Role::where('slug', 'institute-admin')->firstOrFail()->id, 'institute_id' => $own->id]);
        $staff = User::factory()->create(['role_id' => Role::where('slug', 'staff')->firstOrFail()->id, 'institute_id' => $own->id]);
        $student = $own->students()->create(['name' => 'Member']);
        $other->students()->create(['name' => 'Other member']);
        foreach (['USD', 'EUR'] as $currency) {
            $structure = $own->feeStructures()->create(['name' => 'Fee', 'currency' => $currency, 'amount_cents' => 10000]);
            $fee = $own->studentFees()->create(['student_id' => $student->id, 'fee_structure_id' => $structure->id,
                'created_by' => $admin->id, 'fee_name' => 'Fee', 'currency' => $currency, 'amount_cents' => 10000,
                'due_on' => '2028-03-01', 'request_token' => (string) Str::uuid()]);
            $payment = new FeePayment(['created_by' => $admin->id, 'amount_cents' => 2500, 'paid_on' => '2028-03-01',
                'method' => 'cash', 'request_token' => (string) Str::uuid()]);
            $payment->institute_id = $own->id;
            $fee->payments()->save($payment);
        }
        $attendance = new Attendance(['student_id' => $student->id, 'attended_on' => '2028-03-01',
            'status' => 'present', 'created_by' => $staff->id, 'updated_by' => $staff->id]);
        $attendance->institute_id = $own->id;
        $attendance->save();
        foreach ([$admin, $staff] as $user) {
            $this->actingAs($user)->get(route('reports.institute'))->assertOk()
                ->assertViewHas('students', 1)->assertViewHas('staff', 1)
                ->assertViewHas('finance', ['EUR' => ['collected' => 2500, 'outstanding' => 7500],
                    'USD' => ['collected' => 2500, 'outstanding' => 7500]])
                ->assertSee('Present: 1')->assertDontSee('Other member');
        }
        $this->actingAs(User::factory()->create(['role_id' => Role::where('slug', 'super-admin')->firstOrFail()->id]))
            ->get(route('reports.institute'))->assertForbidden();
    }

    public function test_voided_records_are_excluded_and_deleted_student_fees_remain(): void
    {
        $this->seed(RoleSeeder::class);
        $own = Institute::create(['name' => 'First', 'slug' => 'first']);
        $admin = User::factory()->create(['role_id' => Role::where('slug', 'institute-admin')->firstOrFail()->id, 'institute_id' => $own->id]);
        $student = $own->students()->create(['name' => 'Deleted']);
        $structure = $own->feeStructures()->create(['name' => 'Fee', 'currency' => 'USD', 'amount_cents' => 10000]);
        $fee = $own->studentFees()->create(['student_id' => $student->id, 'fee_structure_id' => $structure->id,
            'created_by' => $admin->id, 'fee_name' => 'Fee', 'currency' => 'USD', 'amount_cents' => 10000,
            'due_on' => '2028-03-01', 'request_token' => (string) Str::uuid()]);
        foreach ([false, true] as $voided) {
            $payment = new FeePayment(['created_by' => $admin->id, 'amount_cents' => 2500, 'paid_on' => '2028-03-01',
                'method' => 'cash', 'request_token' => (string) Str::uuid()]);
            $payment->institute_id = $own->id;
            if ($voided) {
                $payment->voided_at = now();
            }
            $fee->payments()->save($payment);
        }
        $student->delete();
        $this->actingAs($admin)->get(route('reports.institute'))->assertOk()
            ->assertViewHas('students', 0)
            ->assertViewHas('finance', ['USD' => ['collected' => 2500, 'outstanding' => 7500]]);
        $fee->forceFill(['voided_at' => now()])->save();
        $this->actingAs($admin->fresh())->get(route('reports.institute'))->assertOk()->assertViewHas('finance', []);
    }
}
