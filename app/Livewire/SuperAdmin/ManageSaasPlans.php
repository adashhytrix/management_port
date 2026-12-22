<?php

namespace App\Livewire\SuperAdmin;

use App\Models\SaasPlan;
use App\Models\SaasSubscription;
use App\Services\RazorpayBilling;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use RuntimeException;

class ManageSaasPlans extends Component
{
    public string $provider_plan_id = '';

    public string $total_count = '';

    public ?int $editingId = null;

    public string $edit_total_count = '';

    public bool $edit_enabled = true;

    public function boot(): void
    {
        abort_unless(auth()->user()?->canAccessArea('super-admin'), 403);
    }

    public function add(RazorpayBilling $billing): void
    {
        $data = $this->validate([
            'provider_plan_id' => ['required', 'regex:/^plan_[A-Za-z0-9]{14}$/', 'unique:saas_plans,provider_plan_id'],
            'total_count' => ['required', 'integer', 'min:1', 'max:1200'],
        ]);
        if (! $billing->configured()) {
            throw ValidationException::withMessages(['provider_plan_id' => 'Razorpay is disabled or not configured.']);
        }
        try {
            $details = $billing->planDetails($billing->plan($data['provider_plan_id']), $data['provider_plan_id']);
        } catch (ConnectionException|RuntimeException $exception) {
            throw ValidationException::withMessages(['provider_plan_id' => 'Could not verify the Razorpay plan. Check its ID and try again.']);
        }
        $maxCycles = intdiv(match ($details['period']) {
            'daily' => 36500, 'weekly' => 5200, 'monthly' => 1200, 'yearly' => 100,
        }, $details['interval']);
        if ((int) $data['total_count'] > $maxCycles) {
            throw ValidationException::withMessages(['total_count' => 'The plan exceeds Razorpay’s maximum 100-year duration.']);
        }
        SaasPlan::create($details + ['provider_plan_id' => $data['provider_plan_id'], 'total_count' => (int) $data['total_count'], 'enabled' => true]);
        $this->reset(['provider_plan_id', 'total_count']);
        session()->flash('plan_status', 'Verified plan added.');
    }

    public function setEnabled(int $id, bool $enabled): void
    {
        SaasPlan::findOrFail($id)->update(['enabled' => $enabled]);
        session()->flash('plan_status', $enabled ? 'Plan enabled.' : 'Plan disabled for new subscriptions.');
    }

    public function edit(int $id): void
    {
        $plan = SaasPlan::findOrFail($id);
        $this->editingId = $plan->id;
        $this->edit_total_count = (string) $plan->total_count;
        $this->edit_enabled = $plan->enabled;
        $this->resetValidation();
    }

    public function update(): void
    {
        $plan = SaasPlan::findOrFail($this->editingId);
        $data = $this->validate([
            'edit_total_count' => ['required', 'integer', 'min:1', 'max:1200'],
            'edit_enabled' => ['boolean'],
        ]);
        $maxCycles = intdiv(match ($plan->period) {
            'daily' => 36500, 'weekly' => 5200, 'monthly' => 1200, 'yearly' => 100,
        }, $plan->interval);
        if ((int) $data['edit_total_count'] > $maxCycles) {
            throw ValidationException::withMessages(['edit_total_count' => 'The plan exceeds Razorpay’s maximum 100-year duration.']);
        }
        $plan->update([
            'total_count' => (int) $data['edit_total_count'],
            'enabled' => $data['edit_enabled'],
        ]);
        session()->flash('plan_status', 'Plan updated. Existing subscriptions remain unchanged.');
        $this->cancelEdit();
    }

    public function delete(int $id): void
    {
        $plan = SaasPlan::findOrFail($id);
        if ($plan->subscriptions()->exists()) {
            session()->flash('plan_error', 'Plans with subscription history cannot be deleted. Disable the plan instead.');

            return;
        }
        $plan->delete();
        if ($this->editingId === $id) {
            $this->cancelEdit();
        }
        session()->flash('plan_status', 'Unused plan deleted.');
    }

    public function cancelEdit(): void
    {
        $this->reset(['editingId', 'edit_total_count', 'edit_enabled']);
        $this->edit_enabled = true;
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.super-admin.manage-saas-plans', [
            'plans' => SaasPlan::withCount('subscriptions')->orderBy('name')->get(),
            'recentSubscriptions' => SaasSubscription::with(['institute', 'plan'])->latest('id')->limit(50)->get(),
        ]);
    }
}
