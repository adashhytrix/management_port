<div>
    <div class="mb-4">
        <label for="document-search" class="form-label fw-semibold">Search students / members by name</label>
        <input id="document-search" type="search" class="form-control" wire:model.live.debounce.300ms="search" maxlength="255">
    </div>
    <x-card title="Printable ID cards" class="mb-4">
        <p class="small text-muted-portal">Cards use current student and institute information and are available for active records only.</p>
        <x-table><thead><tr><th scope="col">{{ auth()->user()->institute->memberLabel(false) }}</th><th scope="col">ID</th><th scope="col">Action</th></tr></thead><tbody>
            @forelse ($students as $student)
                <tr wire:key="document-student-{{ $student->id }}"><td>{{ $student->name }}</td><td>{{ $student->id }}</td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('documents.card', $student->id) }}" target="_blank" rel="noopener">Open printable card</a></td></tr>
            @empty <tr><td colspan="3">No matching students or members.</td></tr> @endforelse
        </tbody></x-table>
        <div class="mt-3">{{ $students->links() }}</div>
    </x-card>
    <x-card title="Payment receipts" id="payment-receipts" class="sidebar-anchor">
        <p class="small text-muted-portal">Receipts use current names; voided payments are marked void. Downloaded copies cannot update when a payment is later voided.</p>
        <x-table><thead><tr><th scope="col">{{ auth()->user()->institute->memberLabel(false) }}</th><th scope="col">Fee</th><th scope="col">Payment</th><th scope="col">Status</th><th scope="col">Action</th></tr></thead><tbody>
            @forelse ($payments as $payment)
                <tr wire:key="document-payment-{{ $payment->id }}">
                    <td>{{ $payment->studentFee->student->name }} @if($payment->studentFee->student->trashed()) <span class="badge text-bg-secondary">Deleted</span> @endif</td>
                    <td>{{ $payment->studentFee->fee_name }}</td>
                    <td>{{ $payment->studentFee->currency }} {{ \App\Support\Money::format($payment->amount_cents) }} · {{ $payment->paid_on->format('Y-m-d') }}</td>
                    <td>{{ $payment->voided_at ? 'Voided' : 'Recorded' }}</td>
                    <td><a class="btn btn-sm btn-outline-primary" href="{{ route('documents.receipt', $payment->id) }}">Download PDF</a></td>
                </tr>
            @empty <tr><td colspan="5">No matching payments.</td></tr> @endforelse
        </tbody></x-table>
        <div class="mt-3">{{ $payments->links() }}</div>
    </x-card>
</div>
