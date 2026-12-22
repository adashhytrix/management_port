<div>
    @if (session('staff_status'))<div class="alert alert-success" role="status">{{ session('staff_status') }}</div>@endif
    <div class="d-flex justify-content-end mb-3">
        <button type="button" class="btn btn-primary" wire:click="create"><i class="bi bi-person-plus me-2"></i>Add staff</button>
    </div>
    <x-card title="Invite staff safely" class="mb-4">
        <form wire:submit="invite"><div class="row align-items-end g-3"><div class="col-md-5"><x-form-input name="invite_name" label="Full name" wire:model="invite_name" maxlength="255" required /></div><div class="col-md-5"><x-form-input name="invite_email" label="Email address" type="email" wire:model="invite_email" maxlength="255" required /></div><div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Create invite</button></div></div></form>
        <p class="small text-muted-portal mt-3 mb-0">Invites expire after 48 hours and can be accepted once. Share the link through a trusted channel; no initial password is stored or displayed.</p>
        @if ($latestInviteUrl)
            <div class="alert alert-info mt-3 mb-0"><strong>One-time invite link</strong><div class="text-break">{{ $latestInviteUrl }}</div><small>Copy it now. The raw token is not stored.</small></div>
        @endif
        @if ($invitations->isNotEmpty())
            <div class="mt-3">@foreach ($invitations as $invitation)<div class="d-flex justify-content-between align-items-center gap-2 py-2 border-top"><span><strong>{{ $invitation->email }}</strong><small class="d-block text-muted-portal">{{ $invitation->isOpen() ? 'Expires '.$invitation->expires_at->diffForHumans() : 'Revoked' }}</small></span>@if($invitation->isOpen())<button class="btn btn-sm btn-outline-danger" type="button" wire:click="revokeInvitation({{ $invitation->id }})">Revoke</button>@endif</div>@endforeach</div>
        @endif
    </x-card>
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
                        <td>{{ $staff->displayName() }}</td><td>{{ $staff->email }}</td>
                        <td><span class="badge {{ $staff->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $staff->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary" wire:click="edit({{ $staff->id }})">Edit</button>
                            <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="setActive({{ $staff->id }}, {{ $staff->is_active ? 'false' : 'true' }})" wire:confirm="{{ $staff->is_active ? 'Deactivate' : 'Activate' }} this staff account?">{{ $staff->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted-portal text-center py-4"><div class="mb-2">No staff accounts yet.</div><button type="button" class="btn btn-sm btn-primary" wire:click="create"><i class="bi bi-person-plus me-1" aria-hidden="true"></i>Add first staff member</button></td></tr>
                @endforelse
            </tbody>
        </x-table>
        <div class="mt-3">{{ $staffMembers->links() }}</div>
    </x-card>
</div>
