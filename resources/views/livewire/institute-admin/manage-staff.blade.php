<div>
    @if (session('staff_status'))<div class="alert alert-success" role="status">{{ session('staff_status') }}</div>@endif
    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn btn-primary" wire:click="create"><i class="bi bi-person-plus me-2"></i>Add staff</button>
    </div>
    @if ($showForm)
        <x-card :title="$editingId ? 'Edit staff member' : 'Add staff member'" class="mb-4">
            <form wire:submit="save">
                <div class="row">
                    <div class="col-md-6"><x-form-input name="name" label="Full name" wire:model="name" autocomplete="name" required /></div>
                    <div class="col-md-6"><x-form-input name="email" label="Email address" type="email" wire:model="email" autocomplete="email" required /></div>
                    <div class="col-md-6"><x-form-input name="password" :label="$editingId ? 'New password (optional)' : 'Initial password'" type="password" wire:model="password" autocomplete="new-password" minlength="12" :required="!$editingId" /></div>
                    <div class="col-md-6"><x-form-input name="password_confirmation" label="Confirm password" type="password" wire:model="password_confirmation" autocomplete="new-password" minlength="12" :required="!$editingId" /></div>
                </div>
                <p class="small text-muted-portal">Passwords must contain at least 12 characters. Share initial credentials securely.</p>
                <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Save staff</button>
                <button class="btn btn-outline-secondary" type="button" wire:click="cancel">Cancel</button>
            </form>
        </x-card>
    @endif
    <x-card title="Staff accounts">
        <x-table>
            <thead><tr><th scope="col">Name</th><th scope="col">Email</th><th scope="col">Status</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($staffMembers as $staff)
                    <tr wire:key="staff-{{ $staff->id }}">
                        <td>{{ $staff->name }}</td><td>{{ $staff->email }}</td>
                        <td><span class="badge {{ $staff->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $staff->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary" wire:click="edit({{ $staff->id }})">Edit</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="setActive({{ $staff->id }}, {{ $staff->is_active ? 'false' : 'true' }})" wire:confirm="{{ $staff->is_active ? 'Deactivate' : 'Activate' }} this staff account?">{{ $staff->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted-portal py-4">No staff accounts yet.</td></tr>
                @endforelse
            </tbody>
        </x-table>
        <div class="mt-3">{{ $staffMembers->links() }}</div>
    </x-card>
</div>
