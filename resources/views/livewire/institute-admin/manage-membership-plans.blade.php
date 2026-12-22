<div>
    @if (session('plan_status')) <div class="alert alert-success" role="status">{{ session('plan_status') }}</div> @endif
    @if (session('plan_error')) <div class="alert alert-warning" role="alert">{{ session('plan_error') }}</div> @endif
    @if (! $currency)
        <div class="alert alert-info d-flex flex-wrap align-items-end gap-3">
            <div class="flex-grow-1"><strong>Set a currency to create membership plans.</strong><div class="small">This avoids mixing prices across currencies.</div></div>
            <form wire:submit="saveCurrency" class="d-flex align-items-end gap-2">
                <div><label class="form-label small fw-semibold mb-1" for="new-plan-currency">Currency</label><input id="new-plan-currency" class="form-control @error('newCurrency') is-invalid @enderror" wire:model="newCurrency" maxlength="3" placeholder="INR" aria-label="Currency" required></div>
                <button class="btn btn-primary" type="submit">Save currency</button>
            </form>
        </div>
    @endif
    <div class="d-flex justify-content-end mb-3"><button type="button" class="btn btn-primary" wire:click="create" @disabled(! $currency && ! $editingId)>Add plan</button></div>
    @if ($showForm)
        <x-card :title="$editingId ? 'Edit membership plan' : 'Add membership plan'" class="mb-4">
            <form wire:submit="save">
                <div class="row">
                    <div class="col-md-6"><x-form-input name="name" label="Plan name" wire:model="name" maxlength="255" required /></div>
                    <div class="col-md-6">
                        <x-form-input name="duration_days" label="Duration in days" type="number" wire:model="duration_days" min="1" max="3650" required />
                        <div class="d-flex flex-wrap gap-2 mt-n2 mb-3" aria-label="Duration presets">
                            <button type="button" class="btn btn-sm {{ $duration_days === '30' ? 'btn-primary' : 'btn-outline-secondary' }}" wire:click="$set('duration_days', '30')">30 days <span class="text-nowrap">· Monthly</span></button>
                            <button type="button" class="btn btn-sm {{ $duration_days === '90' ? 'btn-primary' : 'btn-outline-secondary' }}" wire:click="$set('duration_days', '90')">90 days <span class="text-nowrap">· Quarterly</span></button>
                            <button type="button" class="btn btn-sm {{ $duration_days === '365' ? 'btn-primary' : 'btn-outline-secondary' }}" wire:click="$set('duration_days', '365')">365 days <span class="text-nowrap">· Yearly</span></button>
                        </div>
                    </div>
                    <div class="col-md-6"><x-form-input name="price" :label="'Price ('.($editingPlan?->currency ?? $currency ?? 'currency not set').')'" type="number" wire:model="price" min="0" max="9999999999.99" step="0.01" :disabled="! $currency && ! $editingId" required /></div>
                </div>
                <p class="small text-muted-portal">The currency is fixed when a plan is created. Existing memberships retain their original price and duration.</p>
                <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Save</button>
                <button class="btn btn-outline-secondary" type="button" wire:click="cancel">Cancel</button>
            </form>
        </x-card>
    @endif
    <x-card title="Membership plans">
        <x-table><thead><tr><th scope="col">Name</th><th scope="col">Duration</th><th scope="col">Price</th><th scope="col">Assignments</th><th scope="col">Actions</th></tr></thead><tbody>
            @forelse ($plans as $plan)
                <tr wire:key="plan-{{ $plan->id }}"><td>{{ $plan->name }}</td><td>{{ $plan->duration_days }} days</td><td>{{ $plan->currency }} {{ $plan->price }}</td><td>{{ $plan->memberships_count }}</td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="edit({{ $plan->id }})">Edit</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $plan->id }})" wire:confirm="Delete this plan?">Delete</button>
                    </td></tr>
            @empty <tr><td colspan="5" class="text-muted-portal py-4">No membership plans yet.</td></tr> @endforelse
        </tbody></x-table>
        <div class="mt-3">{{ $plans->links() }}</div>
    </x-card>
</div>
