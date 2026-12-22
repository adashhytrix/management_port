<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ContactInquiry;
use App\Models\Institute;
use App\Models\SaasSubscription;
use App\Models\User;
use App\Support\MonthlyCounts;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(MonthlyCounts $monthlyCounts): View
    {
        $totalInstitutes = Institute::count();
        $activeInstitutes = Institute::where('is_active', true)->count();
        $monthStart = CarbonImmutable::now()->startOfMonth();
        $monthEnd = CarbonImmutable::now()->endOfMonth();
        $institutesThisMonth = Institute::whereBetween('created_at', [$monthStart, $monthEnd])->count();
        $usersThisMonth = User::whereBetween('created_at', [$monthStart, $monthEnd])->count();
        $inquiriesThisMonth = ContactInquiry::whereBetween('created_at', [$monthStart, $monthEnd])->count();
        $totalUsers = User::count();
        $totalInquiries = ContactInquiry::count();
        $activeSubscriptions = SaasSubscription::where('status', 'active')->count();

        return view('super-admin.dashboard', [
            'metrics' => [
                'institutes' => $totalInstitutes,
                'active_institutes' => $activeInstitutes,
                'users' => $totalUsers,
                'inquiries' => $totalInquiries,
                'active_subscriptions' => $activeSubscriptions,
            ],
            'kpiDetails' => [
                'institutes' => $totalInstitutes > 0 ? '+'.number_format($institutesThisMonth).' this month' : 'Create your first institute',
                'active_institutes' => $totalInstitutes > 0 ? round(($activeInstitutes / $totalInstitutes) * 100).'% active' : 'No active institutes yet',
                'users' => $totalUsers > 0 ? '+'.number_format($usersThisMonth).' this month' : 'No users registered yet',
                'inquiries' => $totalInquiries > 0 ? '+'.number_format($inquiriesThisMonth).' this month' : 'No inquiries this month',
                'active_subscriptions' => $activeSubscriptions > 0
                    ? ($totalInstitutes > 0 ? round(($activeSubscriptions / $totalInstitutes) * 100).'% subscribed' : number_format($activeSubscriptions).' currently active')
                    : 'No active subscriptions',
            ],
            'trend' => $monthlyCounts->for(Institute::query()),
            'statusCounts' => [$activeInstitutes, $totalInstitutes - $activeInstitutes],
            'recentInstitutes' => Institute::query()->with(['saasSubscriptions' => fn ($query) => $query->latest('id')->limit(1), 'saasSubscriptions.plan'])
                ->latest('created_at')->latest('id')->limit(5)->get(),
            'recentInquiries' => ContactInquiry::query()->latest('created_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
