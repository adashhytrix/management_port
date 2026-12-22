<?php

namespace Tests\Feature;

use App\Models\ContactInquiry;
use App\Models\Institute;
use App\Models\Role;
use App\Models\SaasPlan;
use App\Models\SaasSubscription;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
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
        $super = $this->user('super-admin', attributes: ['name' => 'adarsh pal']);
        $this->user('institute-admin', $first);
        $this->user('staff', $first);
        ContactInquiry::create(['name' => 'Visitor', 'email' => 'visitor@example.test', 'subject' => 'Hello', 'message' => 'Question', 'status' => 'contacted']);
        $plan = SaasPlan::create([
            'provider_plan_id' => 'plan_dashboard',
            'name' => 'Monthly',
            'amount_cents' => 99900,
            'currency' => 'INR',
            'period' => 'monthly',
            'interval' => 1,
            'total_count' => 12,
        ]);
        SaasSubscription::create([
            'institute_id' => $first->id,
            'saas_plan_id' => $plan->id,
            'request_token' => (string) Str::uuid(),
            'status' => 'active',
        ]);

        $this->actingAs($super)->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertViewHas('metrics', ['institutes' => 6, 'active_institutes' => 3, 'users' => 3, 'inquiries' => 1, 'active_subscriptions' => 1])
            ->assertViewHas('kpiDetails', ['institutes' => '+1 this month', 'active_institutes' => '50% active', 'users' => '+3 this month', 'inquiries' => '+1 this month', 'active_subscriptions' => '17% subscribed'])
            ->assertViewHas('statusCounts', [3, 3])
            ->assertViewHas('trend', ['labels' => ['Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026', 'Dec 2026'], 'values' => [1, 0, 0, 0, 1, 1]])
            ->assertViewHas('recentInstitutes', fn ($institutes) => $institutes->count() === 5 && ! $institutes->contains('name', 'Ancient'))
            ->assertViewHas('recentInquiries', fn ($inquiries) => $inquiries->count() === 1 && $inquiries->first()->status === 'contacted')
            ->assertSee('View monthly data')
            ->assertSee('Institute registrations')
            ->assertSee(route('super-admin.institutes'), false)
            ->assertSee(route('super-admin.institutes', ['status' => 'active']), false)
            ->assertSee(route('super-admin.inquiries'), false)
            ->assertSee(route('super-admin.institutes', ['create' => 1]), false)
            ->assertSee('Add Institute')
            ->assertSee('Recent inquiries')
            ->assertSee('Visitor')
            ->assertSee('Contacted')
            ->assertSee('Manage')
            ->assertSee('+1 this month')
            ->assertSee('50% active')
            ->assertSee('Active subscriptions')
            ->assertSee('17% subscribed')
            ->assertDontSee('Launch your platform')
            ->assertSee('Welcome back, Adarsh Pal')
            ->assertSee('<strong>Adarsh Pal</strong>', false)
            ->assertDontSee('adarsh pal', false);
    }

    public function test_institute_dashboard_prioritizes_students_operations_and_tenant_data(): void
    {
        $own = $this->institute('Own Institute', true, '2026-01-01 00:00:00');
        $own->update(['name' => 'bala ji institute', 'timezone' => 'Asia/Kolkata', 'currency' => 'INR']);
        $other = $this->institute('Other Institute', true, '2026-01-01 00:00:00');
        $admin = $this->user('institute-admin', $own);
        $this->user('institute-admin', $other);
        $this->user('staff', $own, ['name' => 'Local July', 'created_at' => '2026-07-01 00:00:00']);
        $this->user('staff', $own, ['name' => 'Local December', 'created_at' => '2026-12-01 00:00:00']);
        $this->user('staff', $own, ['name' => 'Inactive Local', 'is_active' => false, 'created_at' => '2026-12-15 00:00:00']);
        $this->user('staff', $other, ['name' => 'Other Private Staff', 'created_at' => '2026-12-16 00:00:00']);
        $own->students()->create(['name' => 'Local Student', 'created_at' => '2026-12-10 00:00:00']);
        $other->students()->create(['name' => 'Other Student']);
        $course = $own->courses()->create(['name' => 'Course']);
        $own->batches()->create(['name' => 'Batch', 'course_id' => $course->id]);
        $own->membershipPlans()->create([
            'name' => 'Monthly', 'duration_days' => 30, 'price' => '100.00', 'currency' => 'INR',
        ]);

        $this->actingAs($admin)->get(route('institute-admin.dashboard'))
            ->assertOk()
            ->assertViewHas('metrics', ['students' => 1, 'collected_cents' => 0, 'attendance_today' => 0, 'pending_fees' => 0, 'staff' => 3, 'active_staff' => 2, 'inactive_staff' => 1, 'users' => 4])
            ->assertViewHas('statusCounts', [2, 1])
            ->assertViewHas('trend', ['labels' => ['Jul 2026', 'Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026', 'Dec 2026'], 'values' => [0, 0, 0, 0, 0, 0]])
            ->assertSee('Active Students')
            ->assertSee("Today's Attendance")
            ->assertSee('Fees Collected (This Month)')
            ->assertSee('Pending Fees')
            ->assertSee('Bala Ji Institute')
            ->assertSee('Local timezone: Asia/Kolkata (IST)')
            ->assertSee('Monthly fee collections')
            ->assertSee('Pending dues')
            ->assertDontSee('Other Student');
    }

    public function test_empty_institute_dashboard_shows_actionable_student_and_fee_states(): void
    {
        $institute = $this->institute('Example', true, '2026-12-01 00:00:00');
        $admin = $this->user('institute-admin', $institute);

        $this->actingAs($admin)->get(route('institute-admin.dashboard'))
            ->assertOk()
            ->assertViewHas('metrics', ['students' => 0, 'collected_cents' => 0, 'attendance_today' => 0, 'pending_fees' => 0, 'staff' => 0, 'active_staff' => 0, 'inactive_staff' => 0, 'users' => 1])
            ->assertViewHas('statusCounts', [0, 0])
            ->assertViewHas('setupComplete', false)
            ->assertSee('Set up your workspace')
            ->assertSee('0 of 3 steps complete')
            ->assertSee('Set currency, logo &amp; timezone', false)
            ->assertDontSee('Monthly fee collections');
    }

    public function test_institute_setup_checklist_hides_after_all_steps_are_complete(): void
    {
        $institute = $this->institute('Ready', true, '2026-12-01 00:00:00');
        $institute->update(['currency' => 'INR', 'timezone' => 'Asia/Kolkata']);
        $admin = $this->user('institute-admin', $institute);
        $student = $institute->students()->create(['name' => 'Student']);
        $course = $institute->courses()->create(['name' => 'Course']);
        $institute->batches()->create(['name' => 'Batch', 'course_id' => $course->id]);
        $institute->membershipPlans()->create([
            'name' => 'Monthly', 'duration_days' => 30, 'price' => '100.00', 'currency' => 'INR',
        ]);

        $this->actingAs($admin)->get(route('institute-admin.dashboard'))
            ->assertOk()
            ->assertViewHas('setupComplete', true)
            ->assertDontSee('Set up your workspace');
    }

    public function test_institute_admin_layout_is_scoped_to_its_own_area(): void
    {
        $institute = $this->institute('Example', true, '2026-12-01 00:00:00');

        $this->actingAs($this->user('institute-admin', $institute, ['name' => 'adarsh pal']))
            ->get(route('institute-admin.dashboard'))
            ->assertOk()
            ->assertSee('<body class="institute-admin-site">', false)
            ->assertSee('Welcome back, Adarsh Pal')
            ->assertSee('<strong>Adarsh Pal</strong>', false)
            ->assertDontSee('Welcome back, adarsh pal', false)
            ->assertSee('rel="icon"', false)
            ->assertSee('brand/favicon.svg', false)
            ->assertSee('brand-logo-mark', false);

        $this->actingAs($this->user('super-admin'))
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertDontSee('<body class="institute-admin-site">', false);

        $this->actingAs($this->user('staff', $institute))
            ->get(route('staff.dashboard'))
            ->assertOk()
            ->assertDontSee('<body class="institute-admin-site">', false);
    }

    public function test_institute_type_changes_member_terminology(): void
    {
        $institute = $this->institute('Example Gym', true, '2026-12-01 00:00:00');
        $institute->update(['type' => 'gym']);

        $this->actingAs($this->user('institute-admin', $institute))
            ->get(route('institute-admin.dashboard'))
            ->assertOk()
            ->assertSee('Active Members')
            ->assertSee('Add Member')
            ->assertSee('Member Reports')
            ->assertDontSee('Student Management');
    }

    public function test_super_admin_dashboard_shows_an_empty_registration_state(): void
    {
        $this->actingAs($this->user('super-admin'))
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSee('No registrations yet')
            ->assertSee('New institutes will appear here once created.')
            ->assertSee('No institutes yet')
            ->assertSee('Create first institute')
            ->assertSee('Launch your platform')
            ->assertSee('Create SaaS plans')
            ->assertSee('Add a test institute')
            ->assertSee('Configure email/SMTP alerts')
            ->assertDontSee('data-dashboard-chart="trend"', false);
    }

    public function test_institute_navigation_groups_existing_tools_and_links_to_sections(): void
    {
        $institute = $this->institute('Example', true, '2026-12-01 00:00:00');
        $this->actingAs($this->user('institute-admin', $institute));

        $this->get(route('institute-admin.dashboard'))->assertOk()
            ->assertSeeInOrder(['Student Management', 'Fees Management', 'Attendance', 'Communication', 'Reports', 'Settings'])
            ->assertSee('data-sidebar-section="sidebar-fees-management"', false)
            ->assertSee('data-sidebar-section="sidebar-communication"', false)
            ->assertSee('data-sidebar-section="sidebar-reports"', false)
            ->assertSee('data-sidebar-section="sidebar-settings"', false)
            ->assertSee('Fee History')->assertSee('Pending Fees')
            ->assertSee('Message Templates')->assertSee('Users &amp; Roles', false)
            ->assertSee('Membership Plans')->assertSee('Fee Structures')->assertSee('ID Cards &amp; Receipts', false)
            ->assertDontSee('> Add Student</a>', false)
            ->assertSee(route('institute-admin.students'), false)
            ->assertSee(route('institute-admin.fees', ['filter' => 'outstanding']).'#fee-balances', false)
            ->assertSee(route('documents.index', ['section' => 'payments']).'#payment-receipts', false);
        $response = $this->get(route('institute-admin.dashboard'));
        $this->assertSame(1, substr_count($response->getContent(), 'Attendance Reports'));
        $this->assertSame(0, substr_count($response->getContent(), '> Logout</button>'));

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

    public function test_super_admin_navigation_groups_platform_operations(): void
    {
        $this->actingAs($this->user('super-admin'))
            ->get(route('super-admin.dashboard'))
            ->assertOk()
            ->assertSeeInOrder(['Core', 'Dashboard', 'Institutes', 'Users', 'Growth &amp; Billing', 'SaaS plans', 'Subscriptions', 'Contact inquiries', 'System', 'Audit logs', 'Settings'], false);

        foreach (['super-admin.users', 'super-admin.subscriptions', 'super-admin.audit-logs', 'super-admin.settings'] as $route) {
            $this->get(route($route))->assertOk();
        }
    }
}
