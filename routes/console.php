<?php

use App\Mail\AppointmentNotification;
use App\Models\Appointment;
use App\Models\AppointmentNotification as AppointmentNotificationLog;
use App\Support\SmsSender;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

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
