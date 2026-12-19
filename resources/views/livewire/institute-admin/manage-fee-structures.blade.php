<div>
    @if (session('structure_status')) <div class="alert alert-success" role="status">{{ session('structure_status') }}</div> @endif
    @if (session('structure_error')) <div class="alert alert-warning" role="alert">{{ session('structure_error') }}</div> @endif
    @if (! $currency) <div class="alert alert-info">Set an institute currency in <a href="{{ route('institute-admin.settings') }}">Settings</a> before creating fee structures.</div> @endif
    <div class="d-flex justify-content-end mb-3"><button type="button" class="btn btn-primary" wire:click="create">Add fee structure</button></div>
    @if ($showForm)
        <x-card :title="$editingId ? 'Edit fee structure' : 'Add fee structure'" class="mb-4">
            <form wire:submit="save">
                <div class="row">
                    <div class="col-md-6"><x-form-input name="name" label="Fee name" wire:model="name" maxlength="255" required /></div>
                    <div class="col-md-6"><x-form-input name="amount" :label="'Amount ('.($editingStructure?->currency ?? $currency ?? 'currency not set').')'" type="number" wire:model="amount" min="0.01" max="9999999999.99" step="0.01" required /></div>
                </div>
                <p class="small text-muted-portal">Currency is fixed when created. Existing assignments keep their original amount and name.</p>
                <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Save</button>
                <button class="btn btn-outline-secondary" type="button" wire:click="cancel">Cancel</button>
            </form>
        </x-card>
    @endif
    <x-card title="Fee structures">
        <x-table><thead><tr><th scope="col">Name</th><th scope="col">Amount</th><th scope="col">Assignments</th><th scope="col">Actions</th></tr></thead><tbody>
            @forelse ($structures as $structure)
                <tr wire:key="structure-{{ $structure->id }}"><td>{{ $structure->name }}</td><td>{{ $structure->currency }} {{ \App\Support\Money::format($structure->amount_cents) }}</td><td>{{ $structure->student_fees_count }}</td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="edit({{ $structure->id }})">Edit</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $structure->id }})" wire:confirm="Delete this fee structure?">Delete</button>
                    </td></tr>
            @empty <tr><td colspan="4" class="text-muted-portal py-4">No fee structures yet.</td></tr> @endforelse
        </tbody></x-table>
        <div class="mt-3">{{ $structures->links() }}</div>
    </x-card>
</div>
