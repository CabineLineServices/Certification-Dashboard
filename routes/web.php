<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CertificationController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeeController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/profile-photo/{path}', function (string $path) {
    abort_unless(str_starts_with($path, 'profile-photos/'), 404);

    $disk = Storage::disk('public');
    abort_unless($disk->exists($path), 404);

    return $disk->response($path);
})->where('path', 'profile-photos/.*')->name('profile.photo.file');

// Temporary one-click database seeder route for Vercel
Route::get('/seed-data', function () {
    try {
        ini_set('max_execution_time', 300);
        $seeder = new \Database\Seeders\DatabaseSeeder();
        $seeder->run();
        return response()->json([
            'status' => 'success',
            'message' => 'Semua data pegawai, sertifikasi, dan matriks berhasil di-import ke cloud!',
            'users_count' => \App\Models\User::count(),
            'certifications_count' => \App\Models\Certification::count(),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'status' => 'error',
            'message' => $e->getMessage(),
        ], 500);
    }
});

// Public CORS-enabled API Overview for Aerocabin Real-time Sync
Route::match(['get', 'options'], '/api/overview', function () {
    $today = \Carbon\Carbon::today();

    $totalEmployees = \App\Models\User::where('role', 'employee')->count();
    $totalCertifications = \App\Models\Certification::count();

    $employees = \App\Models\User::where('role', 'employee')->with('certifications')->get();
    $totalAchievements = $employees->sum('training_achievement');
    $avgAchievement = $totalEmployees > 0 ? round($totalAchievements / $totalEmployees, 1) : 100.0;

    $expiringCount = \App\Models\Certification::whereNotNull('expiry_date')
        ->whereDate('expiry_date', '>=', $today)
        ->whereDate('expiry_date', '<=', $today->copy()->addDays(60))
        ->count();

    $expiredCount = \App\Models\Certification::whereNotNull('expiry_date')
        ->whereDate('expiry_date', '<', $today)
        ->count();

    $activeCount = \App\Models\Certification::where(function ($q) use ($today) {
        $q->whereNull('expiry_date')
          ->orWhereDate('expiry_date', '>', $today->copy()->addDays(60));
    })->count();

    // Top 6 modules
    $certificateTypes = \App\Models\Certification::select('certificate_name')
        ->selectRaw('COUNT(*) as total_count')
        ->groupBy('certificate_name')
        ->orderBy('total_count', 'desc')
        ->take(6)
        ->get();

    $moduleLabels = $certificateTypes->pluck('certificate_name')->toArray();
    $moduleCounts = $certificateTypes->pluck('total_count')->toArray();

    // Actionable highlights (Expiring & Expired items)
    $highlights = \App\Models\Certification::with('user')
        ->whereNotNull('expiry_date')
        ->whereDate('expiry_date', '<=', $today->copy()->addDays(60))
        ->orderBy('expiry_date', 'asc')
        ->take(10)
        ->get()
        ->map(function ($cert) use ($today) {
            $daysLeft = (int) $today->diffInDays(\Carbon\Carbon::parse($cert->expiry_date), false);
            return [
                'name' => $cert->user->name ?? 'Teknisi',
                'id' => $cert->user->employee_number ?? $cert->user_id,
                'cert' => $cert->certificate_name,
                'expiry' => $cert->expiry_date,
                'daysLeft' => $daysLeft,
                'status' => $daysLeft <= 0 ? 'danger' : 'warning',
                'dept' => $cert->user->unit ?? 'Maintenance'
            ];
        });

    $data = [
        'title' => "LCU Certification & Training",
        'stats' => [
            'totalEmployees' => $totalEmployees,
            'totalCertifications' => $totalCertifications,
            'activeCount' => $activeCount,
            'expiringCount' => $expiringCount,
            'expiredCount' => $expiredCount,
            'avgAchievement' => $avgAchievement
        ],
        'chartDistribution' => [
            'labels' => ['Aktif (>60 Hari)', 'Warning (≤60 Hari)', 'Expired (<0 Hari)'],
            'data' => [$activeCount, $expiringCount, $expiredCount],
            'colors' => ['#10b981', '#f59e0b', '#f43f5e']
        ],
        'chartModules' => [
            'labels' => !empty($moduleLabels) ? $moduleLabels : ['Human Factor', 'SMS', 'EASA Part 145', 'CASR Part 145', 'Fuel Tank Safety', 'Quality System'],
            'data' => !empty($moduleCounts) ? $moduleCounts : [312, 298, 265, 240, 220, 195],
            'color' => '#38bdf8'
        ],
        'highlights' => $highlights->values()->toArray()
    ];

    return response()->json(['success' => true, 'data' => $data])
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Methods', 'GET, OPTIONS')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization');
});

// Redirect root to login / dashboard
Route::get('/', function () {
    return auth()->check() ? redirect()->route('dashboard') : redirect()->route('login');
});

// Authentication Routes
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/profile', [AuthController::class, 'showProfile'])->name('profile');
    Route::put('/profile', [AuthController::class, 'updateProfile'])->name('profile.update');
    Route::post('/profile/photo', [AuthController::class, 'uploadProfilePhoto'])->name('profile.photo');
    Route::put('/profile/password', [AuthController::class, 'updatePassword'])->name('profile.password');

    // Superadmin (LCU) Routes
    Route::middleware('role:superadmin')->group(function () {
        // Certifications Management & Audit
        Route::get('/certifications/template', [CertificationController::class, 'downloadTemplate'])->name('certifications.template');
        Route::get('/certifications/export', [CertificationController::class, 'export'])->name('certifications.export');
        Route::get('/certifications/export-matrix', [CertificationController::class, 'exportMatrix'])->name('certifications.export-matrix');
        Route::post('/certifications/import', [CertificationController::class, 'import'])->name('certifications.import');
        Route::post('/certifications/{certification}/send-reminder', [CertificationController::class, 'sendReminder'])->name('certifications.send-reminder');
        Route::resource('certifications', CertificationController::class);


        // Employee Management
        Route::resource('employees', EmployeeController::class);

        // User / Akun Management
        Route::resource('users', UserController::class);

        // Reminder Settings
        Route::get('/settings/reminder', [SettingController::class, 'reminder'])->name('settings.reminder');
        Route::put('/settings/reminder', [SettingController::class, 'updateReminder'])->name('settings.reminder.update');
        Route::post('/settings/reminder/trigger', [SettingController::class, 'triggerManualReminders'])->name('settings.reminder.trigger');

        // Job Training Matrix (TrainingMan)
        Route::get('/settings/matrix', [\App\Http\Controllers\JobTrainingMatrixController::class, 'index'])->name('matrix.index');
        Route::post('/settings/matrix', [\App\Http\Controllers\JobTrainingMatrixController::class, 'store'])->name('matrix.store');
        Route::put('/settings/matrix/{matrix}', [\App\Http\Controllers\JobTrainingMatrixController::class, 'update'])->name('matrix.update');
        Route::delete('/settings/matrix/{matrix}', [\App\Http\Controllers\JobTrainingMatrixController::class, 'destroy'])->name('matrix.destroy');

        // Certificate Types Directory & Analytics
        Route::get('/certificate-types', [\App\Http\Controllers\CertificateTypeController::class, 'index'])->name('certificate-types.index');
        Route::get('/certificate-types/{name}', [\App\Http\Controllers\CertificateTypeController::class, 'show'])->name('certificate-types.show');

        // Reports & Exports
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/export-csv', [ReportController::class, 'exportCsv'])->name('reports.export-csv');
        Route::get('/reports/print', [ReportController::class, 'printView'])->name('reports.print');
    });
});

