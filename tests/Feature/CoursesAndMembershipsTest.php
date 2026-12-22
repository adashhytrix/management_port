<?php

namespace Tests\Feature;

use App\Livewire\InstituteAdmin\ManageBatches;
use App\Livewire\InstituteAdmin\ManageCourses;
use App\Livewire\InstituteAdmin\ManageMembershipPlans;
use App\Livewire\InstituteAdmin\ManageMemberships;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CoursesAndMembershipsTest extends TestCase
{
    use RefreshDatabase;

    private Institute $own;

    private Institute $other;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->own = Institute::create(['name' => 'First', 'slug' => 'first', 'currency' => 'USD']);
        $this->other = Institute::create(['name' => 'Second', 'slug' => 'second', 'currency' => 'EUR']);
        $this->admin = $this->user('institute-admin', $this->own);
    }

    private function user(string $role, ?Institute $institute): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->firstOrFail()->id,
            'institute_id' => $institute?->id,
        ]);
    }

    public function test_courses_and_batches_can_be_managed_and_references_prevent_deletion(): void
    {
        Livewire::actingAs($this->admin)->test(ManageCourses::class)->call('create')
            ->set('name', 'Science')->set('description', 'Foundations')->call('save')->assertHasNoErrors();
        $course = $this->own->courses()->firstOrFail();
        Livewire::actingAs($this->admin)->test(ManageCourses::class)->call('edit', $course->id)
            ->set('name', 'Science updated')->call('save')->assertHasNoErrors();
        Livewire::actingAs($this->admin)->test(ManageBatches::class)->call('create')
            ->set('name', 'Morning')->set('course_id', (string) $course->id)
            ->set('schedule', 'Mondays')->set('starts_on', '2027-01-01')->set('ends_on', '2027-02-01')
            ->call('save')->assertHasNoErrors();
        $batch = $this->own->batches()->firstOrFail();
        $this->assertSame($course->id, $batch->course_id);
        Livewire::actingAs($this->admin)->test(ManageCourses::class)->call('delete', $course->id)
            ->assertSee('Remove this course');
        $this->assertDatabaseHas('courses', ['id' => $course->id, 'name' => 'Science updated']);
        Livewire::actingAs($this->admin)->test(ManageBatches::class)->call('edit', $batch->id)
            ->set('name', 'Evening')->set('starts_on', '')->set('ends_on', '2027-03-01')
            ->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('batches', ['id' => $batch->id, 'name' => 'Evening', 'starts_on' => null, 'ends_on' => '2027-03-01 00:00:00']);
        Livewire::actingAs($this->admin)->test(ManageBatches::class)->call('delete', $batch->id)->assertHasNoErrors();
        Livewire::actingAs($this->admin)->test(ManageCourses::class)->call('delete', $course->id)->assertHasNoErrors();
        $this->assertDatabaseMissing('courses', ['id' => $course->id]);
    }

    public function test_batch_assignment_duplicate_removal_and_deleted_student(): void
    {
        $course = $this->own->courses()->create(['name' => 'Course']);
        $batch = $this->own->batches()->create(['name' => 'Batch', 'course_id' => $course->id]);
        $student = $this->own->students()->create(['name' => 'Student']);
        $component = Livewire::actingAs($this->admin)->test(ManageBatches::class)->call('selectBatch', $batch->id)
            ->set('student_id', (string) $student->id)->call('assign')->assertHasNoErrors()->assertSee('Student');
        $this->assertDatabaseHas('batch_student', ['institute_id' => $this->own->id, 'batch_id' => $batch->id, 'student_id' => $student->id]);
        $component->set('student_id', (string) $student->id)->call('assign')->assertHasErrors(['student_id']);
        $component->call('delete', $batch->id)->assertSee('Remove all student assignments');
        $student->delete();
        $component->call('selectBatch', $batch->id)->assertSee('Deleted')->call('unassign', $student->id);
        $this->assertDatabaseMissing('batch_student', ['batch_id' => $batch->id, 'student_id' => $student->id]);
        $component->call('delete', $batch->id);
        $this->assertDatabaseMissing('batches', ['id' => $batch->id]);
    }

    public function test_membership_snapshot_dates_overlap_and_plan_deletion(): void
    {
        $student = $this->own->students()->create(['name' => 'Member']);
        Livewire::actingAs($this->admin)->test(ManageMembershipPlans::class)->call('create')
            ->assertSee('30 days')
            ->assertSee('Monthly')
            ->assertSee('90 days')
            ->assertSee('Quarterly')
            ->assertSee('365 days')
            ->assertSee('Yearly')
            ->set('name', 'Monthly')->set('duration_days', '30')->set('price', '29.99')
            ->call('save')->assertHasNoErrors();
        $plan = $this->own->membershipPlans()->firstOrFail();
        $component = Livewire::actingAs($this->admin)->test(ManageMemberships::class);
        $component->set('student_id', (string) $student->id)->set('membership_plan_id', (string) $plan->id)
            ->set('starts_on', '2027-01-01')->call('assign')->assertHasNoErrors();
        $membership = $this->own->memberships()->firstOrFail();
        $this->assertSame('2027-01-30', $membership->ends_on->format('Y-m-d'));
        $this->assertSame('29.99', $membership->price);
        $component->set('student_id', (string) $student->id)->set('membership_plan_id', (string) $plan->id)
            ->set('starts_on', '2027-01-30')->call('assign')->assertHasErrors(['starts_on']);
        $component->set('starts_on', '2027-01-31')->call('assign')->assertHasNoErrors();
        $this->assertSame(2, $this->own->memberships()->count());
        Livewire::actingAs($this->admin)->test(ManageMembershipPlans::class)->call('edit', $plan->id)
            ->set('name', 'Changed')->set('duration_days', '10')->set('price', '50.00')->call('save')->assertHasNoErrors();
        $this->assertDatabaseHas('memberships', ['id' => $membership->id, 'plan_name' => 'Monthly', 'duration_days' => 30, 'price' => '29.99', 'currency' => 'USD']);
        Livewire::actingAs($this->admin)->test(ManageMembershipPlans::class)->call('delete', $plan->id)->assertSee('Remove this plan');
        $student->delete();
        Livewire::actingAs($this->admin)->test(ManageMemberships::class)->assertSee('Deleted');
        foreach ($this->own->memberships as $record) {
            Livewire::actingAs($this->admin)->test(ManageMemberships::class)->call('delete', $record->id);
        }
        Livewire::actingAs($this->admin)->test(ManageMembershipPlans::class)->call('delete', $plan->id);
        $this->assertDatabaseMissing('membership_plans', ['id' => $plan->id]);
    }

    public function test_validation_and_currency_rules(): void
    {
        $this->own->update(['currency' => null]);
        Livewire::actingAs($this->admin->fresh())->test(ManageMembershipPlans::class)->call('create')
            ->set('name', 'Plan')->set('duration_days', '30')->set('price', '1.00')
            ->call('save')->assertHasErrors(['price']);
        $this->assertDatabaseCount('membership_plans', 0);
        Livewire::actingAs($this->admin->fresh())->test(ManageMembershipPlans::class)->call('create')
            ->set('name', 'Plan')->set('duration_days', '0')->set('price', '-10')->call('save')
            ->assertHasErrors(['duration_days', 'price']);
        $course = $this->own->courses()->create(['name' => 'Course']);
        Livewire::actingAs($this->admin->fresh())->test(ManageBatches::class)->call('create')
            ->set('name', 'Invalid')->set('course_id', (string) $course->id)
            ->set('starts_on', '2027-02-01')->set('ends_on', '2027-01-01')->call('save')
            ->assertHasErrors(['ends_on']);
    }

    public function test_single_day_memberships_and_currency_are_preserved(): void
    {
        $student = $this->own->students()->create(['name' => 'Member']);
        $plan = $this->own->membershipPlans()->create(['name' => 'Day pass', 'duration_days' => 1, 'price' => '0.00', 'currency' => 'USD']);
        $this->own->update(['currency' => 'EUR']);
        Livewire::actingAs($this->admin->fresh())->test(ManageMembershipPlans::class)->call('edit', $plan->id)
            ->set('price', '5')->call('save')->assertHasNoErrors();
        $this->assertSame('USD', $plan->fresh()->currency);
        $component = Livewire::actingAs($this->admin->fresh())->test(ManageMemberships::class);
        $component->set('student_id', (string) $student->id)->set('membership_plan_id', (string) $plan->id)
            ->set('starts_on', '2027-02-01')->call('assign')->assertHasNoErrors();
        $membership = $this->own->memberships()->firstOrFail();
        $this->assertSame('2027-02-01', $membership->ends_on->format('Y-m-d'));
        $this->assertSame('USD', $membership->currency);
        $component->set('student_id', (string) $student->id)->set('membership_plan_id', (string) $plan->id)
            ->set('starts_on', '2027-02-01')->call('assign')->assertHasErrors(['starts_on']);
    }

    public function test_cross_tenant_records_and_other_roles_are_denied(): void
    {
        $course = $this->other->courses()->create(['name' => 'Secret course']);
        $batch = $this->other->batches()->create(['name' => 'Secret batch', 'course_id' => $course->id]);
        $student = $this->other->students()->create(['name' => 'Secret student']);
        $plan = $this->other->membershipPlans()->create(['name' => 'Secret plan', 'duration_days' => 30, 'price' => '10.00', 'currency' => 'EUR']);
        $membership = $this->other->memberships()->create([
            'student_id' => $student->id, 'membership_plan_id' => $plan->id, 'plan_name' => $plan->name,
            'duration_days' => 30, 'price' => '10.00', 'currency' => 'EUR', 'starts_on' => '2027-01-01', 'ends_on' => '2027-01-30',
        ]);
        foreach ([[ManageCourses::class, 'edit', $course->id], [ManageBatches::class, 'selectBatch', $batch->id], [ManageMembershipPlans::class, 'delete', $plan->id], [ManageMemberships::class, 'delete', $membership->id]] as [$class, $action, $id]) {
            try {
                Livewire::actingAs($this->admin)->test($class)->assertDontSee('Secret')->call($action, $id);
                $this->fail('Cross-tenant record was accessible.');
            } catch (ModelNotFoundException $exception) {
                $this->assertNotEmpty($exception->getModel());
            }
        }
        Livewire::actingAs($this->admin)->test(ManageBatches::class)->call('create')
            ->set('name', 'Invalid')->set('course_id', (string) $course->id)->call('save')->assertHasErrors(['course_id']);
        $ownCourse = $this->own->courses()->create(['name' => 'Own course']);
        $ownBatch = $this->own->batches()->create(['name' => 'Own batch', 'course_id' => $ownCourse->id]);
        $ownStudent = $this->own->students()->create(['name' => 'Own student']);
        $ownPlan = $this->own->membershipPlans()->create(['name' => 'Own plan', 'duration_days' => 1, 'price' => '1.00', 'currency' => 'USD']);
        Livewire::actingAs($this->admin)->test(ManageBatches::class)->call('selectBatch', $ownBatch->id)
            ->set('student_id', (string) $student->id)->call('assign')->assertHasErrors(['student_id']);
        Livewire::actingAs($this->admin)->test(ManageMemberships::class)
            ->set('student_id', (string) $student->id)->set('membership_plan_id', (string) $ownPlan->id)
            ->set('starts_on', '2027-01-01')->call('assign')->assertHasErrors(['student_id']);
        Livewire::actingAs($this->admin)->test(ManageMemberships::class)
            ->set('student_id', (string) $ownStudent->id)->set('membership_plan_id', (string) $plan->id)
            ->set('starts_on', '2027-01-01')->call('assign')->assertHasErrors(['membership_plan_id']);
        $this->assertDatabaseCount('batch_student', 0);
        $this->assertDatabaseCount('memberships', 1);
        foreach ([$this->user('staff', $this->own), $this->user('super-admin', null)] as $user) {
            foreach ([ManageCourses::class, ManageBatches::class, ManageMembershipPlans::class, ManageMemberships::class] as $class) {
                Livewire::actingAs($user)->test($class)->assertForbidden();
            }
            $this->withMiddleware()->withExceptionHandling();
            foreach (['courses', 'batches', 'membership-plans', 'memberships'] as $route) {
                $this->actingAs($user)->get(route('institute-admin.'.$route))->assertForbidden();
            }
        }
    }

    public function test_admin_routes_and_livewire_update_after_deactivation(): void
    {
        foreach (['courses', 'batches', 'membership-plans', 'memberships'] as $route) {
            $this->actingAs($this->admin)->get(route('institute-admin.'.$route))->assertOk();
        }

        $response = $this->actingAs($this->admin)->get(route('institute-admin.memberships'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $this->own->update(['is_active' => false]);
        $this->actingAs($this->admin->fresh())->withHeader('X-Livewire', 'true')
            ->postJson('/livewire/update', [
                'components' => [[
                    'snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5),
                    'updates' => (object) [],
                    'calls' => [],
                ]],
            ])->assertForbidden();
    }

    public function test_membership_plan_currency_can_be_set_inline(): void
    {
        $this->own->update(['currency' => null]);
        Livewire::actingAs($this->admin)->test(ManageMembershipPlans::class)
            ->set('newCurrency', 'usd')
            ->call('saveCurrency')
            ->assertHasNoErrors()
            ->assertSee('Institute currency set to USD.');
        $this->assertSame('USD', $this->own->fresh()->currency);
    }
}
