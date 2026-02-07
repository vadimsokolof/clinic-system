<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\DoctorProfileController;
use App\Http\Controllers\DoctorController;
use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\PatientController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\ClinicSettingsController;
use App\Http\Controllers\LoginLogController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

Route::get('/login', [AuthController::class, 'showLogin'])
    ->middleware('guest')
    ->name('login');

Route::post('/login', [AuthController::class, 'login'])
    ->middleware(['guest', 'throttle:10,1']);

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::get('/dashboard', function () {
    $user = auth()->user();
    $doctorId = null;
    if ($user && $user->role === 'doctor') {
        $doctor = \App\Models\Doctor::where('user_id', $user->id)->first();
        $doctorId = $doctor?->id;
    }

    $today = now()->toDateString();
    $stats = [
        'today_appointments' => \App\Models\Appointment::when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->whereDate('starts_at', $today)
            ->count(),
        'today_canceled' => \App\Models\Appointment::when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->whereDate('starts_at', $today)
            ->where('status', 'canceled')
            ->count(),
        'today_done' => \App\Models\Appointment::when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->whereDate('starts_at', $today)
            ->where('status', 'done')
            ->count(),
        'today_visits' => \App\Models\Visit::when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->whereDate('visited_at', $today)
            ->count(),
        'upcoming' => \App\Models\Appointment::when($doctorId, fn ($q) => $q->where('doctor_id', $doctorId))
            ->where('starts_at', '>=', now())
            ->count(),
    ];

    return view('dashboard', compact('stats'));
})
    ->middleware('auth')
    ->name('dashboard');

Route::get('/api-test', function () {
    return view('api-test');
})
    ->middleware('auth')
    ->name('api.test');

Route::resource('patients', PatientController::class)
    ->middleware('auth');

Route::resource('doctors', DoctorController::class)
    ->middleware(['auth', 'role:admin']);

Route::resource('services', ServiceController::class)
    ->middleware(['auth', 'role:admin']);

Route::resource('users', UserController::class)
    ->middleware(['auth', 'role:admin']);

Route::get('/settings/clinic', [ClinicSettingsController::class, 'edit'])
    ->middleware(['auth', 'role:admin'])
    ->name('settings.clinic');

Route::put('/settings/clinic', [ClinicSettingsController::class, 'update'])
    ->middleware(['auth', 'role:admin'])
    ->name('settings.clinic.update');

Route::get('/login-logs', [LoginLogController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('login-logs.index');

Route::resource('appointments', AppointmentController::class)
    ->middleware('auth');

Route::get('/doctor-profile', [DoctorProfileController::class, 'show'])
    ->middleware(['auth', 'role:doctor'])
    ->name('doctor.profile');

Route::patch('/appointments/{appointment}/reschedule', [AppointmentController::class, 'reschedule'])
    ->middleware('auth')
    ->name('appointments.reschedule');

Route::get('/calendar', function () {
    $doctors = \App\Models\Doctor::with('user')->where('is_active', true)->orderBy('id')->get();
    $settings = \App\Models\ClinicSetting::query()->pluck('value', 'key')->toArray();
    $defaults = [
        'workday_start' => '08:00',
        'workday_end' => '20:00',
        'slot_minutes' => '30',
    ];
    $settings = $defaults + $settings;
    return view('calendar', compact('doctors', 'settings'));
})->middleware('auth')->name('calendar');

Route::get('/appointments-feed', [AppointmentController::class, 'feed'])
    ->middleware('auth')
    ->name('appointments.feed');

Route::get('/appointments-export', [AppointmentController::class, 'export'])
    ->middleware('auth')
    ->name('appointments.export');

Route::get('/appointments-export-excel', [AppointmentController::class, 'exportExcel'])
    ->middleware('auth')
    ->name('appointments.exportExcel');

Route::get('/appointments-status-report', [AppointmentController::class, 'statusReport'])
    ->middleware('auth')
    ->name('appointments.statusReport');

Route::get('/appointments-status-report-excel', [AppointmentController::class, 'statusReportExcel'])
    ->middleware('auth')
    ->name('appointments.statusReportExcel');

Route::get('/audit-log', [AuditLogController::class, 'index'])
    ->middleware(['auth', 'role:admin'])
    ->name('audit.index');

Route::get('/audit-log/{log}', [AuditLogController::class, 'show'])
    ->middleware(['auth', 'role:admin'])
    ->name('audit.show');

Route::resource('visits', VisitController::class)
    ->middleware('auth');

Route::get('/visits-export', [VisitController::class, 'export'])
    ->middleware('auth')
    ->name('visits.export');

Route::get('/visits-export-excel', [VisitController::class, 'exportExcel'])
    ->middleware('auth')
    ->name('visits.exportExcel');
