<?php

namespace App\Http\Controllers\InstituteAdmin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\MonthlyCounts;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request, MonthlyCounts $monthlyCounts): View
    {
        $instituteId = $request->user()->institute_id;
        $dashboardTimezone = $request->user()->institute->timezone ?? config('app.timezone');
        $staff = User::query()->where('institute_id', $instituteId)
            ->whereHas('role', fn (Builder $query) => $query->where('slug', 'staff'));
        $totalStaff = (clone $staff)->count();
        $activeStaff = (clone $staff)->where('is_active', true)->count();

        return view('institute-admin.dashboard', [
            'metrics' => [
                'staff' => $totalStaff,
                'active_staff' => $activeStaff,
                'inactive_staff' => $totalStaff - $activeStaff,
                'users' => User::where('institute_id', $instituteId)->count(),
            ],
            'trend' => $monthlyCounts->for($staff, $dashboardTimezone),
            'dashboardTimezone' => $dashboardTimezone,
            'statusCounts' => [$activeStaff, $totalStaff - $activeStaff],
            'recentStaff' => (clone $staff)->latest('created_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
