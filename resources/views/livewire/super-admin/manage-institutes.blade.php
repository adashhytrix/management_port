<div>
    @if (session('institute_status'))<div class="alert alert-success" role="status">{{ session('institute_status') }}</div>@endif
    <div class="d-flex justify-content-end mb-3"><button type="button" class="btn btn-primary" wire:click="create"><i class="bi bi-plus-lg me-2" aria-hidden="true"></i>Add Institute</button></div>
    @if ($showForm)
        <x-card title="Add institute" class="mb-4">
            <form wire:submit="save">
                <div class="row">
                    <div class="col-md-6"><x-form-input name="institute" label="Institute name" wire:model="institute" maxlength="150" required /></div>
                    <div class="col-md-6 mb-3"><label class="form-label fw-semibold small" for="type">Institute type</label><select id="type" wire:model="type" class="form-select @error('type') is-invalid @enderror" required><option value="">Select a type</option>@foreach ($types as $instituteType)<option value="{{ $instituteType->value }}">{{ $instituteType->label() }}</option>@endforeach</select>@error('type')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><x-form-input name="name" label="Administrator name" wire:model="name" maxlength="255" required /></div>
                    <div class="col-md-6"><x-form-input name="email" label="Administrator email" type="email" wire:model="email" maxlength="255" required /></div>
                    <div class="col-md-6"><x-form-input name="password" label="Password" type="password" wire:model="password" minlength="12" maxlength="72" autocomplete="new-password" required /></div>
                    <div class="col-md-6"><x-form-input name="password_confirmation" label="Confirm password" type="password" wire:model="password_confirmation" minlength="12" maxlength="72" autocomplete="new-password" required /></div>
                </div>
                <div class="d-flex justify-content-end gap-2"><button type="button" class="btn btn-outline-secondary" wire:click="$set('showForm', false)">Cancel</button><button type="submit" class="btn btn-primary">Create institute</button></div>
            </form>
        </x-card>
    @endif
    @if ($editingId)
        <x-card title="Edit institute" class="mb-4">
            <form wire:submit="saveEdit">
                <div class="row">
                    <div class="col-md-6"><x-form-input name="editName" label="Institute name" wire:model="editName" maxlength="150" required /></div>
                    <div class="col-md-6 mb-3"><label class="form-label fw-semibold small" for="editType">Institute type</label><select id="editType" wire:model="editType" class="form-select @error('editType') is-invalid @enderror" required><option value="">Select a type</option>@foreach ($types as $instituteType)<option value="{{ $instituteType->value }}">{{ $instituteType->label() }}</option>@endforeach</select>@error('editType')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-md-6"><x-form-input name="editContactEmail" label="Contact email" type="email" wire:model="editContactEmail" maxlength="255" /></div>
                    <div class="col-md-6"><x-form-input name="editPhone" label="Phone" wire:model="editPhone" maxlength="40" /></div>
                    <div class="col-md-6"><x-form-input name="editWebsite" label="Website" type="url" wire:model="editWebsite" maxlength="255" placeholder="https://example.com" /></div>
                    <div class="col-md-3"><x-form-input name="editTimezone" label="Timezone" wire:model="editTimezone" maxlength="64" placeholder="Asia/Kolkata" /></div>
                    <div class="col-md-3"><x-form-input name="editCurrency" label="Currency" wire:model="editCurrency" maxlength="3" placeholder="INR" /></div>
                    <div class="col-12 mb-3"><label class="form-label fw-semibold small" for="editAddress">Address</label><textarea id="editAddress" wire:model="editAddress" class="form-control @error('editAddress') is-invalid @enderror" maxlength="2000" rows="3"></textarea>@error('editAddress')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="col-12 mb-3"><div class="form-check form-switch"><input class="form-check-input" type="checkbox" id="editActive" wire:model="editActive"><label class="form-check-label" for="editActive">Institute is active</label></div></div>
                </div>
                <div class="d-flex justify-content-end gap-2"><button type="button" class="btn btn-outline-secondary" wire:click="cancelEdit">Cancel</button><button type="submit" class="btn btn-primary">Save changes</button></div>
            </form>
        </x-card>
    @endif
    <div class="d-flex flex-wrap gap-2 mb-3" aria-label="Filter institutes by status">
        @foreach (['all' => 'All institutes', 'active' => 'Active', 'inactive' => 'Inactive'] as $value => $label)
            <a class="btn btn-sm {{ $status === $value ? 'btn-primary' : 'btn-outline-secondary' }}" href="{{ route('super-admin.institutes', $value === 'all' ? [] : ['status' => $value]) }}" @if ($status === $value) aria-current="page" @endif>{{ $label }}</a>
        @endforeach
    </div>
    <x-card title="Registered institutes">
        <x-table>
            <thead><tr><th scope="col">Institute</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Created</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse ($institutes as $institute)
                    <tr id="institute-{{ $institute->id }}" wire:key="institute-{{ $institute->id }}">
                        <td class="fw-semibold">{{ $institute->name }}</td><td>{{ $institute->type?->label() ?? 'Not set' }}</td>
                        <td><span class="badge {{ $institute->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $institute->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>{{ $institute->created_at->format('M j, Y') }}</td>
                        <td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-primary me-1" wire:click="edit({{ $institute->id }})">Edit</button><button type="button" class="btn btn-sm btn-outline-secondary" wire:click="setActive({{ $institute->id }}, {{ $institute->is_active ? 'false' : 'true' }})" wire:confirm="{{ $institute->is_active ? 'Deactivate this institute? Its users will lose access while it is inactive.' : 'Activate this institute?' }}">{{ $institute->is_active ? 'Deactivate' : 'Activate' }}</button></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted-portal py-4">No institutes registered yet.</td></tr>
                @endforelse
            </tbody>
        </x-table>
        <div class="mt-3">{{ $institutes->links() }}</div>
    </x-card>
</div>
