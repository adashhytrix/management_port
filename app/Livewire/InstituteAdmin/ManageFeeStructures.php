<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\FeeStructure;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ManageFeeStructures extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $name = '';

    public string $amount = '';

    public string $newCurrency = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', FeeStructure::class);
    }

    private function structures(): Builder
    {
        return FeeStructure::where('institute_id', auth()->user()->institute_id);
    }

    public function create(): void
    {
        Gate::authorize('create', FeeStructure::class);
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
        session()->flash('structure_status', 'Institute currency set to '.$data['newCurrency'].'.');
    }

    public function edit(int $id): void
    {
        $structure = $this->structures()->findOrFail($id);
        Gate::authorize('update', $structure);
        $this->resetForm();
        $this->editingId = $structure->id;
        $this->name = $structure->name;
        $this->amount = Money::format($structure->amount_cents);
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $structure = $this->editingId === null ? null : $this->structures()->findOrFail($this->editingId);
        Gate::authorize($structure ? 'update' : 'create', $structure ?? FeeStructure::class);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'amount' => ['required', Money::AMOUNT_RULE],
        ]);
        $cents = Money::cents($data['amount']);
        if ($cents <= 0) {
            throw ValidationException::withMessages(['amount' => 'The amount must be greater than zero.']);
        }
        if ($structure) {
            $structure->update(['name' => $data['name'], 'amount_cents' => $cents]);
        } else {
            $currency = auth()->user()->institute->currency;
            if (! $currency) {
                throw ValidationException::withMessages(['amount' => 'Set the institute currency in Settings before creating a fee structure.']);
            }
            auth()->user()->institute->feeStructures()->create([
                'name' => $data['name'], 'amount_cents' => $cents, 'currency' => $currency,
            ]);
        }
        $this->resetForm();
        $this->resetPage();
        session()->flash('structure_status', 'Fee structure saved.');
    }

    public function delete(int $id): void
    {
        $deleted = DB::transaction(function () use ($id) {
            $structure = $this->structures()->lockForUpdate()->findOrFail($id);
            Gate::authorize('delete', $structure);
            if ($structure->studentFees()->exists()) {
                return false;
            }
            $structure->delete();

            return true;
        });
        if (! $deleted) {
            session()->flash('structure_error', 'This fee structure has assignments and cannot be deleted.');

            return;
        }
        if ($this->editingId === $id) {
            $this->resetForm();
        }
        $this->resetPage();
        session()->flash('structure_status', 'Fee structure deleted.');
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'showForm', 'name', 'amount']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.institute-admin.manage-fee-structures', [
            'structures' => $this->structures()->withCount('studentFees')->orderBy('name')->orderBy('id')->paginate(10),
            'currency' => auth()->user()->institute->currency,
            'editingStructure' => $this->editingId ? $this->structures()->findOrFail($this->editingId) : null,
        ]);
    }
}
