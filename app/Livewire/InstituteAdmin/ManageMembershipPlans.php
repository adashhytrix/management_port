<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\MembershipPlan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ManageMembershipPlans extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $name = '';

    public string $duration_days = '';

    public string $price = '';

    public string $newCurrency = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', MembershipPlan::class);
    }

    private function plans(): Builder
    {
        return MembershipPlan::query()->where('institute_id', auth()->user()->institute_id);
    }

    public function create(): void
    {
        Gate::authorize('create', MembershipPlan::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function saveCurrency(): void
    {
        $this->newCurrency = strtoupper(trim($this->newCurrency));
        $data = $this->validate([
            'newCurrency' => ['required', 'regex:/^[A-Z]{3}$/'],
        ], ['newCurrency.regex' => 'Enter a three-letter currency code.']);
        auth()->user()->institute()->firstOrFail()->update(['currency' => $data['newCurrency']]);
        session()->flash('plan_status', 'Institute currency set to '.$data['newCurrency'].'.');
    }

    public function edit(int $id): void
    {
        $plan = $this->plans()->findOrFail($id);
        Gate::authorize('update', $plan);
        $this->resetForm();
        $this->editingId = $plan->id;
        $this->name = $plan->name;
        $this->duration_days = (string) $plan->duration_days;
        $this->price = $plan->price;
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $plan = $this->editingId === null ? null : $this->plans()->findOrFail($this->editingId);
        Gate::authorize($plan ? 'update' : 'create', $plan ?? MembershipPlan::class);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'duration_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'price' => ['required', 'regex:/^\d{1,10}(\.\d{1,2})?$/'],
        ]);
        if ($plan) {
            $plan->update($data);
        } else {
            $currency = auth()->user()->institute->currency;
            if (! $currency) {
                throw ValidationException::withMessages(['price' => 'Set the institute currency in Settings before creating a plan.']);
            }
            $data['currency'] = $currency;
            auth()->user()->institute->membershipPlans()->create($data);
        }
        $this->resetForm();
        $this->resetPage();
        session()->flash('plan_status', 'Membership plan saved.');
    }

    public function delete(int $id): void
    {
        $deleted = DB::transaction(function () use ($id) {
            $plan = $this->plans()->lockForUpdate()->findOrFail($id);
            Gate::authorize('delete', $plan);
            if ($plan->memberships()->exists()) {
                return false;
            }
            $plan->delete();

            return true;
        });
        if (! $deleted) {
            session()->flash('plan_error', 'Remove this plan’s membership assignments before deleting it.');

            return;
        }
        if ($this->editingId === $id) {
            $this->resetForm();
        }
        $this->resetPage();
        session()->flash('plan_status', 'Membership plan deleted.');
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'showForm', 'name', 'duration_days', 'price']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.institute-admin.manage-membership-plans', [
            'plans' => $this->plans()->withCount('memberships')->orderBy('name')->orderBy('id')->paginate(10),
            'currency' => auth()->user()->institute->currency,
            'editingPlan' => $this->editingId ? $this->plans()->findOrFail($this->editingId) : null,
        ]);
    }
}
