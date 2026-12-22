<?php

namespace App\Http\Controllers\InstituteAdmin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Course;
use App\Models\FeePayment;
use App\Models\MembershipPlan;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $instituteId = $request->user()->institute_id;
        $dashboardTimezone = $request->user()->institute->timezone ?? config('app.timezone');
        $timezoneLabel = $dashboardTimezone.' ('.CarbonImmutable::now($dashboardTimezone)->format('T').')';
        $currency = $request->user()->institute->currency ?? 'INR';
        $today = CarbonImmutable::now($dashboardTimezone)->toDateString();
        $monthStart = CarbonImmutable::now($dashboardTimezone)->startOfMonth()->toDateString();
        $monthEnd = CarbonImmutable::now($dashboardTimezone)->endOfMonth()->toDateString();
        $staff = User::query()->where('institute_id', $instituteId)
            ->whereHas('role', fn (Builder $query) => $query->where('slug', 'staff'));
        $totalStaff = (clone $staff)->count();
        $activeStaff = (clone $staff)->where('is_active', true)->count();
        $students = Student::where('institute_id', $instituteId);
        $fees = StudentFee::where('institute_id', $instituteId)->whereNull('voided_at')
            ->withSum(['payments as paid_cents' => fn ($query) => $query->whereNull('voided_at')], 'amount_cents');
        $feeTotals = (clone $fees)->get()->groupBy('currency')->map(function ($items) {
            return $items->sum(fn ($fee) => max(0, $fee->amount_cents - (int) ($fee->paid_cents ?? 0)));
        })->all();
        $allFees = (clone $fees)->get();
        $outstandingFeeCount = $allFees->filter(fn ($fee) => $fee->amount_cents - (int) ($fee->paid_cents ?? 0) > 0)->count();
        $attendance = Attendance::where('institute_id', $instituteId)->whereDate('attended_on', $today);
        $payments = FeePayment::where('institute_id', $instituteId)->whereNull('voided_at')
            ->whereHas('studentFee', fn ($query) => $query->where('currency', $currency));
        $collected = (clone $payments)->whereBetween('paid_on', [$monthStart, $monthEnd])->sum('amount_cents');
        $setupSteps = [
            'settings' => filled($request->user()->institute->currency)
                && filled($request->user()->institute->timezone)
                && filled(config('brand.logo')),
            'programs' => Course::where('institute_id', $instituteId)->exists()
                && $request->user()->institute->batches()->exists()
                && MembershipPlan::where('institute_id', $instituteId)->exists(),
            'people' => (clone $students)->exists() || $totalStaff > 0,
        ];
        $collectionTrend = ['labels' => [], 'values' => []];
        $firstMonth = CarbonImmutable::now($dashboardTimezone)->startOfMonth()->subMonths(5);
        for ($index = 0; $index < 6; $index++) {
            $month = $firstMonth->addMonths($index);
            $collectionTrend['labels'][] = $month->format('M Y');
            $collectionTrend['values'][] = (int) (clone $payments)
                ->whereBetween('paid_on', [$month->toDateString(), $month->endOfMonth()->toDateString()])
                ->sum('amount_cents') / 100;
        }

        return view('institute-admin.dashboard', [
            'metrics' => [
                'students' => (clone $students)->count(),
                'collected_cents' => $collected,
                'attendance_today' => (clone $attendance)->where('status', 'present')->count(),
                'pending_fees' => $outstandingFeeCount,
                'staff' => $totalStaff,
                'active_staff' => $activeStaff,
                'inactive_staff' => $totalStaff - $activeStaff,
                'users' => User::where('institute_id', $instituteId)->count(),
            ],
            'trend' => $collectionTrend,
            'feeTotals' => $feeTotals,
            'feeStatusCounts' => [$outstandingFeeCount, $allFees->count() - $outstandingFeeCount],
            'currency' => $currency,
            'dashboardTimezone' => $dashboardTimezone,
            'timezoneLabel' => $timezoneLabel,
            'setupSteps' => $setupSteps,
            'setupComplete' => ! in_array(false, $setupSteps, true),
            'statusCounts' => [$activeStaff, $totalStaff - $activeStaff],
            'recentStaff' => (clone $staff)->latest('created_at')->latest('id')->limit(5)->get(),
            'recentFees' => $allFees->filter(fn ($fee) => $fee->amount_cents - (int) ($fee->paid_cents ?? 0) > 0)
                ->sortBy(fn ($fee) => [$fee->due_on->toDateString(), $fee->id])->take(5)->values(),
        ]);
    }
}
