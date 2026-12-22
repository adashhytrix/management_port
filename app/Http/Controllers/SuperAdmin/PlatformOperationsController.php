<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\SaasSubscription;
use App\Models\User;
use Illuminate\View\View;

class PlatformOperationsController extends Controller
{
    public function users(): View
    {
        return view('super-admin.users', [
            'users' => User::query()->with(['role', 'institute'])->orderBy('name')->paginate(20),
        ]);
    }

    public function subscriptions(): View
    {
        return view('super-admin.subscriptions', [
            'subscriptions' => SaasSubscription::query()
                ->with(['institute', 'plan'])->latest('id')->paginate(20),
        ]);
    }

    public function auditLogs(): View
    {
        return view('super-admin.audit-logs', [
            'logs' => AuditLog::withoutGlobalScopes()->with('actor')->latest('id')->paginate(30),
        ]);
    }

    public function settings(): View
    {
        return view('super-admin.settings', [
            'configuration' => [
                'Email / SMTP' => config('mail.default') !== 'log' && filled(config('mail.mailers.smtp.host')),
                'Razorpay billing' => (bool) config('services.razorpay.enabled'),
                'WhatsApp reminders' => (bool) config('services.whatsapp.enabled'),
                'Default branding' => filled(config('brand.name')),
            ],
        ]);
    }
}
