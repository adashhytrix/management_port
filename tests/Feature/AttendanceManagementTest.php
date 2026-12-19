<?php

namespace Tests\Feature;

use App\Livewire\Attendance\DailyAttendance;
use App\Livewire\Attendance\MonthlyAttendanceReport;
use App\Models\Attendance;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class AttendanceManagementTest extends TestCase
{
    use RefreshDatabase;

    private Institute $own;

    private Institute $other;

    private User $admin;

    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->own = Institute::create(['name' => 'First', 'slug' => 'first', 'timezone' => 'UTC']);
        $this->other = Institute::create(['name' => 'Second', 'slug' => 'second']);
        $this->admin = $this->user('institute-admin', $this->own);
        $this->staff = $this->user('staff', $this->own);
        $this->travelTo(Carbon::parse('2028-03-01 12:00:00', 'UTC'));
    }

    private function user(string $role, ?Institute $institute): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->firstOrFail()->id,
            'institute_id' => $institute?->id,
        ]);
    }

    private function record($institute, $student, string $date, string $status): Attendance
    {
        return $institute->attendances()->create([
            'student_id' => $student->id, 'attended_on' => $date, 'status' => $status,
            'created_by' => $this->admin->id, 'updated_by' => $this->admin->id,
        ]);
    }

    public function test_staff_and_admin_mark_and_correct_without_assuming_absence(): void
    {
        $first = $this->own->students()->create(['name' => 'Alex']);
        $second = $this->own->students()->create(['name' => 'Blair']);
        $unmarked = $this->own->students()->create(['name' => 'Casey']);
        Livewire::actingAs($this->staff)->test(DailyAttendance::class)
            ->set('marks.s'.$first->id, 'present')->set('marks.s'.$second->id, 'leave')
            ->call('save')->assertHasNoErrors()->assertDispatched('attendance-saved')->assertSee('Attendance saved.');
        $this->assertDatabaseHas('attendances', ['institute_id' => $this->own->id, 'student_id' => $first->id, 'status' => 'present', 'created_by' => $this->staff->id]);
        $this->assertDatabaseMissing('attendances', ['student_id' => $unmarked->id]);
        Livewire::actingAs($this->admin)->test(DailyAttendance::class)
            ->assertSet('marks.s'.$first->id, 'present')->set('marks.s'.$first->id, 'absent')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('attendances', ['student_id' => $first->id, 'status' => 'absent', 'created_by' => $this->staff->id, 'updated_by' => $this->admin->id]);
        $this->assertDatabaseCount('attendances', 2);
        Livewire::actingAs($this->admin)->test(DailyAttendance::class)
            ->set('marks.s'.$first->id, '')->call('save')->assertHasErrors(['attendance']);
        $this->assertDatabaseHas('attendances', ['student_id' => $first->id, 'status' => 'absent']);
    }

    public function test_bulk_marks_only_the_current_page_and_search_is_scoped(): void
    {
        for ($i = 1; $i <= 26; $i++) {
            $this->own->students()->create(['name' => sprintf('Student %02d', $i)]);
        }
        $this->other->students()->create(['name' => 'Other secret']);
        $component = Livewire::actingAs($this->staff)->test(DailyAttendance::class)
            ->assertSee('Student 01')->assertDontSee('Student 26')->assertDontSee('Other secret')
            ->call('markAll', 'present')->call('save')->assertHasNoErrors();
        $this->assertSame(25, Attendance::where('status', 'present')->count());
        $component->call('nextPage')->assertSee('Student 26')->call('markAll', 'leave')->call('save')->assertHasNoErrors();
        $this->assertDatabaseCount('attendances', 26);
        $this->assertSame(1, Attendance::where('status', 'leave')->count());
        $component->set('search', 'Student 01')->call('loadRoster')->assertSee('Student 01')->assertDontSee('Student 02');
        $component->set('search', '%')->call('loadRoster')->assertSee('No matching active students');
    }

    public function test_dates_use_institute_timezone_and_future_dates_are_rejected(): void
    {
        $this->own->update(['timezone' => 'America/Los_Angeles']);
        $this->travelTo(Carbon::parse('2028-03-01 07:30:00', 'UTC'));
        $student = $this->own->students()->create(['name' => 'Member']);
        $component = Livewire::actingAs($this->admin->fresh())->test(DailyAttendance::class)
            ->assertSet('date', '2028-02-29')->set('date', '2028-03-01')->call('loadRoster')->assertHasErrors(['date']);
        $component->set('date', '2028-02-28')->call('loadRoster')->assertHasNoErrors()
            ->set('marks.s'.$student->id, 'present')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('attendances', ['student_id' => $student->id, 'attended_on' => '2028-02-28 00:00:00']);
        Livewire::actingAs($this->staff->fresh())->test(MonthlyAttendanceReport::class)->assertSet('reportMonth', '2028-02');
    }

    public function test_stale_bulk_edits_conflict_instead_of_overwriting_another_user(): void
    {
        $student = $this->own->students()->create(['name' => 'Member']);
        $this->record($this->own, $student, '2028-03-01', 'present');
        $first = Livewire::actingAs($this->admin)->test(DailyAttendance::class)->call('markAll', 'present');
        Livewire::actingAs($this->staff)->test(DailyAttendance::class)->set('marks.s'.$student->id, 'absent')->call('save')->assertHasNoErrors();
        $this->actingAs($this->admin);
        $first->call('save')->assertHasErrors(['attendance']);
        $this->assertDatabaseHas('attendances', ['student_id' => $student->id, 'status' => 'absent', 'updated_by' => $this->staff->id]);
    }

    public function test_invalid_cross_tenant_and_deleted_roster_entries_cannot_be_saved(): void
    {
        $first = $this->own->students()->create(['name' => 'First']);
        $second = $this->own->students()->create(['name' => 'Second']);
        $other = $this->other->students()->create(['name' => 'Other secret']);
        Livewire::actingAs($this->staff)->test(DailyAttendance::class)
            ->set('marks.s'.$other->id, 'present')->call('save')->assertHasErrors(['attendance']);
        Livewire::actingAs($this->staff)->test(DailyAttendance::class)
            ->set('marks.s'.$first->id, 'invalid')->call('save')->assertHasErrors(['attendance']);
        $component = Livewire::actingAs($this->staff)->test(DailyAttendance::class)
            ->set('marks.s'.$first->id, 'present')->set('marks.s'.$second->id, 'absent');
        $second->delete();
        $component->call('save')->assertHasErrors(['attendance']);
        $this->assertDatabaseCount('attendances', 0);
    }

    public function test_monthly_report_counts_recorded_days_and_includes_deleted_students_with_history(): void
    {
        $student = $this->own->students()->create(['name' => 'Alex']);
        $deleted = $this->own->students()->create(['name' => 'Deleted Student']);
        $empty = $this->own->students()->create(['name' => 'Unmarked Student']);
        $outsider = $this->other->students()->create(['name' => 'Other secret']);
        $this->record($this->own, $student, '2028-02-01', 'present');
        $this->record($this->own, $student, '2028-02-02', 'absent');
        $this->record($this->own, $student, '2028-02-29', 'leave');
        $this->record($this->own, $student, '2028-03-01', 'present');
        $this->record($this->own, $deleted, '2028-02-10', 'present');
        $this->record($this->other, $outsider, '2028-02-10', 'present');
        $deleted->delete();
        $report = Livewire::actingAs($this->staff)->test(MonthlyAttendanceReport::class)
            ->set('month', '2028-02')->call('loadReport')->assertHasNoErrors()
            ->assertSee('Deleted Student')->assertSee('Deleted')->assertDontSee('Other secret');
        $rows = $report->viewData('students')->keyBy('id');
        $this->assertSame(1, $rows[$student->id]->present_count);
        $this->assertSame(1, $rows[$student->id]->absent_count);
        $this->assertSame(1, $rows[$student->id]->leave_count);
        $this->assertSame(1, $rows[$deleted->id]->present_count);
        $this->assertSame(0, $rows[$empty->id]->absent_count);
    }

    public function test_report_refreshes_after_attendance_is_saved(): void
    {
        $student = $this->own->students()->create(['name' => 'Member']);
        $report = Livewire::actingAs($this->staff)->test(MonthlyAttendanceReport::class);
        $this->assertSame(0, $report->viewData('students')->first()->present_count);
        $this->record($this->own, $student, '2028-03-01', 'present');
        $report->dispatch('attendance-saved');
        $this->assertSame(1, $report->viewData('students')->first()->present_count);
    }

    public function test_routes_roles_and_persistent_access_checks(): void
    {
        $this->actingAs($this->staff)->get(route('staff.attendance'))->assertOk();
        $this->actingAs($this->admin)->get(route('institute-admin.attendance'))->assertOk();
        $this->actingAs($this->staff)->get(route('institute-admin.attendance'))->assertForbidden();
        $super = $this->user('super-admin', null);
        Livewire::actingAs($super)->test(DailyAttendance::class)->assertForbidden();
        Livewire::actingAs($super)->test(MonthlyAttendanceReport::class)->assertForbidden();
        $this->withMiddleware()->withExceptionHandling();
        $response = $this->actingAs($this->staff)->get(route('staff.attendance'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $this->own->update(['is_active' => false]);
        $this->actingAs($this->staff->fresh())->withHeader('X-Livewire', 'true')->postJson('/livewire/update', [
            'components' => [['snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5), 'updates' => (object) [], 'calls' => []]],
        ])->assertForbidden();
    }

    public function test_staff_can_save_through_real_livewire_endpoint(): void
    {
        $student = $this->own->students()->create(['name' => 'Member']);
        $response = $this->actingAs($this->staff)->get(route('staff.attendance'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $this->withHeader('X-Livewire', 'true')->postJson('/livewire/update', [
            'components' => [[
                'snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5),
                'updates' => ['marks.s'.$student->id => 'present'],
                'calls' => [['method' => 'save', 'params' => []]],
            ]],
        ])->assertOk();
        $this->assertDatabaseHas('attendances', ['student_id' => $student->id, 'status' => 'present', 'created_by' => $this->staff->id]);
    }
}
