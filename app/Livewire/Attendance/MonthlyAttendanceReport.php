<?php

namespace App\Livewire\Attendance;

use App\Models\Attendance;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class MonthlyAttendanceReport extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $month = '';

    #[Locked]
    public string $reportMonth = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', Attendance::class);
    }

    public function mount(): void
    {
        $this->month = CarbonImmutable::now(auth()->user()->institute->timezone ?? config('app.timezone'))->format('Y-m');
        $this->loadReport();
    }

    public function loadReport(): void
    {
        $data = $this->validate(['month' => ['required', 'date_format:Y-m']]);
        if ($data['month'] < '1000-01') {
            throw ValidationException::withMessages(['month' => 'Choose a month in year 1000 or later.']);
        }
        $this->reportMonth = $data['month'];
        $this->resetPage();
    }

    #[On('attendance-saved')]
    public function refreshReport(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $start = CarbonImmutable::createFromFormat('!Y-m', $this->reportMonth);
        $range = [$start->startOfMonth()->toDateString(), $start->endOfMonth()->toDateString()];
        $instituteId = auth()->user()->institute_id;
        $inMonth = fn (Builder $query) => $query->where('institute_id', $instituteId)
            ->whereDate('attended_on', '>=', $range[0])->whereDate('attended_on', '<=', $range[1]);
        $students = Student::withTrashed()->where('students.institute_id', $instituteId)
            ->where(fn (Builder $query) => $query->whereNull('students.deleted_at')->orWhereHas('attendances', $inMonth))
            ->withCount([
                'attendances as present_count' => fn (Builder $query) => $inMonth($query)->where('status', 'present'),
                'attendances as absent_count' => fn (Builder $query) => $inMonth($query)->where('status', 'absent'),
                'attendances as leave_count' => fn (Builder $query) => $inMonth($query)->where('status', 'leave'),
            ])
            ->orderBy('name')->orderBy('id')->paginate(25);

        return view('livewire.attendance.monthly-attendance-report', ['students' => $students]);
    }
}
