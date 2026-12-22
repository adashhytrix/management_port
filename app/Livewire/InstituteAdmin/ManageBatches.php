<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\Batch;
use App\Models\Course;
use App\Models\Student;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ManageBatches extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $editingId = null;

    #[Locked]
    public ?int $selectedBatchId = null;

    public bool $showForm = false;

    public string $name = '';

    public string $course_id = '';

    public string $schedule = '';

    public string $starts_on = '';

    public string $ends_on = '';

    public string $student_id = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', Batch::class);
    }

    private function batches(): Builder
    {
        return Batch::query()->where('institute_id', auth()->user()->institute_id);
    }

    public function create(): void
    {
        Gate::authorize('create', Batch::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $batch = $this->batches()->findOrFail($id);
        Gate::authorize('update', $batch);
        $this->resetForm();
        $this->editingId = $batch->id;
        $this->name = $batch->name;
        $this->course_id = (string) $batch->course_id;
        $this->schedule = $batch->schedule ?? '';
        $this->starts_on = $batch->starts_on?->format('Y-m-d') ?? '';
        $this->ends_on = $batch->ends_on?->format('Y-m-d') ?? '';
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $batch = $this->editingId === null ? null : $this->batches()->findOrFail($this->editingId);
        Gate::authorize($batch ? 'update' : 'create', $batch ?? Batch::class);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'course_id' => ['required', 'integer', Rule::exists('courses', 'id')->where('institute_id', auth()->user()->institute_id)],
            'schedule' => ['nullable', 'string', 'max:255'],
            'starts_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31', Rule::when($this->starts_on !== '', ['after_or_equal:starts_on'])],
        ]);
        foreach (['schedule', 'starts_on', 'ends_on'] as $field) {
            $data[$field] = $data[$field] === '' ? null : $data[$field];
        }
        DB::transaction(function () use ($data, $batch) {
            $course = Course::query()->where('institute_id', auth()->user()->institute_id)
                ->lockForUpdate()->findOrFail($data['course_id']);
            Gate::authorize('view', $course);
            if ($batch) {
                $batch = $this->batches()->lockForUpdate()->findOrFail($batch->id);
                Gate::authorize('update', $batch);
                $batch->update($data);
            } else {
                auth()->user()->institute->batches()->create($data);
            }
        });
        $this->resetForm();
        $this->resetPage();
        session()->flash('batch_status', 'Batch saved.');
    }

    public function delete(int $id): void
    {
        $deleted = DB::transaction(function () use ($id) {
            $batch = $this->batches()->lockForUpdate()->findOrFail($id);
            Gate::authorize('delete', $batch);
            if (DB::table('batch_student')->where('batch_id', $batch->id)->exists()) {
                return false;
            }
            $batch->delete();

            return true;
        });
        if (! $deleted) {
            session()->flash('batch_error', 'Remove all student assignments before deleting this batch.');

            return;
        }
        if ($this->editingId === $id) {
            $this->resetForm();
        }
        if ($this->selectedBatchId === $id) {
            $this->selectedBatchId = null;
        }
        $this->resetPage();
        session()->flash('batch_status', 'Batch deleted.');
    }

    public function selectBatch(int $id): void
    {
        $batch = $this->batches()->findOrFail($id);
        Gate::authorize('view', $batch);
        $this->selectedBatchId = $batch->id;
        $this->student_id = '';
        $this->resetValidation();
    }

    public function assign(): void
    {
        $this->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')
                ->where('institute_id', auth()->user()->institute_id)->whereNull('deleted_at')],
        ]);
        DB::transaction(function () {
            $batch = $this->batches()->lockForUpdate()->findOrFail($this->selectedBatchId);
            Gate::authorize('update', $batch);
            $student = Student::query()->where('institute_id', auth()->user()->institute_id)
                ->lockForUpdate()->findOrFail($this->student_id);
            Gate::authorize('view', $student);
            if ($batch->students()->where('students.id', $student->id)->exists()) {
                throw ValidationException::withMessages(['student_id' => 'This student/member is already assigned to the batch.']);
            }
            $batch->students()->attach($student->id, [
                'institute_id' => auth()->user()->institute_id,
                'organization_id' => auth()->user()->organization_id ?? auth()->user()->institute_id,
            ]);
        });
        $this->student_id = '';
        session()->flash('batch_status', 'Student/member assigned to batch.');
    }

    public function unassign(int $studentId): void
    {
        DB::transaction(function () use ($studentId) {
            $batch = $this->batches()->lockForUpdate()->findOrFail($this->selectedBatchId);
            Gate::authorize('update', $batch);
            $student = Student::withTrashed()->where('institute_id', auth()->user()->institute_id)->findOrFail($studentId);
            Gate::authorize('view', $student);
            abort_unless($batch->students()->withTrashed()->where('students.id', $student->id)->exists(), 404);
            $batch->students()->detach($student->id);
        });
        session()->flash('batch_status', 'Student/member removed from batch.');
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'showForm', 'name', 'course_id', 'schedule', 'starts_on', 'ends_on']);
        $this->resetValidation();
    }

    public function render()
    {
        $batch = $this->selectedBatchId === null ? null : $this->batches()->findOrFail($this->selectedBatchId);
        if ($batch) {
            Gate::authorize('view', $batch);
        }

        return view('livewire.institute-admin.manage-batches', [
            'batches' => $this->batches()->with('course')->orderBy('name')->orderBy('id')->paginate(10),
            'courses' => Course::where('institute_id', auth()->user()->institute_id)->orderBy('name')->get(),
            'students' => Student::where('institute_id', auth()->user()->institute_id)->orderBy('name')->get(),
            'selectedBatch' => $batch,
            'assignedStudents' => $batch ? $batch->students()->withTrashed()->where('students.institute_id', auth()->user()->institute_id)->orderBy('students.name')->get() : collect(),
        ]);
    }
}
