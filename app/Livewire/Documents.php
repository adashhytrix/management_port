<?php

namespace App\Livewire;

use App\Models\FeePayment;
use App\Models\Student;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class Documents extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $search = '';

    public function boot(): void
    {
        Gate::authorize('view-documents');
    }

    public function updatedSearch(): void
    {
        $this->resetPage('studentsPage');
        $this->resetPage('paymentsPage');
    }

    public function render()
    {
        $instituteId = auth()->user()->institute_id;
        $search = mb_substr(trim($this->search), 0, 255);
        $students = Student::where('institute_id', $instituteId)
            ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))
            ->orderBy('name')->orderBy('id')->paginate(10, ['*'], 'studentsPage');
        $payments = FeePayment::where('institute_id', $instituteId)
            ->whereHas('studentFee', fn ($query) => $query->where('institute_id', $instituteId)
                ->whereHas('student', fn ($student) => $student->where('institute_id', $instituteId)
                    ->when($search !== '', fn ($query) => $query->where('name', 'like', '%'.$search.'%'))))
            ->with('studentFee.student')->orderByDesc('id')->paginate(10, ['*'], 'paymentsPage');

        return view('livewire.documents', compact('students', 'payments'));
    }
}
