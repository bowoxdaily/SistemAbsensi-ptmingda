<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\OvertimeController;
use App\Http\Controllers\Admin\AttendanceEditRequestController;
use App\Http\Controllers\Admin\DepartmentController;
use App\Http\Controllers\Admin\SubDepartmentController;
use App\Http\Controllers\Admin\KaryawanController;
use App\Http\Controllers\Admin\PositionController;
use App\Http\Controllers\Admin\OfficeSettingController;
use App\Http\Controllers\Admin\WorkScheduleController;
use App\Http\Controllers\Admin\CronJobController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\InterviewController;
use App\Http\Controllers\Admin\JoinCallController;
use App\Http\Controllers\Admin\BroadcastController;
use App\Http\Controllers\Admin\AnnouncementController;
use App\Http\Controllers\Admin\EmployeeCalendarController;
use App\Http\Controllers\Admin\RekapitulasiController;
use App\Http\Controllers\Admin\WarningLetterController;
use App\Http\Controllers\Admin\EmailSmtpSettingController;
use App\Http\Controllers\Admin\BrevoLogController;
use App\Http\Controllers\Admin\LandingGalleryController;
use App\Models\LandingGallery;
use App\Http\Controllers\InterviewScanController;
use App\Http\Controllers\JoinCallScanController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\ForgotPasswordController;
use App\Http\Controllers\Auth\ResetPasswordController;

// Public SEO endpoints
Route::get('/sitemap.xml', function () {
    $url = htmlspecialchars(url('/'), ENT_XML1 | ENT_QUOTES, 'UTF-8');
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
        . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n"
        . "    <url>\n        <loc>{$url}</loc>\n        <changefreq>monthly</changefreq>\n        <priority>1.0</priority>\n    </url>\n"
        . '</urlset>';

    return response($xml)->header('Content-Type', 'application/xml; charset=UTF-8');
})->name('sitemap');

// Landing page
Route::get('/', function () {
    $galleries = LandingGallery::active()->ordered()->get();
    return view('landing', compact('galleries'));
})->name('home');

// Disallow indexing of authentication and internal portal pages.
Route::get('/robots.txt', function () {
    return response("User-agent: *\nAllow: /\nDisallow: /login\nDisallow: /admin/\nDisallow: /employee/\nSitemap: " . route('sitemap') . "\n", 200)
        ->header('Content-Type', 'text/plain; charset=UTF-8');
});

// Authentication Routes (with rate limiting to prevent brute force)
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login');
Route::post('/login', [LoginController::class, 'login'])->middleware('throttle:5,1'); // Max 5 attempts per minute
Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
Route::get('/logout', [LoginController::class, 'logout']); // Fallback for expired CSRF token

