<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Service;
use App\Mail\AppointmentNotification;
use App\Support\AuditLogger;
use App\Support\ExcelXml;
use App\Support\SmsSender;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $request = request();
        $query = $this->appointmentsForUser($request)
            ->orderByDesc('starts_at');

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('from')) {
            $query->whereDate('starts_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('starts_at', '<=', $request->date('to'));
        }
        if ($request->filled('q')) {
            $q = trim($request->string('q'));
            $query->where(function ($sub) use ($q) {
                $sub->whereHas('patient', function ($p) use ($q) {
                    $p->where('last_name', 'ilike', "%{$q}%")
                        ->orWhere('first_name', 'ilike', "%{$q}%")
                        ->orWhere('middle_name', 'ilike', "%{$q}%")
                        ->orWhere('phone', 'ilike', "%{$q}%")
                        ->orWhere('email', 'ilike', "%{$q}%");
                })->orWhereHas('doctor.user', function ($d) use ($q) {
                    $d->where('name', 'ilike', "%{$q}%")
                        ->orWhere('email', 'ilike', "%{$q}%");
                })->orWhereHas('service', function ($s) use ($q) {
                    $s->where('name', 'ilike', "%{$q}%");
                });
            });
        }

        $appointments = $query->paginate(20)->withQueryString();
        $doctors = $this->doctorsForUser($request);

        return view('appointments.index', compact('appointments', 'doctors'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $patients = Patient::orderBy('last_name')->orderBy('first_name')->get();
        $doctors = $this->doctorsForUser(request());
        $services = Service::where('is_active', true)->orderBy('name')->get();

        $defaults = [
            'starts_at' => null,
        ];
        if (request()->filled('starts_at')) {
            $defaults['starts_at'] = request()->string('starts_at');
        }

        return view('appointments.create', compact('patients', 'doctors', 'services', 'defaults'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validateAppointment($request);
        $data = $this->enforceDoctorScope($request, $data);
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;

        $appointment = Appointment::create($data);
        AuditLogger::log($request->user(), 'created', $appointment, null, $appointment->toArray(), $request);
        $this->notifyPatient($appointment, 'created');

        return redirect()->route('appointments.show', $appointment)->with('success', 'Appointment created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Appointment $appointment)
    {
        $this->ensureAppointmentAccess($appointment, request());
        $appointment->load(['patient', 'doctor.user', 'service', 'createdBy', 'updatedBy']);

        return view('appointments.show', compact('appointment'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Appointment $appointment)
    {
        $this->ensureAppointmentAccess($appointment, request());
        $patients = Patient::orderBy('last_name')->orderBy('first_name')->get();
        $doctors = $this->doctorsForUser(request());
        $services = Service::where('is_active', true)->orderBy('name')->get();

        return view('appointments.edit', compact('appointment', 'patients', 'doctors', 'services'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Appointment $appointment)
    {
        $data = $this->validateAppointment($request);
        $this->ensureAppointmentAccess($appointment, $request);
        $data = $this->enforceDoctorScope($request, $data);
        $this->ensureRegistrarLimits($request, $data, $appointment);
        $data['updated_by'] = $request->user()->id;

        $before = $appointment->toArray();
        $appointment->update($data);
        AuditLogger::log($request->user(), 'updated', $appointment, $before, $appointment->toArray(), $request);
        $this->notifyOnUpdate($appointment, $before);

        return redirect()->route('appointments.show', $appointment)->with('success', 'Appointment updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Appointment $appointment)
    {
        $this->ensureAppointmentAccess($appointment, request());
        $this->ensureDeleteAllowed(request());
        $before = $appointment->toArray();
        $appointment->delete();
        AuditLogger::log(request()->user(), 'deleted', $appointment, $before, null, request());

        return redirect()->route('appointments.index')->with('success', 'Appointment deleted.');
    }

    public function feed(Request $request)
    {
        $query = $this->appointmentsForUser($request)
            ->orderBy('starts_at');

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }

        $appointments = $query->get();

        $events = $appointments->map(function (Appointment $appointment) {
            $patientName = trim($appointment->patient?->last_name.' '.$appointment->patient?->first_name);
            $doctorName = $appointment->doctor?->user?->name ?? 'Doctor';
            $serviceName = $appointment->service?->name ?? 'Service';

            return [
                'title' => $patientName !== '' ? $patientName.' — '.$serviceName : $serviceName,
                'id' => (string) $appointment->id,
                'start' => $appointment->starts_at->toIso8601String(),
                'end' => $appointment->ends_at?->toIso8601String(),
                'url' => route('appointments.show', $appointment),
                'backgroundColor' => match ($appointment->status) {
                    'scheduled' => '#2f4bff',
                    'moved' => '#f39c12',
                    'canceled' => '#e74c3c',
                    'done' => '#2ecc71',
                    default => '#2f4bff',
                },
                'borderColor' => match ($appointment->status) {
                    'scheduled' => '#2f4bff',
                    'moved' => '#f39c12',
                    'canceled' => '#e74c3c',
                    'done' => '#2ecc71',
                    default => '#2f4bff',
                },
                'extendedProps' => [
                    'doctor' => $doctorName,
                    'status' => $appointment->status,
                ],
            ];
        });

        return response()->json($events);
    }

    public function export(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'string', Rule::in(['scheduled', 'moved', 'canceled', 'done'])],
            'doctor_id' => ['nullable', 'integer'],
        ]);

        $query = $this->appointmentsForUser($request)
            ->orderBy('starts_at');

        if ($request->filled('from')) {
            $query->whereDate('starts_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('starts_at', '<=', $request->date('to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        $appointments = $query->get();

        $filename = 'appointments_' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = static function () use ($appointments) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, [
                'Start',
                'End',
                'Status',
                'Patient',
                'Phone',
                'Doctor',
                'Service',
                'Notes',
                'Cancel reason',
            ]);

            foreach ($appointments as $appointment) {
                $patientName = trim(($appointment->patient?->last_name ?? '').' '.($appointment->patient?->first_name ?? '').' '.($appointment->patient?->middle_name ?? ''));
                $doctorName = $appointment->doctor?->user?->name ?? '';
                $serviceName = $appointment->service?->name ?? '';

                fputcsv($out, [
                    $appointment->starts_at?->format('Y-m-d H:i'),
                    $appointment->ends_at?->format('Y-m-d H:i'),
                    $appointment->status,
                    $patientName,
                    $appointment->patient?->phone ?? '',
                    $doctorName,
                    $serviceName,
                    $appointment->notes,
                    $appointment->cancel_reason,
                ]);
            }

            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportExcel(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', 'string', Rule::in(['scheduled', 'moved', 'canceled', 'done'])],
            'doctor_id' => ['nullable', 'integer'],
        ]);

        $query = $this->appointmentsForUser($request)
            ->orderBy('starts_at');

        if ($request->filled('from')) {
            $query->whereDate('starts_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('starts_at', '<=', $request->date('to'));
        }
        if ($request->filled('status')) {
            $query->where('status', $request->string('status'));
        }
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        $appointments = $query->get();
        $rows = [];

        foreach ($appointments as $appointment) {
            $patientName = trim(($appointment->patient?->last_name ?? '').' '.($appointment->patient?->first_name ?? '').' '.($appointment->patient?->middle_name ?? ''));
            $doctorName = $appointment->doctor?->user?->name ?? '';
            $serviceName = $appointment->service?->name ?? '';

            $rows[] = [
                $appointment->starts_at?->format('Y-m-d H:i'),
                $appointment->ends_at?->format('Y-m-d H:i'),
                $appointment->status,
                $patientName,
                $appointment->patient?->phone ?? '',
                $doctorName,
                $serviceName,
                $appointment->notes,
                $appointment->cancel_reason,
            ];
        }

        $filename = 'appointments_' . now()->format('Ymd_His') . '.xls';

        return ExcelXml::stream($filename, [
            'Start',
            'End',
            'Status',
            'Patient',
            'Phone',
            'Doctor',
            'Service',
            'Notes',
            'Cancel reason',
        ], $rows);
    }

    public function statusReport(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'doctor_id' => ['nullable', 'integer'],
        ]);

        $query = $this->appointmentsForUser($request);

        if ($request->filled('from')) {
            $query->whereDate('starts_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('starts_at', '<=', $request->date('to'));
        }
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        $rows = $query->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->orderBy('status')
            ->get();

        $filename = 'appointments_status_' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = static function () use ($rows) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, ['Status', 'Total']);
            foreach ($rows as $row) {
                fputcsv($out, [$row->status, $row->total]);
            }
            fclose($out);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function statusReportExcel(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'doctor_id' => ['nullable', 'integer'],
        ]);

        $query = $this->appointmentsForUser($request)
            ->selectRaw("status, count(*) as total")
            ->groupBy('status')
            ->orderBy('status');

        if ($request->filled('from')) {
            $query->whereDate('starts_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('starts_at', '<=', $request->date('to'));
        }
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        $rows = $query->get()->map(function ($row) {
            return [
                $row->status,
                (string) $row->total,
            ];
        })->all();

        $filename = 'appointments_status_' . now()->format('Ymd_His') . '.xls';

        return ExcelXml::stream($filename, [
            'Status',
            'Total',
        ], $rows);
    }

    public function reschedule(Request $request, Appointment $appointment)
    {
        $this->ensureAppointmentAccess($appointment, $request);

        $data = $request->validate([
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $settings = \App\Models\ClinicSetting::query()->pluck('value', 'key')->toArray();
        $defaults = [
            'workday_start' => '08:00',
            'workday_end' => '20:00',
            'slot_minutes' => '30',
        ];
        $settings = $defaults + $settings;

        if (empty($data['ends_at'])) {
            $start = \Carbon\Carbon::parse($data['starts_at']);
            $data['ends_at'] = $start->copy()->addMinutes((int) $settings['slot_minutes'])->toDateTimeString();
        }

        $startTime = \Carbon\Carbon::parse($data['starts_at'])->format('H:i');
        $endTime = \Carbon\Carbon::parse($data['ends_at'])->format('H:i');
        if ($startTime < $settings['workday_start'] || $endTime > $settings['workday_end']) {
            return response()->json(['ok' => false, 'error' => 'Outside working hours'], 422);
        }

        $before = $appointment->toArray();
        $appointment->starts_at = $data['starts_at'];
        $appointment->ends_at = $data['ends_at'] ?? null;
        if (!in_array($appointment->status, ['canceled', 'done'], true)) {
            $appointment->status = 'moved';
        }
        $appointment->updated_by = $request->user()->id;
        $appointment->save();

        AuditLogger::log($request->user(), 'updated', $appointment, $before, $appointment->toArray(), $request);
        $this->notifyOnUpdate($appointment, $before);

        return response()->json(['ok' => true]);
    }

    private function notifyPatient(Appointment $appointment, string $type): void
    {
        $appointment->loadMissing(['patient', 'doctor.user', 'service']);
        $email = $appointment->patient?->email;
        $phone = $appointment->patient?->phone;

        if (!$email) {
            // continue to SMS if configured
        } else {
            Mail::to($email)->send(new AppointmentNotification($appointment, $type));
        }

        if ($phone && ($appointment->patient?->preferred_contact === 'sms')) {
            $message = $this->buildSmsMessage($appointment, $type);
            SmsSender::send($phone, $message, [
                'appointment_id' => $appointment->id,
                'type' => $type,
            ]);
        }
    }

    private function buildSmsMessage(Appointment $appointment, string $type): string
    {
        $date = $appointment->starts_at?->format('Y-m-d');
        $time = $appointment->starts_at?->format('H:i');
        $doctor = $appointment->doctor?->user?->name ?? 'Doctor';
        $service = $appointment->service?->name ?? 'Service';

        if (in_array($type, ['reminder_24h', 'reminder_2h'], true)) {
            return "Reminder: appointment {$date} {$time} with {$doctor} ({$service}).";
        }

        return "Appointment {$type}: {$date} {$time} with {$doctor} ({$service}).";
    }

    /**
     * @param  array<string, mixed>  $before
     */
    private function notifyOnUpdate(Appointment $appointment, array $before): void
    {
        $type = null;

        if (($before['status'] ?? null) !== $appointment->status) {
            $type = $appointment->status;
        } elseif (($before['starts_at'] ?? null) !== $appointment->starts_at?->toDateTimeString()) {
            $type = 'moved';
        }

        if ($type) {
            $this->notifyPatient($appointment, $type);
        }
    }

    private function appointmentsForUser(Request $request)
    {
        $query = Appointment::with(['patient', 'doctor.user', 'service']);
        $user = $request->user();

        if ($user && $user->role === 'doctor') {
            $doctor = Doctor::where('user_id', $user->id)->first();
            if (!$doctor) {
                return $query->whereRaw('1=0');
            }
            $query->where('doctor_id', $doctor->id);
        }

        return $query;
    }

    private function doctorsForUser(Request $request)
    {
        $user = $request->user();
        if ($user && $user->role === 'doctor') {
            return Doctor::with('user')->where('user_id', $user->id)->get();
        }

        return Doctor::with('user')->where('is_active', true)->orderBy('id')->get();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function enforceDoctorScope(Request $request, array $data): array
    {
        $user = $request->user();
        if ($user && $user->role === 'doctor') {
            $doctor = Doctor::where('user_id', $user->id)->first();
            if (!$doctor) {
                abort(403);
            }
            $data['doctor_id'] = $doctor->id;
        }

        return $data;
    }

    private function ensureAppointmentAccess(Appointment $appointment, Request $request): void
    {
        $user = $request->user();
        if ($user && $user->role === 'doctor') {
            $doctor = Doctor::where('user_id', $user->id)->first();
            if (!$doctor || $appointment->doctor_id !== $doctor->id) {
                abort(403);
            }
        }
    }

    private function ensureDeleteAllowed(Request $request): void
    {
        $role = $request->user()?->role;
        if ($role === 'doctor' || $role === 'registrar') {
            abort(403);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function ensureRegistrarLimits(Request $request, array $data, Appointment $appointment): void
    {
        $role = $request->user()?->role;
        if ($role !== 'registrar') {
            return;
        }

        if (array_key_exists('status', $data) && $data['status'] !== $appointment->status) {
            abort(403);
        }

        if (array_key_exists('doctor_id', $data) && (int) $data['doctor_id'] !== (int) $appointment->doctor_id) {
            abort(403);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validateAppointment(Request $request): array
    {
        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'service_id' => ['nullable', 'integer', 'exists:services,id'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'status' => ['required', 'string', Rule::in(['scheduled', 'moved', 'canceled', 'done'])],
            'cancel_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
        ]);

        $settings = \App\Models\ClinicSetting::query()->pluck('value', 'key')->toArray();
        $defaults = [
            'workday_start' => '08:00',
            'workday_end' => '20:00',
            'slot_minutes' => '30',
        ];
        $settings = $defaults + $settings;

        if (!empty($data['starts_at']) && empty($data['ends_at'])) {
            $start = \Carbon\Carbon::parse($data['starts_at']);
            $end = $start->copy()->addMinutes((int) $settings['slot_minutes']);
            $data['ends_at'] = $end->toDateTimeString();
        }

        if (!empty($data['starts_at'])) {
            $startTime = \Carbon\Carbon::parse($data['starts_at'])->format('H:i');
            $endTime = !empty($data['ends_at']) ? \Carbon\Carbon::parse($data['ends_at'])->format('H:i') : $startTime;
            if ($startTime < $settings['workday_start'] || $endTime > $settings['workday_end']) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'starts_at' => ['Appointment is outside clinic working hours.'],
                ]);
            }
        }

        return $data;
    }
}
