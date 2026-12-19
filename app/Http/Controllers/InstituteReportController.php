<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\FeePayment;
use App\Models\Membership;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class InstituteReportController extends Controller
{
    public function __invoke(Request $request): View
    {
        Gate::authorize('view-institute-reports');
        $institute = $request->user()->institute;
        $id = $institute->id;
        $today = CarbonImmutable::now($institute->timezone ?? config('app.timezone'))->toDateString();
        $month = CarbonImmutable::parse($today);
        $staff = User::where('institute_id', $id)->whereHas('role', fn ($query) => $query->where('slug', 'staff'));
        $fees = StudentFee::where('institute_id', $id)->whereNull('voided_at')
            ->withSum(['payments as paid_cents' => fn ($query) => $query->where('institute_id', $id)->whereNull('voided_at')], 'amount_cents');
        $finance = [];
        $fees->orderBy('id')->chunkById(100, function ($records) use (&$finance) {
            foreach ($records as $fee) {
                $finance[$fee->currency] ??= ['collected' => 0, 'outstanding' => 0];
                $finance[$fee->currency]['outstanding'] += max(0, $fee->amount_cents - (int) $fee->paid_cents);
            }
        });
        $payments = FeePayment::where('institute_id', $id)->whereNull('voided_at')
            ->whereHas('studentFee', fn ($query) => $query->where('institute_id', $id)->whereNull('voided_at'))
            ->with('studentFee:id,currency')->orderBy('id');
        $payments->chunkById(100, function ($records) use (&$finance) {
            foreach ($records as $payment) {
                $currency = $payment->studentFee->currency;
                $finance[$currency] ??= ['collected' => 0, 'outstanding' => 0];
                $finance[$currency]['collected'] += $payment->amount_cents;
            }
        });
        ksort($finance);

        return view('reports.institute', [
            'institute' => $institute,
            'today' => $today,
            'month' => $month->format('Y-m'),
            'students' => Student::where('institute_id', $id)->count(),
            'staff' => (clone $staff)->count(),
            'activeStaff' => (clone $staff)->where('is_active', true)->count(),
            'memberships' => Membership::where('institute_id', $id)->whereDate('starts_on', '<=', $today)
                ->whereDate('ends_on', '>=', $today)
                ->whereHas('student', fn ($query) => $query->where('institute_id', $id)->whereNull('deleted_at'))->count(),
            'attendance' => Attendance::where('institute_id', $id)
                ->whereBetween('attended_on', [$month->startOfMonth()->toDateString(), $month->endOfMonth()->toDateString()])
                ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'finance' => $finance,
        ]);
    }
}
