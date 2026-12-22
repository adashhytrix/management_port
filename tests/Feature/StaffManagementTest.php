<?php

namespace Tests\Feature;

use App\Livewire\InstituteAdmin\ManageStaff;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private Institute $institute;

    private Institute $otherInstitute;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->institute = Institute::create(['name' => 'First', 'slug' => 'first']);
        $this->otherInstitute = Institute::create(['name' => 'Second', 'slug' => 'second']);
        $this->admin = $this->user('institute-admin', $this->institute);
    }

    private function user(string $role, Institute $institute): User
    {
        return User::factory()->create([
            'role_id' => Role::where('slug', $role)->firstOrFail()->id,
            'institute_id' => $institute->id,
        ]);
    }

    public function test_admin_can_create_edit_and_deactivate_their_staff(): void
    {
        Livewire::actingAs($this->admin)->test(ManageStaff::class)
            ->assertSee('Add first staff member');
        $this->actingAs($this->admin)->get(route('institute-admin.staff'))->assertOk();
        Livewire::actingAs($this->admin)->test(ManageStaff::class)
            ->call('create')->set('name', 'First Employee')->set('email', 'staff@example.test')
            ->set('password', 'initial-password')->set('password_confirmation', 'initial-password')
            ->call('save')->assertHasNoErrors()->assertSee('First Employee');
        $staff = User::where('email', 'staff@example.test')->firstOrFail();
        $this->assertSame($this->institute->id, $staff->institute_id);
        $this->assertSame('staff', $staff->role->slug);
        $this->assertTrue(Hash::check('initial-password', $staff->password));

        Livewire::actingAs($this->admin)->test(ManageStaff::class)->call('edit', $staff->id)
            ->set('name', 'Updated Employee')->set('email', 'updated@example.test')
            ->call('save')->assertHasNoErrors();
        $this->assertSame('Updated Employee', $staff->fresh()->name);

        Livewire::actingAs($this->admin)->test(ManageStaff::class)->call('setActive', $staff->id, false)->assertHasNoErrors();
        $this->assertFalse($staff->fresh()->is_active);
        $this->actingAs($staff->fresh())->get(route('staff.dashboard'))->assertForbidden();
        Livewire::actingAs($this->admin)->test(ManageStaff::class)->call('setActive', $staff->id, true);
        $this->assertTrue($staff->fresh()->is_active);
    }

    public function test_admin_cannot_list_or_modify_other_institutes_or_other_roles(): void
    {
        $other = $this->user('staff', $this->otherInstitute);
        $localAdmin = $this->user('institute-admin', $this->institute);
        Livewire::actingAs($this->admin)->test(ManageStaff::class)
            ->assertDontSee($other->email)->assertDontSee($localAdmin->email);
        foreach ([['edit', $other->id], ['setActive', $other->id, false], ['setActive', $localAdmin->id, false]] as $action) {
            try {
                Livewire::actingAs($this->admin)->test(ManageStaff::class)->call(...$action);
                $this->fail('An out-of-scope account was accessible.');
            } catch (ModelNotFoundException $exception) {
                $this->assertSame(User::class, $exception->getModel());
            }
        }
        $this->assertTrue($other->fresh()->is_active);
        $this->assertTrue($localAdmin->fresh()->is_active);
    }

    public function test_staff_account_validation_and_livewire_authorization(): void
    {
        $staff = $this->user('staff', $this->institute);
        Livewire::actingAs($staff)->test(ManageStaff::class)->assertForbidden();
        Livewire::actingAs($this->admin)->test(ManageStaff::class)
            ->call('create')->set('name', 'Employee')->set('email', $staff->email)
            ->set('password', 'short')->set('password_confirmation', 'short')
            ->call('save')->assertHasErrors(['email', 'password']);

        $component = Livewire::actingAs($this->admin)->test(ManageStaff::class);
        $this->admin->is_active = false;
        $this->admin->save();
        $component->call('create')->assertForbidden();
    }

    public function test_changing_staff_email_or_deactivation_revokes_existing_reset_tokens(): void
    {
        $staff = $this->user('staff', $this->institute);
        DB::table('password_reset_tokens')->insert(['email' => $staff->email, 'token' => 'old-token']);
        Livewire::actingAs($this->admin)->test(ManageStaff::class)->call('edit', $staff->id)
            ->set('email', 'updated@example.test')->call('save')->assertHasNoErrors();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $staff->email]);
        DB::table('password_reset_tokens')->insert(['email' => 'updated@example.test', 'token' => 'new-token']);
        Livewire::actingAs($this->admin)->test(ManageStaff::class)->call('setActive', $staff->id, false)->assertHasNoErrors();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'updated@example.test']);
    }

    public function test_area_middleware_is_rechecked_for_real_livewire_updates(): void
    {
        $response = $this->actingAs($this->admin)->get(route('institute-admin.staff'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $snapshot = html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5);

        $this->admin->is_active = false;
        $this->admin->save();
        $this->actingAs($this->admin->fresh())->withHeader('X-Livewire', 'true')
            ->postJson('/livewire/update', [
                'components' => [[
                    'snapshot' => $snapshot,
                    'updates' => (object) [],
                    'calls' => [],
                ]],
            ])->assertForbidden();
    }
}
