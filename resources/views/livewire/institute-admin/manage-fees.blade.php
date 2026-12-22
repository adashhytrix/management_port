<div>
    @if (session('fee_status')) <div class="alert alert-success" role="status">{{ session('fee_status') }}</div> @endif
    <x-card title="Assign a fee" class="mb-4">
        <form wire:submit="assign">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold small" for="student_id">{{ auth()->user()->institute->memberLabel(false) }}</label>
                    <select id="student_id" class="form-select @error('student_id') is-invalid @enderror" wire:model="student_id" required>
                        <option value="">Select a {{ Str::lower(auth()->user()->institute->memberLabel(false)) }}</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->name }} ({{ $student->id }})</option>@endforeach
                    </select>
                    @error('student_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label fw-semibold small" for="fee_structure_id">Fee structure</label>
                    <select id="fee_structure_id" class="form-select @error('fee_structure_id') is-invalid @enderror" wire:model="fee_structure_id" required>
                        <option value="">Select a fee</option>@foreach ($structures as $structure)<option value="{{ $structure->id }}">{{ $structure->name }} — {{ $structure->currency }} {{ \App\Support\Money::format($structure->amount_cents) }}</option>@endforeach
                    </select>
                    @error('fee_structure_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4"><x-form-input name="due_on" label="Due date" type="date" wire:model="due_on" required /></div>
            </div>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Assign fee</button>
        </form>
    </x-card>

    @if ($voidingFee)
        <x-card title="Void fee assignment" class="mb-4">
            <p>Fee #{{ $voidingFee->id }}: {{ $voidingFee->fee_name }} for {{ $voidingFee->student->name }} — {{ $voidingFee->currency }} {{ \App\Support\Money::format($voidingFee->amount_cents) }}</p>
            <p class="small text-muted-portal">Only a fee with no active payments can be voided. The record and reason are retained.</p>
            <form wire:submit="voidFee">
                <x-form-input name="fee_void_reason" label="Reason" wire:model="fee_void_reason" minlength="3" maxlength="500" required />
                <button type="submit" class="btn btn-danger" wire:confirm="Void this fee assignment?" wire:loading.attr="disabled">Void fee</button>
                <button type="button" class="btn btn-outline-secondary" wire:click="cancelVoidFee">Cancel</button>
            </form>
        </x-card>
    @endif

    @if ($selectedFee)
        @php
            $selectedPaid = (int) $selectedFee->payments->whereNull('voided_at')->sum('amount_cents');
            $selectedBalance = $selectedFee->amount_cents - $selectedPaid;
        @endphp
        <x-card :title="'Payments: '.$selectedFee->fee_name.' (#'.$selectedFee->id.')'" class="mb-4">
            <p>{{ $selectedFee->student->name }} @if($selectedFee->student->trashed()) <span class="badge text-bg-secondary">Deleted</span> @endif
                · {{ $selectedFee->currency }} {{ \App\Support\Money::format($selectedFee->amount_cents) }}
                · Paid {{ \App\Support\Money::format($selectedPaid) }}
                · @if($selectedFee->voided_at) Voided @else Outstanding {{ \App\Support\Money::format($selectedBalance) }} @endif
            </p>
            <p class="small text-muted-portal">Assigned by {{ $selectedFee->creator->displayName() }} at {{ $selectedFee->created_at->copy()->timezone($timezone)->format('Y-m-d H:i T') }}.
                @if($selectedFee->voided_at) Voided by {{ $selectedFee->voider->displayName() }} at {{ $selectedFee->voided_at->copy()->timezone($timezone)->format('Y-m-d H:i T') }}: {{ $selectedFee->void_reason }} @endif
            </p>
            @if (! $selectedFee->voided_at && $selectedBalance > 0)
                <form wire:submit="recordPayment" class="border rounded p-3 mb-4">
                    <p class="small text-muted-portal">Record money already received; no payment is processed by this application.</p>
                    <div class="row">
                        <div class="col-md-3"><x-form-input name="payment_amount" :label="'Amount ('.$selectedFee->currency.')'" type="number" wire:model="payment_amount" min="0.01" max="9999999999.99" step="0.01" required /></div>
                        <div class="col-md-3"><x-form-input name="paid_on" label="Payment date" type="date" wire:model="paid_on" :max="$today" required /></div>
                        <div class="col-md-3 mb-3">
                            <label for="method" class="form-label fw-semibold small">Method</label>
                            <select id="method" class="form-select @error('method') is-invalid @enderror" wire:model="method" required>
                                <option value="cash">Cash</option><option value="bank_transfer">Bank transfer</option><option value="other">Other</option>
                            </select>
                            @error('method') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-3"><x-form-input name="reference" label="Reference (optional)" wire:model="reference" maxlength="255" /></div>
                    </div>
                    <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Record payment</button>
                </form>
            @endif
            @if ($voidingPayment)
                <form wire:submit="voidPayment" class="border rounded p-3 mb-4">
                    <p>Payment #{{ $voidingPayment->id }}: {{ $selectedFee->currency }} {{ \App\Support\Money::format($voidingPayment->amount_cents) }}, received {{ $voidingPayment->paid_on->format('Y-m-d') }}.</p>
                    <p class="small text-muted-portal">Voiding corrects this record and does not issue a refund.</p>
                    <x-form-input name="payment_void_reason" label="Reason for voiding payment" wire:model="payment_void_reason" minlength="3" maxlength="500" required />
                    <button type="submit" class="btn btn-danger" wire:confirm="Void this payment record?" wire:loading.attr="disabled">Void payment</button>
                    <button type="button" class="btn btn-outline-secondary" wire:click="cancelVoidPayment">Cancel</button>
                </form>
            @endif
            <x-table><thead><tr><th scope="col">Date</th><th scope="col">Amount</th><th scope="col">Method / reference</th><th scope="col">Recorded by</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
                @forelse ($selectedFee->payments->sortByDesc('id') as $payment)
                    <tr wire:key="payment-{{ $payment->id }}">
                        <td>{{ $payment->paid_on->format('Y-m-d') }}</td><td>{{ $selectedFee->currency }} {{ \App\Support\Money::format($payment->amount_cents) }}</td>
                        <td>{{ str_replace('_', ' ', ucfirst($payment->method)) }}@if($payment->reference) — {{ $payment->reference }} @endif</td>
                        <td>{{ $payment->creator->displayName() }}<small class="d-block">{{ $payment->created_at->copy()->timezone($timezone)->format('Y-m-d H:i T') }}</small></td>
                        <td>@if($payment->voided_at) Voided by {{ $payment->voider->displayName() }} at {{ $payment->voided_at->copy()->timezone($timezone)->format('Y-m-d H:i T') }}: {{ $payment->void_reason }} @else Recorded @endif</td>
                        <td><a class="btn btn-sm btn-outline-secondary" href="{{ route('documents.receipt', $payment->id) }}">PDF receipt</a> @if(! $payment->voided_at && ! $selectedFee->voided_at)<button type="button" class="btn btn-sm btn-outline-danger" wire:click="startVoidPayment({{ $payment->id }})">Void</button>@endif</td>
                    </tr>
                @empty <tr><td colspan="6" class="text-muted-portal">No payment records yet.</td></tr> @endforelse
            </tbody></x-table>
            <button type="button" class="btn btn-outline-secondary mt-3" wire:click="closeFee">Close payments</button>
        </x-card>
    @endif

    <x-card title="Fee assignments and balances" id="fee-balances" class="sidebar-anchor">
        <div class="mb-3">
            <label for="fee-filter" class="form-label fw-semibold small">Filter</label>
            <select id="fee-filter" class="form-select" wire:model.live="filter">
                <option value="all">All</option><option value="outstanding">Outstanding</option><option value="overdue">Overdue</option><option value="paid">Paid</option><option value="void">Voided</option>
            </select>
        </div>
        <x-table><thead><tr><th scope="col">{{ auth()->user()->institute->memberLabel(false) }}</th><th scope="col">Fee</th><th scope="col">Due</th><th scope="col">Amount</th><th scope="col">Paid</th><th scope="col">Outstanding</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead><tbody>
            @forelse ($fees as $fee)
                @php
                    $paid = (int) ($fee->paid_cents ?? 0);
                    $balance = $fee->amount_cents - $paid;
                    $due = $fee->due_on->format('Y-m-d');
                    $status = $fee->voided_at ? 'Voided' : ($balance <= 0 ? 'Paid' : ($due < $today ? 'Overdue' : ($due === $today ? 'Due today' : 'Upcoming')));
                @endphp
                <tr wire:key="fee-{{ $fee->id }}">
                    <td>{{ $fee->student->name }} @if($fee->student->trashed()) <span class="badge text-bg-secondary">Deleted</span> @endif</td>
                    <td>{{ $fee->fee_name }} <span class="small text-muted-portal">#{{ $fee->id }}</span></td><td>{{ $due }}</td>
                    <td>{{ $fee->currency }} {{ \App\Support\Money::format($fee->amount_cents) }}</td>
                    <td>{{ $fee->currency }} {{ \App\Support\Money::format($paid) }}</td>
                    <td>@if($fee->voided_at) — @else {{ $fee->currency }} {{ \App\Support\Money::format($balance) }} @endif</td>
                    <td>{{ $status }} @if($fee->voided_at)<small class="d-block">By {{ $fee->voider->displayName() }}: {{ $fee->void_reason }}</small>@endif</td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="selectFee({{ $fee->id }})">Payments</button>
                        @if(! $fee->voided_at)<button type="button" class="btn btn-sm btn-outline-danger" wire:click="startVoidFee({{ $fee->id }})">Void fee</button>@endif
                    </td>
                </tr>
            @empty <tr><td colspan="8" class="text-muted-portal py-4">No matching fee assignments.</td></tr> @endforelse
        </tbody></x-table>
        <div class="mt-3">{{ $fees->links() }}</div>
    </x-card>
</div>
