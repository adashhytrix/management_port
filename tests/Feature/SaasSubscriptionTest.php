<?php

namespace Tests\Feature;

use App\Livewire\InstituteAdmin\ManageSaasSubscription;
use App\Livewire\SuperAdmin\ManageSaasPlans;
use App\Models\Institute;
use App\Models\Role;
use App\Models\SaasPlan;
use App\Models\SaasSubscription;
use App\Models\User;
use App\Services\RazorpayBilling;
use Database\Seeders\RoleSeeder;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class SaasSubscriptionTest extends TestCase
{
    use RefreshDatabase;

    private Institute $institute;

    private User $admin;

    private User $super;

    private const PLAN = 'plan_12345678901234';

    private const SUBSCRIPTION = 'sub_12345678901234';

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        config(['services.razorpay.enabled' => true, 'services.razorpay.key_id' => 'rzp_test_example',
            'services.razorpay.key_secret' => 'test-only-secret', 'services.razorpay.webhook_secret' => 'test-webhook-secret']);
        $this->seed(RoleSeeder::class);
        $this->institute = Institute::create(['name' => 'First', 'slug' => 'first']);
        $this->admin = User::factory()->create(['role_id' => Role::where('slug', 'institute-admin')->firstOrFail()->id, 'institute_id' => $this->institute->id]);
        $this->super = User::factory()->create(['role_id' => Role::where('slug', 'super-admin')->firstOrFail()->id, 'institute_id' => null]);
    }

    private function providerPlan(): array
    {
        return ['id' => self::PLAN, 'period' => 'monthly', 'interval' => 1,
            'item' => ['name' => 'Basic', 'amount' => 50000, 'currency' => 'INR']];
    }

    private function localPlan(): SaasPlan
    {
        return SaasPlan::create(['provider_plan_id' => self::PLAN, 'name' => 'Basic', 'currency' => 'INR',
            'amount_cents' => 50000, 'period' => 'monthly', 'interval' => 1, 'total_count' => 12, 'enabled' => true]);
    }

    private function providerSubscription(string $status = 'created'): array
    {
        return ['id' => self::SUBSCRIPTION, 'plan_id' => self::PLAN, 'status' => $status,
            'current_end' => null, 'short_url' => 'https://rzp.io/rzp/example'];
    }

    public function test_super_admin_imports_verified_plan_and_other_roles_are_denied(): void
    {
        Http::fake(['api.razorpay.com/v1/plans/*' => Http::response($this->providerPlan(), 200)]);
        Livewire::actingAs($this->super)->test(ManageSaasPlans::class)->set('provider_plan_id', self::PLAN)
            ->set('total_count', '12')->call('add')->assertHasNoErrors();
        $this->assertDatabaseHas('saas_plans', ['provider_plan_id' => self::PLAN, 'amount_cents' => 50000, 'total_count' => 12]);
        Livewire::actingAs($this->admin)->test(ManageSaasPlans::class)->assertForbidden();
    }

    public function test_super_admin_can_update_and_delete_only_unused_plans(): void
    {
        $plan = $this->localPlan();
        $component = Livewire::actingAs($this->super)->test(ManageSaasPlans::class)
            ->call('edit', $plan->id)
            ->assertSet('editingId', $plan->id)
            ->set('edit_total_count', '24')
            ->set('edit_enabled', false)
            ->call('update')
            ->assertHasNoErrors()
            ->assertSee('Plan updated.');
        $this->assertDatabaseHas('saas_plans', ['id' => $plan->id, 'total_count' => 24, 'enabled' => false]);

        SaasSubscription::create([
            'institute_id' => $this->institute->id,
            'saas_plan_id' => $plan->id,
            'request_token' => (string) Str::uuid(),
            'status' => 'active',
        ]);
        $component->call('delete', $plan->id)->assertSee('Plans with subscription history cannot be deleted.');
        $this->assertDatabaseHas('saas_plans', ['id' => $plan->id]);

        $unused = SaasPlan::create([
            'provider_plan_id' => 'plan_aaaaaaaaaaaaaa', 'name' => 'Unused', 'currency' => 'INR',
            'amount_cents' => 10000, 'period' => 'monthly', 'interval' => 1, 'total_count' => 12,
        ]);
        $component->call('delete', $unused->id)->assertSee('Unused plan deleted.');
        $this->assertDatabaseMissing('saas_plans', ['id' => $unused->id]);
    }

    public function test_manual_plans_are_not_offered_for_razorpay_subscription(): void
    {
        $manual = SaasPlan::create([
            'provider_plan_id' => 'local_manual',
            'billing_mode' => 'manual',
            'name' => 'Starter',
            'currency' => 'INR',
            'amount_cents' => 49900,
            'period' => 'monthly',
            'interval' => 1,
            'total_count' => 12,
            'enabled' => true,
        ]);

        Livewire::actingAs($this->admin)->test(ManageSaasSubscription::class)
            ->assertDontSee('Starter');
        $this->expectException(ModelNotFoundException::class);
        Livewire::actingAs($this->admin)->test(ManageSaasSubscription::class)->call('subscribe', $manual->id);
    }

    public function test_subscription_creation_is_scoped_and_duplicate_requests_are_blocked(): void
    {
        $plan = $this->localPlan();
        Http::fake(function (Request $request) {
            return $request->method() === 'GET'
                ? Http::response($this->providerPlan(), 200)
                : Http::response($this->providerSubscription(), 200);
        });
        $component = Livewire::actingAs($this->admin)->test(ManageSaasSubscription::class)
            ->call('subscribe', $plan->id)->assertHasNoErrors()->assertSee('Authorize on Razorpay');
        $component->call('subscribe', $plan->id)->assertHasErrors(['subscription']);
        $this->assertDatabaseCount('saas_subscriptions', 1);
        $this->assertDatabaseHas('saas_subscriptions', ['institute_id' => $this->institute->id,
            'provider_subscription_id' => self::SUBSCRIPTION, 'status' => 'created', 'operation_state' => 'idle']);
        Http::assertSentCount(3);
    }

    public function test_ambiguous_creation_is_not_retried(): void
    {
        $plan = $this->localPlan();
        Http::fake(fn (Request $request) => $request->method() === 'GET'
            ? Http::response($this->providerPlan(), 200) : Http::failedConnection('test timeout'));
        $component = Livewire::actingAs($this->admin)->test(ManageSaasSubscription::class);
        $component->call('subscribe', $plan->id)->assertHasErrors(['subscription']);
        $component->call('subscribe', $plan->id)->assertHasErrors(['subscription']);
        $this->assertDatabaseHas('saas_subscriptions', ['status' => 'unknown', 'operation_state' => 'create_unknown']);
        Http::assertSentCount(3);
    }

    public function test_changed_provider_price_prevents_subscription_creation(): void
    {
        $plan = $this->localPlan();
        $providerPlan = $this->providerPlan();
        $providerPlan['item']['amount'] = 99999;
        Http::fake(['api.razorpay.com/v1/plans/*' => Http::response($providerPlan, 200)]);
        Livewire::actingAs($this->admin)->test(ManageSaasSubscription::class)
            ->call('subscribe', $plan->id)->assertHasErrors(['subscription']);
        $this->assertDatabaseCount('saas_subscriptions', 0);
        Http::assertSentCount(1);
    }

    public function test_cancellation_requires_own_institute_and_confirmation_from_provider(): void
    {
        $plan = $this->localPlan();
        $subscription = SaasSubscription::create(['institute_id' => $this->institute->id, 'saas_plan_id' => $plan->id,
            'request_token' => (string) Str::uuid(), 'provider_subscription_id' => self::SUBSCRIPTION,
            'status' => 'active', 'operation_state' => 'idle']);
        Http::fake(['api.razorpay.com/v1/subscriptions/*/cancel' => Http::response($this->providerSubscription('cancelled'), 200)]);
        Livewire::actingAs($this->admin)->test(ManageSaasSubscription::class)->call('cancel', $subscription->id)->assertHasNoErrors();
        $this->assertSame('cancelled', $subscription->fresh()->status);
        Http::assertSent(fn (Request $request) => $request['cancel_at_cycle_end'] === false);
    }

    public function test_cross_tenant_cancellation_and_untrusted_checkout_link_are_blocked(): void
    {
        $plan = $this->localPlan();
        $other = Institute::create(['name' => 'Other', 'slug' => 'other']);
        $otherSubscription = SaasSubscription::create(['institute_id' => $other->id, 'saas_plan_id' => $plan->id,
            'request_token' => (string) Str::uuid(), 'provider_subscription_id' => self::SUBSCRIPTION,
            'status' => 'active', 'operation_state' => 'idle']);
        Http::fake();
        try {
            Livewire::actingAs($this->admin)->test(ManageSaasSubscription::class)->call('cancel', $otherSubscription->id);
            $this->fail('Cross-tenant cancellation was allowed.');
        } catch (ModelNotFoundException $exception) {
            $this->assertSame(SaasSubscription::class, $exception->getModel());
        }
        Http::assertNothingSent();
        $this->assertNull(app(RazorpayBilling::class)->checkoutUrl('https://rzp.io.evil.example/link'));
        $this->assertNull(app(RazorpayBilling::class)->checkoutUrl('https://user@rzp.io/link'));
    }

    public function test_staff_and_deactivated_admin_cannot_manage_subscriptions(): void
    {
        $staff = User::factory()->create(['role_id' => Role::where('slug', 'staff')->firstOrFail()->id, 'institute_id' => $this->institute->id]);
        Livewire::actingAs($staff)->test(ManageSaasSubscription::class)->assertForbidden();
        $this->withMiddleware()->withExceptionHandling();
        $response = $this->actingAs($this->admin)->get(route('institute-admin.subscription'))->assertOk();
        preg_match('/wire:snapshot="([^"]+)"/', $response->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $this->admin->update(['is_active' => false]);
        $this->actingAs($this->admin->fresh())->withHeader('X-Livewire', 'true')->postJson('/livewire/update', [
            'components' => [['snapshot' => html_entity_decode($matches[1], ENT_QUOTES | ENT_HTML5), 'updates' => (object) [], 'calls' => []]],
        ])->assertForbidden();
        Http::assertNothingSent();
    }

    public function test_uncertain_cancellation_is_not_automatically_retried(): void
    {
        $plan = $this->localPlan();
        $subscription = SaasSubscription::create(['institute_id' => $this->institute->id, 'saas_plan_id' => $plan->id,
            'request_token' => (string) Str::uuid(), 'provider_subscription_id' => self::SUBSCRIPTION,
            'status' => 'active', 'operation_state' => 'idle']);
        Http::fake(fn () => Http::failedConnection('test timeout'));
        $component = Livewire::actingAs($this->admin)->test(ManageSaasSubscription::class);
        $component->call('cancel', $subscription->id)->assertHasErrors(['subscription']);
        $component->call('cancel', $subscription->id)->assertHasErrors(['subscription']);
        $this->assertSame('cancel_unknown', $subscription->fresh()->operation_state);
        Http::assertSentCount(1);
    }

    public function test_signed_webhooks_fetch_current_status_and_deduplicate(): void
    {
        $plan = $this->localPlan();
        $subscription = SaasSubscription::create(['institute_id' => $this->institute->id, 'saas_plan_id' => $plan->id,
            'request_token' => (string) Str::uuid(), 'provider_subscription_id' => self::SUBSCRIPTION,
            'status' => 'created', 'operation_state' => 'idle']);
        Http::fake(['api.razorpay.com/v1/subscriptions/*' => Http::response($this->providerSubscription('active'), 200)]);
        $body = json_encode(['event' => 'subscription.authenticated', 'payload' => ['subscription' => ['entity' => ['id' => self::SUBSCRIPTION]]]]);
        $headers = ['CONTENT_TYPE' => 'application/json', 'HTTP_X_RAZORPAY_EVENT_ID' => 'event_test_1',
            'HTTP_X_RAZORPAY_SIGNATURE' => hash_hmac('sha256', $body, 'test-webhook-secret')];
        $this->call('POST', route('webhooks.razorpay'), [], [], [], $headers, $body)->assertNoContent();
        $this->call('POST', route('webhooks.razorpay'), [], [], [], $headers, $body)->assertNoContent();
        $this->assertSame('active', $subscription->fresh()->status);
        $this->assertSame(1, DB::table('saas_webhook_events')->count());
        Http::assertSentCount(1);
        $headers['HTTP_X_RAZORPAY_SIGNATURE'] = str_repeat('0', 64);
        $this->call('POST', route('webhooks.razorpay'), [], [], [], $headers, $body)->assertUnauthorized();
        Http::assertSentCount(1);
    }
}
