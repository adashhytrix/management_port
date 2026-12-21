<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\Student;
use App\Models\StudentFee;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ManageFees extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Locked]
    public string $assignmentToken = '';

    #[Locked]
    public string $paymentToken = '';

    #[Locked]
    public ?int $selectedFeeId = null;

    #[Locked]
    public ?int $voidingFeeId = null;

    #[Locked]
    public ?int $voidingPaymentId = null;

    public string $student_id = '';

    public string $fee_structure_id = '';

    public string $due_on = '';

    public string $filter = 'all';

    public string $payment_amount = '';

    public string $paid_on = '';

    public string $method = 'cash';

    public string $reference = '';

    public string $fee_void_reason = '';

    public string $payment_void_reason = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', StudentFee::class);
    }

    public function mount(): void
    {
        $this->assignmentToken = (string) Str::uuid();
        $filter = request()->query('filter');
        if ($filter !== null) {
            abort_unless(is_string($filter) && in_array($filter, ['all', 'outstanding', 'overdue', 'paid', 'void'], true), 422);
            $this->filter = $filter;
        }
    }

    private function fees(): Builder
    {
        return StudentFee::query()->where('institute_id', auth()->user()->institute_id);
    }

    private function today(): string
    {
        return CarbonImmutable::now(auth()->user()->institute->timezone ?? config('app.timezone'))->toDateString();
    }

    public function updatedFilter(): void
    {
        $this->resetPage();
    }

    public function assign(): void
    {
        Gate::authorize('create', StudentFee::class);
        $instituteId = auth()->user()->institute_id;
        $data = $this->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('institute_id', $instituteId)->whereNull('deleted_at')],
            'fee_structure_id' => ['required', 'integer', Rule::exists('fee_structures', 'id')->where('institute_id', $instituteId)],
            'due_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
        ]);
        $created = DB::transaction(function () use ($data, $instituteId) {
            $student = Student::where('institute_id', $instituteId)->lockForUpdate()->findOrFail($data['student_id']);
            Gate::authorize('view', $student);
            $structure = FeeStructure::where('institute_id', $instituteId)->lockForUpdate()->findOrFail($data['fee_structure_id']);
            Gate::authorize('view', $structure);
            $existing = $this->fees()->where('request_token', $this->assignmentToken)->first();
            if ($existing) {
                if ($existing->student_id !== $student->id || $existing->fee_structure_id !== $structure->id
                    || $existing->due_on->format('Y-m-d') !== $data['due_on']) {
                    throw ValidationException::withMessages(['due_on' => 'This request was already used for a different fee assignment.']);
                }

                return false;
            }
            auth()->user()->institute->studentFees()->create([
                'student_id' => $student->id, 'fee_structure_id' => $structure->id,
                'created_by' => auth()->id(), 'fee_name' => $structure->name,
                'amount_cents' => $structure->amount_cents, 'currency' => $structure->currency,
                'due_on' => $data['due_on'], 'request_token' => $this->assignmentToken,
            ]);

            return true;
        }, 3);
        $this->reset(['student_id', 'fee_structure_id', 'due_on']);
        $this->assignmentToken = (string) Str::uuid();
        $this->resetPage();
        session()->flash('fee_status', $created ? 'Fee assigned.' : 'This assignment request was previously recorded; review its current status.');
    }

    public function selectFee(int $id): void
    {
        $fee = $this->fees()->findOrFail($id);
        Gate::authorize('view', $fee);
        $this->selectedFeeId = $fee->id;
        $this->paymentToken = (string) Str::uuid();
        $this->reset(['payment_amount', 'reference', 'method', 'voidingPaymentId', 'payment_void_reason']);
        $this->paid_on = $this->today();
        $this->resetValidation();
    }

    public function recordPayment(): void
    {
        Gate::authorize('create', FeePayment::class);
        $data = $this->validate([
            'payment_amount' => ['required', Money::AMOUNT_RULE],
            'paid_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.$this->today()],
            'method' => ['required', Rule::in(['cash', 'bank_transfer', 'other'])],
            'reference' => ['nullable', 'string', 'max:255'],
        ]);
        $amount = Money::cents($data['payment_amount']);
        if ($amount <= 0) {
            throw ValidationException::withMessages(['payment_amount' => 'The payment must be greater than zero.']);
        }
        $reference = trim($data['reference']) === '' ? null : trim($data['reference']);
        $created = DB::transaction(function () use ($data, $amount, $reference) {
            $fee = $this->fees()->lockForUpdate()->findOrFail($this->selectedFeeId);
            Gate::authorize('update', $fee);
            $existing = FeePayment::where('institute_id', auth()->user()->institute_id)
                ->where('request_token', $this->paymentToken)->first();
            if ($existing) {
                if ($existing->student_fee_id !== $fee->id || $existing->amount_cents !== $amount
                    || $existing->paid_on->format('Y-m-d') !== $data['paid_on'] || $existing->method !== $data['method']
                    || $existing->reference !== $reference) {
                    throw ValidationException::withMessages(['payment_amount' => 'This request was already used for a different payment.']);
                }

                return false;
            }
            if ($fee->voided_at) {
                throw ValidationException::withMessages(['payment_amount' => 'Payments cannot be recorded for a voided fee.']);
            }
            $paid = (int) $fee->payments()->whereNull('voided_at')->sum('amount_cents');
            if ($amount > $fee->amount_cents - $paid) {
                throw ValidationException::withMessages(['payment_amount' => 'The payment exceeds the outstanding balance.']);
            }
            $payment = new FeePayment([
                'created_by' => auth()->id(), 'amount_cents' => $amount, 'paid_on' => $data['paid_on'],
                'method' => $data['method'], 'reference' => $reference, 'request_token' => $this->paymentToken,
            ]);
            $payment->institute_id = auth()->user()->institute_id;
            $fee->payments()->save($payment);

            return true;
        }, 3);
        $this->reset(['payment_amount', 'reference', 'method']);
        $this->paid_on = $this->today();
        $this->paymentToken = (string) Str::uuid();
        session()->flash('fee_status', $created ? 'Payment recorded.' : 'This payment request was previously recorded; review its current status.');
    }

    public function startVoidFee(int $id): void
    {
        $fee = $this->fees()->findOrFail($id);
        Gate::authorize('update', $fee);
        $this->voidingFeeId = $fee->id;
        $this->fee_void_reason = '';
        $this->resetValidation();
    }

    public function voidFee(): void
    {
        $this->fee_void_reason = trim($this->fee_void_reason);
        $data = $this->validate(['fee_void_reason' => ['required', 'string', 'min:3', 'max:500']]);
        DB::transaction(function () use ($data) {
            $fee = $this->fees()->lockForUpdate()->findOrFail($this->voidingFeeId);
            Gate::authorize('update', $fee);
            if ($fee->voided_at) {
                throw ValidationException::withMessages(['fee_void_reason' => 'This fee is already voided.']);
            }
            if ($fee->payments()->whereNull('voided_at')->exists()) {
                throw ValidationException::withMessages(['fee_void_reason' => 'Void all recorded payments before voiding this fee.']);
            }
            $fee->forceFill(['voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => trim($data['fee_void_reason'])])->save();
        }, 3);
        $this->reset(['voidingFeeId', 'fee_void_reason']);
        session()->flash('fee_status', 'Fee assignment voided.');
    }

    public function cancelVoidFee(): void
    {
        $this->reset(['voidingFeeId', 'fee_void_reason']);
        $this->resetValidation('fee_void_reason');
    }

    public function startVoidPayment(int $id): void
    {
        $fee = $this->fees()->findOrFail($this->selectedFeeId);
        Gate::authorize('view', $fee);
        $payment = $fee->payments()->where('institute_id', auth()->user()->institute_id)->findOrFail($id);
        Gate::authorize('update', $payment);
        $this->voidingPaymentId = $payment->id;
        $this->payment_void_reason = '';
        $this->resetValidation();
    }

    public function voidPayment(): void
    {
        $this->payment_void_reason = trim($this->payment_void_reason);
        $data = $this->validate(['payment_void_reason' => ['required', 'string', 'min:3', 'max:500']]);
        DB::transaction(function () use ($data) {
            $fee = $this->fees()->lockForUpdate()->findOrFail($this->selectedFeeId);
            Gate::authorize('update', $fee);
            $payment = $fee->payments()->where('institute_id', auth()->user()->institute_id)
                ->lockForUpdate()->findOrFail($this->voidingPaymentId);
            Gate::authorize('update', $payment);
            if ($fee->voided_at || $payment->voided_at) {
                throw ValidationException::withMessages(['payment_void_reason' => 'This fee or payment is already voided.']);
            }
            $payment->forceFill(['voided_at' => now(), 'voided_by' => auth()->id(), 'void_reason' => trim($data['payment_void_reason'])])->save();
        }, 3);
        $this->reset(['voidingPaymentId', 'payment_void_reason']);
        session()->flash('fee_status', 'Payment voided. This does not issue a refund.');
    }

    public function cancelVoidPayment(): void
    {
        $this->reset(['voidingPaymentId', 'payment_void_reason']);
        $this->resetValidation('payment_void_reason');
    }

    public function closeFee(): void
    {
        $this->reset(['selectedFeeId', 'voidingPaymentId', 'payment_void_reason', 'payment_amount', 'reference', 'paid_on', 'method', 'paymentToken']);
        $this->resetValidation();
    }

    public function render()
    {
        abort_unless(in_array($this->filter, ['all', 'outstanding', 'overdue', 'paid', 'void'], true), 422);
        $paidSql = '(SELECT COALESCE(SUM(amount_cents), 0) FROM fee_payments WHERE fee_payments.student_fee_id = student_fees.id AND fee_payments.institute_id = student_fees.institute_id AND fee_payments.voided_at IS NULL)';
        $query = $this->fees()->with(['student', 'creator', 'voider'])->withSum(['payments as paid_cents' => fn (Builder $q) => $q->whereNull('voided_at')], 'amount_cents');
        if (in_array($this->filter, ['outstanding', 'overdue'], true)) {
            $query->whereNull('voided_at')->whereRaw($paidSql.' < student_fees.amount_cents');
            if ($this->filter === 'overdue') {
                $query->whereDate('due_on', '<', $this->today());
            }
        } elseif ($this->filter === 'paid') {
            $query->whereNull('voided_at')->whereRaw($paidSql.' >= student_fees.amount_cents');
        } elseif ($this->filter === 'void') {
            $query->whereNotNull('voided_at');
        }
        $selected = $this->selectedFeeId === null ? null : $this->fees()->with(['student', 'creator', 'voider', 'payments.creator', 'payments.voider'])->findOrFail($this->selectedFeeId);
        if ($selected) {
            Gate::authorize('view', $selected);
        }
        $voidingFee = $this->voidingFeeId === null ? null : $this->fees()->with('student')->findOrFail($this->voidingFeeId);
        if ($voidingFee) {
            Gate::authorize('view', $voidingFee);
        }
        $voidingPayment = $this->voidingPaymentId === null ? null : $selected?->payments->firstWhere('id', $this->voidingPaymentId);
        if ($this->voidingPaymentId !== null) {
            abort_unless($voidingPayment, 404);
            Gate::authorize('view', $voidingPayment);
        }

        return view('livewire.institute-admin.manage-fees', [
            'fees' => $query->orderBy('due_on')->orderBy('id')->paginate(10),
            'students' => Student::where('institute_id', auth()->user()->institute_id)->orderBy('name')->get(),
            'structures' => FeeStructure::where('institute_id', auth()->user()->institute_id)->orderBy('name')->get(),
            'selectedFee' => $selected,
            'voidingFee' => $voidingFee,
            'voidingPayment' => $voidingPayment,
            'today' => $this->today(),
            'timezone' => auth()->user()->institute->timezone ?? config('app.timezone'),
        ]);
    }
}
