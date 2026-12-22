<?php

namespace App\Livewire\Attendance;

use App\Enums\AttendanceStatus;
use App\Models\Attendance;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class DailyAttendance extends Component
{
    public string $date = '';

    public string $search = '';

    public array $marks = [];

    #[Locked]
    public string $loadedDate = '';

    #[Locked]
    public string $loadedSearch = '';

    #[Locked]
    public int $pageNumber = 1;

    #[Locked]
    public int $lastPage = 1;

    #[Locked]
    public int $total = 0;

    #[Locked]
    public array $roster = [];

    #[Locked]
    public array $originalMarks = [];

    #[Locked]
    public array $forcedKeys = [];

    public function boot(): void
    {
        Gate::authorize('viewAny', Attendance::class);
    }

    public function mount(): void
    {
        $this->date = $this->today();
        $this->loadRoster();
    }

    private function today(): string
    {
        return CarbonImmutable::now(auth()->user()->institute->timezone ?? config('app.timezone'))->toDateString();
    }

    public function loadRoster(): void
    {
        $data = $this->validate([
            'date' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.$this->today()],
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $this->loadedDate = $data['date'];
        $this->loadedSearch = trim($data['search']);
        $this->pageNumber = 1;
        $this->refreshRoster();
    }

    public function nextPage(): void
    {
        if ($this->pageNumber < $this->lastPage) {
            $this->pageNumber++;
            $this->refreshRoster();
        }
    }

    public function previousPage(): void
    {
        if ($this->pageNumber > 1) {
            $this->pageNumber--;
            $this->refreshRoster();
        }
    }

    private function refreshRoster(): void
    {
        $query = Student::query()->where('institute_id', auth()->user()->institute_id);
        if ($this->loadedSearch !== '') {
            $raw = trim($this->loadedSearch);
            $name = mb_strtolower(preg_replace('/\s+/u', ' ', $raw));
            $name = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $name);
            $phone = preg_replace('/\D+/', '', $raw);
            $query->where(function ($search) use ($name, $phone) {
                $search->whereRaw("search_key LIKE ? ESCAPE '!'", [$name.'%']);
                if (strlen($phone) >= 3) {
                    $search->orWhere('normalized_phone', 'like', $phone.'%');
                }
            });
        }
        $students = $query->orderBy('name')->orderBy('id')->paginate(25, ['id', 'name'], 'page', $this->pageNumber);
        $records = Attendance::where('institute_id', auth()->user()->institute_id)
            ->whereDate('attended_on', $this->loadedDate)->whereIn('student_id', $students->pluck('id'))->get()->keyBy('student_id');
        $this->lastPage = $students->lastPage();
        $this->total = $students->total();
        $this->roster = [];
        $this->originalMarks = [];
        foreach ($students as $student) {
            $key = 's'.$student->id;
            $this->roster[] = ['id' => $student->id, 'name' => $student->name, 'key' => $key];
            $this->originalMarks[$key] = $records->get($student->id)?->status->value ?? '';
        }
        $this->marks = $this->originalMarks;
        $this->forcedKeys = [];
        $this->resetValidation('attendance');
    }

    public function markAll(string $status): void
    {
        if (! AttendanceStatus::tryFrom($status)) {
            throw ValidationException::withMessages(['attendance' => 'Select a valid attendance status.']);
        }
        foreach (array_keys($this->originalMarks) as $key) {
            $this->marks[$key] = $status;
        }
        $this->forcedKeys = array_keys($this->originalMarks);
    }

    public function save(): void
    {
        Gate::authorize('create', Attendance::class);
        Validator::make(['loadedDate' => $this->loadedDate], [
            'loadedDate' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:'.$this->today()],
        ], ['loadedDate.before_or_equal' => 'The loaded date is in the future. Load an allowed date.'])->validate();
        $expected = array_keys($this->originalMarks);
        $actual = array_keys($this->marks);
        sort($expected);
        sort($actual);
        if ($expected !== $actual) {
            throw ValidationException::withMessages(['attendance' => 'The roster changed or contains invalid entries. Reload the roster.']);
        }
        $changes = [];
        foreach ($this->roster as $student) {
            $key = $student['key'];
            $status = $this->marks[$key];
            if (! is_string($status) || ($status !== '' && ! AttendanceStatus::tryFrom($status))) {
                throw ValidationException::withMessages(['attendance' => 'Select a valid attendance status for each student.']);
            }
            if ($status === '' && $this->originalMarks[$key] !== '') {
                throw ValidationException::withMessages(['attendance' => 'Existing attendance must be changed to another status, not cleared.']);
            }
            if ($status !== $this->originalMarks[$key] || in_array($key, $this->forcedKeys, true)) {
                $changes[$student['id']] = ['status' => $status, 'original' => $this->originalMarks[$key]];
            }
        }
        if ($changes === []) {
            session()->flash('attendance_status', 'No attendance changes to save.');

            return;
        }
        DB::transaction(function () use ($changes) {
            $instituteId = auth()->user()->institute_id;
            $ids = array_keys($changes);
            $students = Student::where('institute_id', $instituteId)->whereIn('id', $ids)
                ->orderBy('id')->lockForUpdate()->get();
            if ($students->count() !== count($ids)) {
                throw ValidationException::withMessages(['attendance' => 'A student is no longer available. Reload the roster before saving.']);
            }
            $records = Attendance::where('institute_id', $instituteId)->whereDate('attended_on', $this->loadedDate)
                ->whereIn('student_id', $ids)->lockForUpdate()->get()->keyBy('student_id');
            foreach ($changes as $studentId => $change) {
                $record = $records->get($studentId);
                if (($record?->status->value ?? '') !== $change['original']) {
                    throw ValidationException::withMessages(['attendance' => 'Attendance was changed by another user. Reload the roster and review it.']);
                }
                if ($change['status'] === $change['original']) {
                    continue;
                }
                if ($record) {
                    Gate::authorize('update', $record);
                    $record->update(['status' => $change['status'], 'updated_by' => auth()->id()]);
                } else {
                    auth()->user()->institute->attendances()->create([
                        'student_id' => $studentId, 'attended_on' => $this->loadedDate,
                        'status' => $change['status'], 'created_by' => auth()->id(), 'updated_by' => auth()->id(),
                    ]);
                }
            }
        }, 3);
        $this->refreshRoster();
        $this->dispatch('attendance-saved');
        session()->flash('attendance_status', 'Attendance saved.');
    }

    public function render()
    {
        return view('livewire.attendance.daily-attendance', [
            'statuses' => AttendanceStatus::cases(),
            'today' => $this->today(),
        ]);
    }
}
