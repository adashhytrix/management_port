<?php

namespace Tests\Feature;

use App\Models\ContactInquiry;
use App\Models\Institute;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->travelTo(Carbon::parse('2026-12-19 12:00:00'));
    }

    private function institute(string $name, bool $active, string $createdAt): Institute
    {
        $institute = Institute::create(['name' => $name, 'slug' => str($name)->slug(), 'is_active' => $active]);
        $institute->created_at = Carbon::parse($createdAt);
        $institute->save();

        return $institute;
    }

    private function user(string $role, ?Institute $institute = null, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role_id' => Role::where('slug', $role)->firstOrFail()->id,
            'institute_id' => $institute?->id,
        ], $attributes));
    }

    public function test_super_admin_dashboard_uses_real_platform_counts_and_calendar_months(): void
    {
        $this->institute('Ancient', false, '2026-05-01 00:00:00');
        $this->institute('Older', false, '2026-06-30 23:59:59');
        $first = $this->institute('First', true, '2026-07-01 00:00:00');
        $this->institute('November', false, '2026-11-02 12:00:00');
        $this->institute('December', true, '2026-12-10 12:00:00');
        $this->institute('Future', true, '2027-01-01 00:00:00');
        $super = $this->user('super-admin');
        $this->user('institute-admin', $first);
        $this->user('staff', $first);
        ContactInquiry::create(['name' => 'Visitor', 'email' => 'visitor@example.test', 'subject' => 'Hello', 'message' => 'Question']);

        $this->actingAs($super)->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertViewHas('metrics', ['institutes' => 6, 'active_institutes' => 3, 'users' => 3, 'inquiries' => 1])
            ->assertViewHas('statusCounts', [3, 3])
            ->assertViewHas('trend', ['labels' => ['Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026', 'Dec 2026'], 'values' => [1, 0, 0, 0, 1, 1]])
            ->assertViewHas('recentInstitutes', fn ($institutes) => $institutes->count() === 5 && ! $institutes->contains('name', 'Ancient'))
            ->assertSee('View monthly data')
            ->assertSee('Institute registrations');
    }

    public function test_institute_dashboard_only_counts_and_displays_its_own_staff(): void
    {
        $own = $this->institute('Own Institute', true, '2026-01-01 00:00:00');
        $other = $this->institute('Other Institute', true, '2026-01-01 00:00:00');
        $admin = $this->user('institute-admin', $own);
        $this->user('institute-admin', $other);
        $this->user('staff', $own, ['name' => 'Local July', 'created_at' => '2026-07-01 00:00:00']);
        $this->user('staff', $own, ['name' => 'Local December', 'created_at' => '2026-12-01 00:00:00']);
        $this->user('staff', $own, ['name' => 'Inactive Local', 'is_active' => false, 'created_at' => '2026-12-15 00:00:00']);
        $this->user('staff', $other, ['name' => 'Other Private Staff', 'created_at' => '2026-12-16 00:00:00']);

        $this->actingAs($admin)->get(route('institute-admin.dashboard'))
            ->assertOk()
            ->assertViewHas('metrics', ['staff' => 3, 'active_staff' => 2, 'inactive_staff' => 1, 'users' => 4])
            ->assertViewHas('statusCounts', [2, 1])
            ->assertViewHas('trend', ['labels' => ['Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026', 'Dec 2026'], 'values' => [1, 0, 0, 0, 0, 2]])
            ->assertSee('Local December')
            ->assertDontSee('Other Private Staff');
    }

    public function test_empty_staff_dashboard_shows_zero_counts_and_an_empty_status(): void
    {
        $institute = $this->institute('Example', true, '2026-12-01 00:00:00');
        $admin = $this->user('institute-admin', $institute);

        $this->actingAs($admin)->get(route('institute-admin.dashboard'))
            ->assertOk()
            ->assertViewHas('metrics', ['staff' => 0, 'active_staff' => 0, 'inactive_staff' => 0, 'users' => 1])
            ->assertViewHas('statusCounts', [0, 0])
            ->assertSee('No records yet')
            ->assertSee('No staff accounts yet.');
    }

    public function test_institute_admin_layout_is_scoped_to_its_own_area(): void
    {
        $institute = $this->institute('Example', true, '2026-12-01 00:00:00');

        $this->actingAs($this->user('institute-admin', $institute))
            ->get(route('institute-admin.dashboard'))
            ->assertOk()
            ->assertSee('<body class="institute-admin-site">', false);

        $this->actingAs($this->user('super-admin'))
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertDontSee('<body class="institute-admin-site">', false);

        $this->actingAs($this->user('staff', $institute))
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertDontSee('<body class="institute-admin-site">', false);
    }

    public function test_institute_navigation_groups_existing_tools_and_links_to_sections(): void
    {
        $institute = $this->institute('Example', true, '2026-12-01 00:00:00');
        $this->actingAs($this->user('institute-admin', $institute));

        $this->get(route('institute-admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Student Management', 'Fees Management', 'Attendance', 'Communication', 'Reports', 'Settings'])
            ->assertSee('Add Student')->assertSee('Fee History')->assertSee('Pending Fees')
            ->assertSee('Message Templates')->assertSee('Users &amp; Roles', false)
            ->assertSee('Membership Plans')->assertSee('Fee Structures')->assertSee('ID Cards &amp; Receipts', false)
            ->assertSee(route('institute-admin.students', ['create' => 1]).'#student-form', false)
            ->assertSee(route('institute-admin.fees', ['filter' => 'outstanding']).'#fee-balances', false)
            ->assertSee(route('documents.index', ['section' => 'payments']).'#payment-receipts', false);

        foreach ([
            [route('documents.index', ['section' => 'payments']), 'payment-receipts'],
            [route('institute-admin.attendance', ['section' => 'attendance-report']), 'monthly-attendance'],
            [route('institute-admin.whatsapp-reminders', ['section' => 'templates']), 'message-templates'],
            [route('reports.institute', ['section' => 'students']), 'student-report'],
            [route('reports.institute', ['section' => 'fees']), 'fee-report'],
        ] as [$url, $id]) {
            $this->get($url)->assertOk()->assertSee('id="'.$id.'"', false);
        }
    }
}
