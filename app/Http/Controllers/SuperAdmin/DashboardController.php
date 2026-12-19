<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\ContactInquiry;
use App\Models\Institute;
use App\Models\User;
use App\Support\MonthlyCounts;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(MonthlyCounts $monthlyCounts): View
    {
        $totalInstitutes = Institute::count();
        $activeInstitutes = Institute::where('is_active', true)->count();

        return view('super-admin.dashboard', [
            'metrics' => [
                'institutes' => $totalInstitutes,
                'active_institutes' => $activeInstitutes,
                'users' => User::count(),
                'inquiries' => ContactInquiry::count(),
            ],
            'trend' => $monthlyCounts->for(Institute::query()),
            'statusCounts' => [$activeInstitutes, $totalInstitutes - $activeInstitutes],
            'recentInstitutes' => Institute::query()->latest('created_at')->latest('id')->limit(5)->get(),
        ]);
    }
}
