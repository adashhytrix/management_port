<div>
    @if (session('batch_status')) <div class="alert alert-success" role="status">{{ session('batch_status') }}</div> @endif
    @if (session('batch_error')) <div class="alert alert-warning" role="alert">{{ session('batch_error') }}</div> @endif
    <div class="d-flex justify-content-end mb-3"><button type="button" class="btn btn-primary" wire:click="create">Add batch</button></div>
    @if ($showForm)
        <x-card :title="$editingId ? 'Edit batch' : 'Add batch'" class="mb-4">
            <form wire:submit="save">
                <div class="row">
                    <div class="col-md-6"><x-form-input name="name" label="Batch name" wire:model="name" maxlength="255" required /></div>
                    <div class="col-md-6 mb-3">
                        <label for="course_id" class="form-label fw-semibold small">Course</label>
                        <select id="course_id" class="form-select @error('course_id') is-invalid @enderror" wire:model="course_id" required>
                            <option value="">Select a course</option>@foreach ($courses as $course)<option value="{{ $course->id }}">{{ $course->name }}</option>@endforeach
                        </select>
                        @error('course_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12"><x-form-input name="schedule" label="Schedule (optional)" wire:model="schedule" maxlength="255" placeholder="e.g. Mon / Wed, 9 AM" /></div>
                    <div class="col-md-6"><x-form-input name="starts_on" label="Start date (optional)" type="date" wire:model="starts_on" /></div>
                    <div class="col-md-6"><x-form-input name="ends_on" label="End date (optional)" type="date" wire:model="ends_on" /></div>
                </div>
                <button class="btn btn-primary" type="submit" wire:loading.attr="disabled">Save</button>
                <button class="btn btn-outline-secondary" type="button" wire:click="cancel">Cancel</button>
            </form>
        </x-card>
    @endif
    @if ($selectedBatch)
        <x-card :title="'Assignments: '.$selectedBatch->name" class="mb-4">
            <form wire:submit="assign" class="mb-3">
                <label for="batch_student_id" class="form-label fw-semibold small">{{ auth()->user()->institute->memberLabel(false) }}</label>
                <div class="d-flex gap-2">
                    <select id="batch_student_id" class="form-select @error('student_id') is-invalid @enderror" wire:model="student_id" required>
                        <option value="">Select a {{ Str::lower(auth()->user()->institute->memberLabel(false)) }}</option>@foreach ($students as $student)<option value="{{ $student->id }}">{{ $student->name }} ({{ $student->id }})</option>@endforeach
                    </select>
                    <button class="btn btn-primary text-nowrap" type="submit" wire:loading.attr="disabled">Assign</button>
                </div>
                @error('student_id') <div class="text-danger small mt-1" role="alert">{{ $message }}</div> @enderror
            </form>
            <x-table><thead><tr><th scope="col">{{ auth()->user()->institute->memberLabel(false) }}</th><th scope="col">Action</th></tr></thead><tbody>
                @forelse ($assignedStudents as $student)
                    <tr wire:key="assigned-{{ $student->id }}"><td>{{ $student->name }} @if($student->trashed()) <span class="badge text-bg-secondary">Deleted</span> @endif</td>
                        <td><button type="button" class="btn btn-sm btn-outline-danger" wire:click="unassign({{ $student->id }})" wire:confirm="Remove this assignment?">Remove</button></td></tr>
                @empty <tr><td colspan="2" class="text-muted-portal">No assignments yet.</td></tr> @endforelse
            </tbody></x-table>
        </x-card>
    @endif
    <x-card title="Batches">
        <x-table><thead><tr><th scope="col">Name</th><th scope="col">Course</th><th scope="col">Schedule</th><th scope="col">Dates</th><th scope="col">Actions</th></tr></thead><tbody>
            @forelse ($batches as $batch)
                <tr wire:key="batch-{{ $batch->id }}">
                    <td>{{ $batch->name }}</td><td>{{ $batch->course->name }}</td><td>{{ $batch->schedule ?: '—' }}</td>
                    <td>{{ $batch->starts_on?->format('Y-m-d') ?? '—' }} to {{ $batch->ends_on?->format('Y-m-d') ?? '—' }}</td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary" wire:click="selectBatch({{ $batch->id }})">Assignments</button>
                        <button type="button" class="btn btn-sm btn-outline-primary" wire:click="edit({{ $batch->id }})">Edit</button>
                        <button type="button" class="btn btn-sm btn-outline-danger" wire:click="delete({{ $batch->id }})" wire:confirm="Delete this batch?">Delete</button>
                    </td>
                </tr>
            @empty <tr><td colspan="5" class="text-muted-portal py-4">No batches yet.</td></tr> @endforelse
        </tbody></x-table>
        <div class="mt-3">{{ $batches->links() }}</div>
    </x-card>
</div>
