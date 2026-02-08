<?php

use App\Mail\AppointmentNotification;
use App\Models\Appointment;
use App\Models\AppointmentNotification as AppointmentNotificationLog;
use App\Models\Doctor;
use App\Models\User;
use App\Support\SmsSender;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('clinic:create-user {email} {name} {role} {--password=}', function () {
    $email = (string) $this->argument('email');
    $name = (string) $this->argument('name');
    $role = strtolower((string) $this->argument('role'));

    if (!in_array($role, ['admin', 'doctor', 'registrar'], true)) {
        $this->error('Role must be: admin, doctor, registrar');
        return 1;
    }

    $password = (string) ($this->option('password') ?? '');
    if ($password === '') {
        $password = (string) $this->secret('Password');
    }
    if ($password === '') {
        $this->error('Password is required.');
        return 1;
    }

    $user = User::where('email', $email)->first() ?? new User();
    $user->email = $email;
    $user->name = $name;
    $user->role = $role;
    $user->password = Hash::make($password);
    $user->save();

    if ($role === 'doctor') {
        Doctor::firstOrCreate(['user_id' => $user->id], ['is_active' => true]);
    }

    $this->info("User saved: {$user->email} ({$user->role})");
    return 0;
})->purpose('Create or update a clinic user.');

Artisan::command('clinic:send-appointment-reminders', function () {
    $now = now();
    $windows = [
        'reminder_24h' => [$now->copy()->addHours(24), $now->copy()->addHours(24)->addMinutes(5)],
        'reminder_2h' => [$now->copy()->addHours(2), $now->copy()->addHours(2)->addMinutes(5)],
    ];

    foreach ($windows as $type => [$from, $to]) {
        $appointments = Appointment::with(['patient', 'doctor.user', 'service'])
            ->whereIn('status', ['scheduled', 'moved'])
            ->whereBetween('starts_at', [$from, $to])
            ->whereHas('patient', function ($q) {
                $q->whereNotNull('email')
                    ->orWhere(function ($sub) {
                        $sub->whereNotNull('phone')
                            ->where('preferred_contact', 'sms');
                    });
            })
            ->whereDoesntHave('notifications', function ($q) use ($type) {
                $q->where('type', $type);
            })
            ->get();

        foreach ($appointments as $appointment) {
            $email = $appointment->patient?->email;
            if (!$email) {
                // continue to SMS if configured
            } else {
                Mail::to($email)->send(new AppointmentNotification($appointment, $type));
            }

            $phone = $appointment->patient?->phone;
            if ($phone && ($appointment->patient?->preferred_contact === 'sms')) {
                $date = $appointment->starts_at?->format('Y-m-d');
                $time = $appointment->starts_at?->format('H:i');
                $doctor = $appointment->doctor?->user?->name ?? 'Doctor';
                $service = $appointment->service?->name ?? 'Service';
                $message = "Reminder: appointment {$date} {$time} with {$doctor} ({$service}).";
                SmsSender::send($phone, $message, [
                    'appointment_id' => $appointment->id,
                    'type' => $type,
                ]);
            }

            AppointmentNotificationLog::create([
                'appointment_id' => $appointment->id,
                'type' => $type,
                'sent_at' => now(),
            ]);
        }
    }

    $this->info('Reminders processed.');
})->purpose('Send appointment reminders (24h and 2h).');

Schedule::command('clinic:send-appointment-reminders')->everyFiveMinutes();