// Google OAuth Routes
Route::get('/auth/google/redirect', [LoginController::class, 'redirectToGoogle'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [LoginController::class, 'handleGoogleCallback'])->name('auth.google.callback');

// Password Reset Routes
Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email');
Route::get('/reset-password/{token}', [ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('/reset-password', [ResetPasswordController::class, 'reset'])->name('password.update');

// Public Interview QR Scan Routes (no authentication required - for security gate)
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/interview/scan/{token}', [InterviewScanController::class, 'scan'])->name('interview.scan');
    Route::post('/interview/scan/{token}/checkin', [InterviewScanController::class, 'checkIn'])->name('interview.checkin');
    Route::get('/interview/details/{token}', [InterviewScanController::class, 'getDetails'])->name('interview.details');

    // Public Join Call QR Scan Routes (no authentication required - for security gate)
    Route::get('/join-call/scan/{token}', [JoinCallScanController::class, 'scan'])->name('join_call.scan');
    Route::post('/join-call/scan/{token}/checkin', [JoinCallScanController::class, 'checkIn'])->name('join_call.checkin');
    Route::get('/join-call/details/{token}', [JoinCallScanController::class, 'getDetails'])->name('join_call.details');
});

// Protected Routes
Route::middleware(['auth'])->group(function () {
    // Dashboard (accessible by all authenticated users)
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Admin Only Routes (protected by admin middleware)
    Route::middleware(['admin'])->group(function () {
        // Master Data
        Route::get('/admin/department', [DepartmentController::class, 'dashboard'])->name('admin.department.index');
        Route::get('/admin/department/export', [DepartmentController::class, 'export'])->name('admin.department.export');
        Route::get('/admin/sub-departments', [SubDepartmentController::class, 'index'])->name('admin.sub-departments.index');
        Route::post('/admin/karyawan/import', [KaryawanController::class, 'import'])->name('admin.karyawan.import');
        Route::post('/admin/karyawan/bpjs/import', [KaryawanController::class, 'bpjsImport'])->name('admin.karyawan.bpjs.import')->middleware('feature:bpjs');
        Route::post('/admin/karyawan/baju/import', [KaryawanController::class, 'bajuImport'])->name('admin.karyawan.baju.import')->middleware('feature:baju');
        Route::post('/admin/karyawan/mcu/import', [KaryawanController::class, 'mcuImport'])->name('admin.karyawan.mcu.import')->middleware('feature:mcu');
        Route::post('/admin/karyawan/import-data-kosong', [KaryawanController::class, 'importDataKosong'])->name('admin.karyawan.import-data-kosong');
        Route::post('/admin/karyawan/update-salary-base', [KaryawanController::class, 'updateSalaryBase'])->name('admin.karyawan.update-salary-base');
        Route::get('/admin/karyawan/template', [KaryawanController::class, 'downloadTemplate'])->name('admin.karyawan.template');
        Route::get('/admin/karyawan/export-data-kosong', [KaryawanController::class, 'exportDataKosong'])->name('admin.karyawan.export-data-kosong');
        Route::get('/admin/positions', [PositionController::class, 'dashboard'])->name('admin.positions.index');

        // Attendance Edit Requests (admin submit, manager approve)
        Route::get('/admin/attendance/edit-requests', [AttendanceEditRequestController::class, 'index'])->name('admin.attendance.edit-requests');

        // Attendance Clarifications (employee submit scan → admin approve directly)
        Route::get('/admin/attendance/clarifications', [\App\Http\Controllers\Admin\AttendanceClarificationController::class, 'index'])->name('admin.attendance.clarifications');


        // Attendance Write Routes (admin/manager only)
        Route::get('/admin/attendance/face-detection', [AttendanceController::class, 'faceDetection'])->name('admin.attendance.face-detection');
        Route::get('/admin/attendance/manual', [AttendanceController::class, 'faceDetection'])->name('admin.attendance.manual');
        Route::post('/admin/attendance/recalculate-overtime', [AttendanceController::class, 'recalculateOvertime'])->name('admin.attendance.recalculate-overtime');
        Route::post('/admin/attendance/send-bulk-alpha-notifications', [AttendanceController::class, 'sendBulkAlphaNotifications'])->name('admin.attendance.send-bulk-alpha-notifications');
        Route::delete('/admin/attendance/{id}', [AttendanceController::class, 'destroy'])->name('admin.attendance.destroy');
        Route::post('/admin/attendance/{id}/send-alpha-notification', [AttendanceController::class, 'sendAlphaNotification'])->name('admin.attendance.send-alpha-notification');

        // Office Settings (View only - API handles POST/PUT/DELETE)
        Route::get('/admin/settings/office', [OfficeSettingController::class, 'index'])->name('admin.settings.office');

        // Work Schedule Settings (View only - API handles POST/PUT/DELETE)
        Route::get('/admin/settings/work-schedule', [WorkScheduleController::class, 'index'])->name('admin.settings.work-schedule');

        // Cron Job Settings (View only - API handles POST)
        Route::get('/admin/settings/cronjob', [CronJobController::class, 'index'])->name('admin.settings.cronjob');

        // WhatsApp Settings (View only - API handles POST)
        Route::get('/admin/settings/whatsapp', [\App\Http\Controllers\Admin\WhatsAppSettingController::class, 'index'])->name('admin.settings.whatsapp');

        // Fingerspot Settings (View only - API handles POST/PUT/DELETE)
        Route::get('/admin/settings/fingerspot', [\App\Http\Controllers\Admin\FingerspotSettingController::class, 'index'])->name('admin.settings.fingerspot');

        // Email SMTP Settings (View only - API handles POST)
        Route::get('/admin/settings/email-smtp', [EmailSmtpSettingController::class, 'index'])->name('admin.settings.email-smtp');

        // Brevo Email Log Viewer
        Route::get('/admin/settings/email-logs', [BrevoLogController::class, 'index'])->name('admin.settings.email-logs');

        // Leave Management (View only - API handles POST/DELETE)
        Route::get('/admin/leave', [\App\Http\Controllers\Admin\LeaveController::class, 'index'])->name('admin.leave.index');

        // Interview Management (View only - API handles POST/PUT/DELETE)
        Route::get('/admin/interviews', [InterviewController::class, 'index'])->name('admin.interviews.index');

        // Join Call Management (View only - API handles POST/PUT/DELETE)
        Route::get('/admin/join-calls', [JoinCallController::class, 'index'])->name('admin.join_calls.index');

        // Broadcast Messages (View only - API handles POST/DELETE)
        Route::get('/admin/broadcast', [BroadcastController::class, 'index'])->name('admin.broadcast.index');

        // Pengumuman In-App (View only - API handles POST/PUT/DELETE)
        Route::get('/admin/announcements', [AnnouncementController::class, 'index'])->name('admin.announcements.index');

        // One Point Lesson (OPL) - Admin UI
        Route::get('/admin/opls', [\App\Http\Controllers\Admin\OPLController::class, 'index'])->name('admin.opls.index');
        Route::get('/admin/opls/create', function(){ return view('admin.opls.create'); })->name('admin.opls.create');
        Route::get('/admin/opls/{id}/edit', function($id){ return view('admin.opls.edit'); })->name('admin.opls.edit');

        // Landing Page Gallery Management
        Route::get('/admin/landing-gallery', [LandingGalleryController::class, 'index'])->name('admin.landing-gallery.index');
        Route::post('/admin/landing-gallery', [LandingGalleryController::class, 'store'])->name('admin.landing-gallery.store');
        Route::put('/admin/landing-gallery/{landingGallery}', [LandingGalleryController::class, 'update'])->name('admin.landing-gallery.update');
        Route::patch('/admin/landing-gallery/{landingGallery}/toggle', [LandingGalleryController::class, 'toggle'])->name('admin.landing-gallery.toggle');
        Route::delete('/admin/landing-gallery/{landingGallery}', [LandingGalleryController::class, 'destroy'])->name('admin.landing-gallery.destroy');

        // Status Karyawan Report
        Route::get('/admin/karyawan/status-report', [KaryawanController::class, 'statusReportPage'])->name('admin.karyawan.status-report');
        Route::get('/admin/karyawan/status-report/export', [KaryawanController::class, 'statusReportExport'])->name('admin.karyawan.status-report.export');


    });

    // Viewer Routes (accessible by admin, manager, viewer)
    Route::middleware(['viewer'])->group(function () {
        // Weekly work-hours summary
        Route::get('/admin/weekly-hours', [DashboardController::class, 'weeklyWorkHours'])->name('admin.weekly-hours');

        // Karyawan - Read Only
        Route::get('/admin/karyawan', [KaryawanController::class, 'dashboard'])->name('admin.karyawan.index');
        Route::get('/admin/karyawan/export', [KaryawanController::class, 'export'])->name('admin.karyawan.export');
        Route::get('/admin/karyawan/masa-percobaan', [KaryawanController::class, 'probationPage'])->name('admin.karyawan.probation');
        Route::get('/admin/karyawan/bpjs', [KaryawanController::class, 'bpjsPage'])->name('admin.karyawan.bpjs')->middleware('feature:bpjs');
        Route::get('/admin/karyawan/baju', [KaryawanController::class, 'bajuPage'])->name('admin.karyawan.baju')->middleware('feature:baju');
        Route::get('/admin/karyawan/mcu', [KaryawanController::class, 'mcuPage'])->name('admin.karyawan.mcu')->middleware('feature:mcu');
        Route::get('/admin/karyawan/bpjs/export', [KaryawanController::class, 'bpjsExport'])->name('admin.karyawan.bpjs.export')->middleware('feature:bpjs');
        Route::get('/admin/karyawan/baju/export', [KaryawanController::class, 'bajuExport'])->name('admin.karyawan.baju.export')->middleware('feature:baju');
        Route::get('/admin/karyawan/mcu/export', [KaryawanController::class, 'mcuExport'])->name('admin.karyawan.mcu.export')->middleware('feature:mcu');

        Route::get('/admin/karyawan/masa-percobaan/export', [KaryawanController::class, 'probationExport'])->name('admin.karyawan.probation.export');
        Route::post('/admin/karyawan/masa-percobaan/unlock', [KaryawanController::class, 'probationUnlock'])->name('admin.karyawan.probation.unlock')->middleware('throttle:5,1');
        Route::post('/admin/karyawan/masa-percobaan/lock', [KaryawanController::class, 'probationLock'])->name('admin.karyawan.probation.lock');

        // Attendance - Read Only
        Route::get('/admin/attendance', [AttendanceController::class, 'index'])->name('admin.attendance.index');
        Route::get('/admin/overtime', [OvertimeController::class, 'index'])->name('admin.overtime.index');
        Route::post('/admin/overtime/{attendance}/approve', [OvertimeController::class, 'approve'])->name('admin.overtime.approve');
        Route::post('/admin/overtime/{attendance}/reject', [OvertimeController::class, 'reject'])->name('admin.overtime.reject');
        Route::post('/admin/overtime/export', [OvertimeController::class, 'export'])->name('admin.overtime.export');
        Route::get('/admin/overtime/export/status', [OvertimeController::class, 'exportStatus'])->name('admin.overtime.export.status');
        Route::get('/admin/overtime/export/{exportFile}/download', [OvertimeController::class, 'exportDownload'])->name('admin.overtime.export.download');
        Route::get('/admin/attendance/report', [AttendanceController::class, 'report'])->name('admin.attendance.report');
        Route::get('/admin/attendance/export', [AttendanceController::class, 'export'])->name('admin.attendance.export');

        // Rekapitulasi (View + Export)
        Route::get('/admin/rekapitulasi', [\App\Http\Controllers\Admin\RekapitulasiController::class, 'index'])->name('admin.rekapitulasi.index');
        Route::get('/admin/rekapitulasi/export-excel', [\App\Http\Controllers\Admin\RekapitulasiController::class, 'exportExcel'])->name('admin.rekapitulasi.export-excel');
        Route::get('/admin/rekapitulasi/export-pdf', [\App\Http\Controllers\Admin\RekapitulasiController::class, 'exportPdf'])->name('admin.rekapitulasi.export-pdf');

        // Rekapitulasi Geographic (View + Export)
        Route::get('/admin/rekapitulasi/geographic', [\App\Http\Controllers\Admin\RekapitulasiController::class, 'geographicIndex'])->name('admin.rekapitulasi.geographic');

        // Admin Profile
        Route::get('/admin/profile', [\App\Http\Controllers\Admin\AdminProfileController::class, 'index'])->name('admin.profile.index');

        // Warning Letters Management (View only - API handles POST/PUT/DELETE)
        Route::get('/admin/warning-letters', [WarningLetterController::class, 'index'])->name('admin.warning-letters.index')->middleware('feature:sdm');
        Route::get('/admin/warning-letters/export', [WarningLetterController::class, 'export'])->name('admin.warning-letters.export')->middleware('feature:sdm');
        Route::get('/admin/call-letters', [\App\Http\Controllers\Admin\CallLetterController::class, 'index'])->name('admin.call-letters.index')->middleware('feature:sdm');
        Route::get('/admin/call-letters/{id}/document', [\App\Http\Controllers\Admin\CallLetterController::class, 'downloadDocument'])->name('admin.call-letters.document')->middleware('feature:sdm');

        // Calendar Agenda & Birthday (View only)
        Route::get('/admin/calendar', [EmployeeCalendarController::class, 'index'])->name('admin.calendar.index');
        Route::get('/admin/calendar/export-birthday', [EmployeeCalendarController::class, 'exportBirthday'])->name('admin.calendar.export-birthday');
    });

    // Payroll Management (Manager only)
    Route::middleware(['manager'])->group(function () {
        Route::get('/admin/payroll', [PayrollController::class, 'index'])->name('admin.payroll.index');
        Route::get('/admin/payroll/export', [PayrollController::class, 'export'])->name('admin.payroll.export');
    });

    // Account Management (Superadmin only)
    Route::middleware('auth')->group(function () {
        Route::get('/admin/account-management', [\App\Http\Controllers\Admin\AccountManagementController::class, 'index'])->name('admin.account-management.index');
        Route::get('/admin/feature-access', [\App\Http\Controllers\Admin\FeatureAccessController::class, 'index'])->name('admin.feature-access.index')->middleware('superadmin');
    });

    // Employee Routes (View only - API handles POST/PUT/DELETE)
    Route::get('/employee/attendance', [\App\Http\Controllers\Employee\AttendanceController::class, 'index'])->name('employee.attendance.index');
    Route::get('/employee/attendance/history', [\App\Http\Controllers\Employee\AttendanceController::class, 'historyPage'])->name('employee.attendance.history');

    // One Point Lesson (Employee view)
    Route::get('/employee/opls', [\App\Http\Controllers\Employee\OplController::class, 'index'])->name('employee.opls.index');
    // OPL popups for dashboard (session-authenticated)
    Route::get('/employee/opls/popups', [\App\Http\Controllers\Employee\OplController::class, 'getPopups'])->name('employee.opls.popups');
    Route::post('/employee/opls/{id}/mark-read', [\App\Http\Controllers\Employee\OplController::class, 'markRead']);

    // Employee Leave (View only - API handles POST/DELETE)
    Route::get('/employee/leave', [\App\Http\Controllers\Employee\LeaveController::class, 'index'])->name('employee.leave.index');

    // Employee Attendance Edit Requests (View only - Read-only)
    Route::get('/employee/attendance/edit-requests', [\App\Http\Controllers\Employee\AttendanceEditRequestController::class, 'index'])->name('employee.attendance.edit-requests');

    // Employee Attendance Clarifications (View only - read status)
    Route::get('/employee/attendance/clarifications', [\App\Http\Controllers\Employee\AttendanceClarificationController::class, 'index'])->name('employee.attendance.clarifications');


    // Employee Warning Letters (View only - Read-only)
    Route::get('/employee/warning-letters', [\App\Http\Controllers\Employee\WarningLetterController::class, 'index'])->name('employee.warning-letters.index');

    // Employee Payroll (View only)
    Route::get('/employee/payroll', [\App\Http\Controllers\Employee\PayrollController::class, 'index'])->name('employee.payroll.index');

    // Employee Profile (View only - API handles PUT)
    Route::get('/employee/profile', [\App\Http\Controllers\Employee\ProfileController::class, 'index'])->name('employee.profile.index');

    // Security Routes (protected by security middleware)
    Route::middleware(['security'])->prefix('security')->group(function () {
        Route::get('/scanner', [\App\Http\Controllers\Security\SecurityScannerController::class, 'index'])->name('security.scanner');
    });



    // Master Data Routes (Commented - Controllers not yet created)
    // Route::prefix('master')->group(function () {
    //     Route::resource('karyawan', \App\Http\Controllers\KaryawanController::class);
    //     Route::resource('departemen', \App\Http\Controllers\DepartemenController::class);
    //     Route::resource('jabatan', \App\Http\Controllers\JabatanController::class);
    // });

    // Absensi Routes (Commented - Controllers not yet created)
    // Route::prefix('absensi')->group(function () {
    //     Route::get('/', [\App\Http\Controllers\AbsensiController::class, 'index'])->name('absensi.index');
    //     Route::post('/store', [\App\Http\Controllers\AbsensiController::class, 'store'])->name('absensi.store');
    //     Route::get('/rekap', [\App\Http\Controllers\RekapController::class, 'index'])->name('rekap.index');
    // });

    // Settings Routes (Commented - Controllers not yet created)
    // Route::prefix('settings')->group(function () {
    //     Route::get('/jam-kerja', [\App\Http\Controllers\JamKerjaController::class, 'index'])->name('jam-kerja.index');
    //     Route::resource('users', \App\Http\Controllers\UserController::class);
    //     Route::get('/', [\App\Http\Controllers\SettingsController::class, 'index'])->name('settings.index');
    // });

    // Profile Routes (Commented - Controllers not yet created)
    // Route::get('/profile', [\App\Http\Controllers\ProfileController::class, 'edit'])->name('profile.edit');
    // Route::put('/profile', [\App\Http\Controllers\ProfileController::class, 'update'])->name('profile.update');
});

// Guest Monitoring Routes (public - no login required)
Route::prefix('guest')->group(function () {
    Route::get('/dashboard', [\App\Http\Controllers\Guest\GuestMonitoringController::class, 'dashboard'])->name('guest.dashboard');
    Route::get('/karyawan', [\App\Http\Controllers\Guest\GuestMonitoringController::class, 'karyawanPage'])->name('guest.karyawan');
    Route::get('/absensi', [\App\Http\Controllers\Guest\GuestMonitoringController::class, 'absensiPage'])->name('guest.absensi');
    Route::get('/interview', [\App\Http\Controllers\Guest\GuestMonitoringController::class, 'interviewPage'])->name('guest.interview');
});

// API Documentation Route (public - for mobile developers)
Route::get('/api/documentation', function () {
    return view('api.documentation');
})->name('api.documentation');
