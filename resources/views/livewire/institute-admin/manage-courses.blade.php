<div>
    @if (session('course_status')) <div class="alert alert-success" role="status">{{ session('course_status') }}</div> @endif
    @if (session('course_error')) <div class="alert alert-warning" role="alert">{{ session('course_error') }}</div> @endif
    <div class="d-flex justify-content-end mb-3"><button type="button" class="btn btn-primary" wire:click="create">Add course</button></div>
    @if ($showForm)
        <x-card :title="$editingId ? 'Edit course' : 'Add course'" class="mb-4">
            <form wire:submit="save">
                <x-form-input name="name" label="Course name" wire:model="name" maxlength="255" required />
                <div class="mb-3">
                    <label class="form-label fw-semibold small" for="description">Description (optional)</label>
                    <textarea id="description" class="form-control @error('description') is-invalid @enderror" wire:model="description" maxlength="2000" rows="3"></textarea>
                    @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Save</button>
                <button class="btn btn-outline-secondary" type="button" wire:click="cancel">Cancel</button>
            </form>
        </x-card>
    @endif
    <x-card title="Courses">
        <x-table>
            <thead><tr><th scope="col">Name</th><th scope="col">Description</th><th scope="col">Batches</th><th scope="col">Actions</th></tr></thead>
            <tbody>
                @forelse ($courses as $course)
                    <tr wire:key="course-{{ $course->id }}">
                        <td>{{ $course->name }}</td><td>{{ $course->description ?: '—' }}</td><td>{{ $course->batches_count }}</td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-sm btn-outline-primary" wire:click="edit({{ $course->id }})">Edit</button>
                            <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $course->id }})" wire:confirm="Delete this course?">Delete</button>
                        </td>
                    </tr>
                @empty <tr><td colspan="4" class="text-muted-portal py-4">No courses yet.</td></tr> @endforelse
            </tbody>
        </x-table>
        <div class="mt-3">{{ $courses->links() }}</div>
    </x-card>
</div>
