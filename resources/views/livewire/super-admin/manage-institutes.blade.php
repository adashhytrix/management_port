<div>
    @if (session('institute_status'))<div class="alert alert-success" role="status">{{ session('institute_status') }}</div>@endif
    <x-card title="Registered institutes">
        <x-table>
            <thead><tr><th scope="col">Institute</th><th scope="col">Type</th><th scope="col">Status</th><th scope="col">Created</th><th scope="col">Action</th></tr></thead>
            <tbody>
                @forelse ($institutes as $institute)
                    <tr wire:key="institute-{{ $institute->id }}">
                        <td class="fw-semibold">{{ $institute->name }}</td><td>{{ $institute->type?->label() ?? 'Not set' }}</td>
                        <td><span class="badge {{ $institute->is_active ? 'text-bg-success' : 'text-bg-secondary' }}">{{ $institute->is_active ? 'Active' : 'Inactive' }}</span></td>
                        <td>{{ $institute->created_at->format('M j, Y') }}</td>
                        <td><button type="button" class="btn btn-sm btn-outline-secondary" wire:click="setActive({{ $institute->id }}, {{ $institute->is_active ? 'false' : 'true' }})" wire:confirm="{{ $institute->is_active ? 'Deactivate this institute? Its users will lose access while it is inactive.' : 'Activate this institute?' }}">{{ $institute->is_active ? 'Deactivate' : 'Activate' }}</button></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted-portal py-4">No institutes registered yet.</td></tr>
                @endforelse
            </tbody>
        </x-table>
        <div class="mt-3">{{ $institutes->links() }}</div>
    </x-card>
</div>
