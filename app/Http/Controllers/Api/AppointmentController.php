<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\AppointmentNotification;
use App\Models\Appointment;
use App\Models\Doctor;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class AppointmentController extends Controller
{
    public function index(Request $request)
    {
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

        return response()->json($appointments);
    }

    public function show(Appointment $appointment, Request $request)
    {
        $this->ensureAppointmentAccess($appointment, $request);
        $appointment->load(['patient', 'doctor.user', 'service', 'createdBy', 'updatedBy']);

        return response()->json(['data' => $appointment]);
    }

    public function store(Request $request)
    {
        $data = $this->validateAppointment($request);
        $data = $this->enforceDoctorScope($request, $data);
        $data['created_by'] = $request->user()->id;
        $data['updated_by'] = $request->user()->id;

        $appointment = Appointment::create($data);
        AuditLogger::log($request->user(), 'created', $appointment, null, $appointment->toArray(), $request);
        $this->notifyPatient($appointment, 'created');

        return response()->json(['data' => $appointment], 201);
    }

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

        return response()->json(['data' => $appointment]);
    }

    public function destroy(Appointment $appointment, Request $request)
    {
        $this->ensureAppointmentAccess($appointment, $request);
        $this->ensureDeleteAllowed($request);
        $before = $appointment->toArray();
        $appointment->delete();
        AuditLogger::log($request->user(), 'deleted', $appointment, $before, null, $request);

        return response()->json(['message' => 'Appointment deleted.']);
    }

    private function notifyPatient(Appointment $appointment, string $type): void
    {
        $appointment->loadMissing(['patient', 'doctor.user', 'service']);
        $email = $appointment->patient?->email;

        if (!$email) {
            return;
        }

        Mail::to($email)->send(new AppointmentNotification($appointment, $type));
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
