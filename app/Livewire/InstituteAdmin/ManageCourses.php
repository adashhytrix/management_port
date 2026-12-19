<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\Course;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class ManageCourses extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Locked]
    public ?int $editingId = null;

    public bool $showForm = false;

    public string $name = '';

    public string $description = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', Course::class);
    }

    private function courses(): Builder
    {
        return Course::query()->where('institute_id', auth()->user()->institute_id);
    }

    public function create(): void
    {
        Gate::authorize('create', Course::class);
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $course = $this->courses()->findOrFail($id);
        Gate::authorize('update', $course);
        $this->resetForm();
        $this->editingId = $course->id;
        $this->name = $course->name;
        $this->description = $course->description ?? '';
        $this->showForm = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $course = $this->editingId === null ? null : $this->courses()->findOrFail($this->editingId);
        Gate::authorize($course ? 'update' : 'create', $course ?? Course::class);
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['description'] = $data['description'] === '' ? null : $data['description'];
        if ($course) {
            $course->update($data);
        } else {
            auth()->user()->institute->courses()->create($data);
        }
        $this->resetForm();
        $this->resetPage();
        session()->flash('course_status', 'Course saved.');
    }

    public function delete(int $id): void
    {
        $deleted = DB::transaction(function () use ($id) {
            $course = $this->courses()->lockForUpdate()->findOrFail($id);
            Gate::authorize('delete', $course);
            if ($course->batches()->exists()) {
                return false;
            }
            $course->delete();

            return true;
        });
        if (! $deleted) {
            session()->flash('course_error', 'Remove this course’s batches before deleting it.');

            return;
        }
        if ($this->editingId === $id) {
            $this->resetForm();
        }
        $this->resetPage();
        session()->flash('course_status', 'Course deleted.');
    }

    private function resetForm(): void
    {
        $this->reset(['editingId', 'showForm', 'name', 'description']);
        $this->resetValidation();
    }

    public function render()
    {
        return view('livewire.institute-admin.manage-courses', [
            'courses' => $this->courses()->withCount('batches')->orderBy('name')->orderBy('id')->paginate(10),
        ]);
    }
}
