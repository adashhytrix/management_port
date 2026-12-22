<?php

use App\Http\Controllers\InstituteAdmin\DashboardController as InstituteDashboardController;
use App\Http\Controllers\InstituteAdmin\StudentPhotoController;
use App\Http\Controllers\DocumentsController;
use App\Http\Controllers\BrandController;
use App\Http\Controllers\InstituteReportController;
use App\Http\Controllers\RazorpayWebhookController;
use App\Http\Controllers\StudentExportController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperDashboardController;
use App\Http\Controllers\SuperAdmin\PlatformOperationsController;
use App\Livewire\Auth\ForgotPassword;
use App\Livewire\Auth\AcceptStaffInvitation;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Auth\ResetPassword;
use App\Livewire\Contact;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::view('/features', 'features')->name('features');
Route::view('/pricing', 'pricing')->name('pricing');
Route::view('/about', 'about')->name('about');
Route::view('/compare', 'compare')->name('compare');
Route::view('/docs', 'docs')->name('docs');
Route::view('/legal', 'legal')->name('legal');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/site.webmanifest', [BrandController::class, 'manifest'])->name('site.manifest');
Route::get('/robots.txt', fn () => response(
    "User-agent: *\nAllow: /\nSitemap: ".route('sitemap')."\n",
    200,
    ['Content-Type' => 'text/plain; charset=UTF-8']
));
Route::get('/contact', Contact::class)->name('contact');
Route::get('/login', Login::class)->middleware('guest')->name('login');
Route::get('/register', Register::class)->middleware('guest')->name('register');
Route::get('/forgot-password', ForgotPassword::class)->middleware('guest')->name('password.request');
Route::get('/reset-password/{token}', ResetPassword::class)->middleware('guest')->name('password.reset');
Route::get('/staff-invitations/{token}', AcceptStaffInvitation::class)->middleware('guest')->name('staff.invitation.accept');

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('home');
})->middleware('auth')->name('logout');

Route::middleware(['auth', 'can:view-documents'])->prefix('documents')->name('documents.')->group(function () {
    Route::view('/', 'documents.index')->name('index');
    Route::get('/students/{id}/card', [DocumentsController::class, 'card'])->whereNumber('id')->name('card');
    Route::get('/students/{id}/photo', [DocumentsController::class, 'photo'])->whereNumber('id')->name('photo');
    Route::get('/payments/{id}/receipt', [DocumentsController::class, 'receipt'])->whereNumber('id')->name('receipt');
});

Route::get('/reports', InstituteReportController::class)->middleware(['auth', 'can:view-institute-reports'])->name('reports.institute');
Route::post('/webhooks/razorpay', RazorpayWebhookController::class)->name('webhooks.razorpay');

Route::middleware(['auth', 'area:super-admin'])->prefix('super-admin')->name('super-admin.')->group(function () {
    Route::get('/dashboard', SuperDashboardController::class)->name('dashboard');
    Route::view('/inquiries', 'super-admin.inquiries')->name('inquiries');
    Route::view('/institutes', 'super-admin.institutes')->name('institutes');
    Route::view('/saas-plans', 'super-admin.saas-plans')->name('saas-plans');
    Route::get('/users', [PlatformOperationsController::class, 'users'])->name('users');
    Route::get('/subscriptions', [PlatformOperationsController::class, 'subscriptions'])->name('subscriptions');
    Route::get('/audit-logs', [PlatformOperationsController::class, 'auditLogs'])->name('audit-logs');
    Route::get('/settings', [PlatformOperationsController::class, 'settings'])->name('settings');
});

Route::middleware(['auth', 'area:institute-admin'])->prefix('institute-admin')->name('institute-admin.')->group(function () {
    Route::get('/dashboard', InstituteDashboardController::class)->name('dashboard');
    Route::view('/staff', 'institute-admin.staff')->name('staff');
    Route::view('/profile', 'institute-admin.profile')->name('profile');
    Route::view('/settings', 'institute-admin.settings')->name('settings');
    Route::view('/students', 'institute-admin.students')->name('students');
    Route::get('/students/export', StudentExportController::class)->name('students.export');
    Route::get('/students/{id}/photo', StudentPhotoController::class)->whereNumber('id')->name('students.photo');
    Route::view('/courses', 'institute-admin.courses')->name('courses');
    Route::view('/batches', 'institute-admin.batches')->name('batches');
    Route::view('/membership-plans', 'institute-admin.membership-plans')->name('membership-plans');
    Route::view('/memberships', 'institute-admin.memberships')->name('memberships');
    Route::view('/fee-structures', 'institute-admin.fee-structures')->name('fee-structures');
    Route::view('/fees', 'institute-admin.fees')->name('fees');
    Route::view('/attendance', 'attendance.index')->name('attendance');
    Route::view('/whatsapp-reminders', 'institute-admin.whatsapp-reminders')->name('whatsapp-reminders');
    Route::view('/subscription', 'institute-admin.saas-subscription')->name('subscription');
});

Route::middleware(['auth', 'area:staff'])->prefix('staff')->name('staff.')->group(function () {
    Route::view('/dashboard', 'staff.dashboard')->name('dashboard');
    Route::view('/attendance', 'attendance.index')->name('attendance');
});
