<?php

namespace App\Livewire\InstituteAdmin;

use App\Models\Membership;
use App\Models\MembershipPlan;
use App\Models\Student;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use Livewire\WithPagination;

class ManageMemberships extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $student_id = '';

    public string $membership_plan_id = '';

    public string $starts_on = '';

    public function boot(): void
    {
        Gate::authorize('viewAny', Membership::class);
    }

    private function memberships(): Builder
    {
        return Membership::query()->where('institute_id', auth()->user()->institute_id);
    }

    public function assign(): void
    {
        Gate::authorize('create', Membership::class);
        $instituteId = auth()->user()->institute_id;
        $data = $this->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('institute_id', $instituteId)->whereNull('deleted_at')],
            'membership_plan_id' => ['required', 'integer', Rule::exists('membership_plans', 'id')->where('institute_id', $instituteId)],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:1000-01-01', 'before_or_equal:9999-12-31'],
        ]);
        DB::transaction(function () use ($data, $instituteId) {
            $student = Student::query()->where('institute_id', $instituteId)->lockForUpdate()->findOrFail($data['student_id']);
            Gate::authorize('view', $student);
            $plan = MembershipPlan::query()->where('institute_id', $instituteId)->lockForUpdate()->findOrFail($data['membership_plan_id']);
            Gate::authorize('view', $plan);
            $start = CarbonImmutable::createFromFormat('!Y-m-d', $data['starts_on']);
            $end = $start->addDays($plan->duration_days - 1);
            if ($end->year > 9999) {
                throw ValidationException::withMessages(['starts_on' => 'The membership end date is outside the supported range.']);
            }
            if ($this->memberships()->where('student_id', $student->id)
                ->whereDate('starts_on', '<=', $end->format('Y-m-d'))
                ->whereDate('ends_on', '>=', $start->format('Y-m-d'))->exists()) {
                throw ValidationException::withMessages(['starts_on' => 'This student/member already has a membership overlapping these dates.']);
            }
            auth()->user()->institute->memberships()->create([
                'student_id' => $student->id,
                'membership_plan_id' => $plan->id,
                'plan_name' => $plan->name,
                'duration_days' => $plan->duration_days,
                'price' => $plan->price,
                'currency' => $plan->currency,
                'starts_on' => $start->format('Y-m-d'),
                'ends_on' => $end->format('Y-m-d'),
            ]);
        });
        $this->reset(['student_id', 'membership_plan_id', 'starts_on']);
        $this->resetPage();
        session()->flash('membership_status', 'Membership assigned.');
    }

    public function delete(int $id): void
    {
        $membership = $this->memberships()->findOrFail($id);
        Gate::authorize('delete', $membership);
        $membership->delete();
        $this->resetPage();
        session()->flash('membership_status', 'Membership assignment deleted.');
    }

    public function render()
    {
        return view('livewire.institute-admin.manage-memberships', [
            'memberships' => $this->memberships()->with('student')->orderByDesc('starts_on')->orderByDesc('id')->paginate(10),
            'students' => Student::where('institute_id', auth()->user()->institute_id)->orderBy('name')->get(),
            'plans' => MembershipPlan::where('institute_id', auth()->user()->institute_id)->orderBy('name')->get(),
        ]);
    }
}
