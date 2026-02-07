<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use App\Models\Visit;
use App\Support\AuditLogger;
use Illuminate\Http\Request;

class VisitController extends Controller
{
    public function index(Request $request)
    {
        $query = $this->visitsForUser($request)
            ->orderByDesc('visited_at');

        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }
        if ($request->filled('from')) {
            $query->whereDate('visited_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('visited_at', '<=', $request->date('to'));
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
                });
            });
        }

        $visits = $query->paginate(20)->withQueryString();

        return response()->json($visits);
    }

    public function show(Visit $visit, Request $request)
    {
        $this->ensureVisitAccess($visit, $request);
        $visit->load(['patient', 'doctor.user', 'appointment']);

        return response()->json(['data' => $visit]);
    }

    public function store(Request $request)
    {
        $data = $this->validateVisit($request);
        $data = $this->enforceDoctorScope($request, $data);
        $data['created_by'] = $request->user()->id;

        $visit = Visit::create($data);
        AuditLogger::log($request->user(), 'created', $visit, null, $visit->toArray(), $request);

        return response()->json(['data' => $visit], 201);
    }

    public function update(Request $request, Visit $visit)
    {
        if ($request->user()?->role === 'registrar') {
            abort(403);
        }
        $data = $this->validateVisit($request);
        $this->ensureVisitAccess($visit, $request);
        $data = $this->enforceDoctorScope($request, $data);

        $before = $visit->toArray();
        $visit->update($data);
        AuditLogger::log($request->user(), 'updated', $visit, $before, $visit->toArray(), $request);

        return response()->json(['data' => $visit]);
    }

    public function destroy(Visit $visit, Request $request)
    {
        $this->ensureVisitAccess($visit, $request);
        $this->ensureDeleteAllowed($request);
        $before = $visit->toArray();
        $visit->delete();
        AuditLogger::log($request->user(), 'deleted', $visit, $before, null, $request);

        return response()->json(['message' => 'Visit deleted.']);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateVisit(Request $request): array
    {
        $data = $request->validate([
            'patient_id' => ['required', 'integer', 'exists:patients,id'],
            'doctor_id' => ['required', 'integer', 'exists:doctors,id'],
            'appointment_id' => ['nullable', 'integer', 'exists:appointments,id'],
            'visited_at' => ['required', 'date'],
            'notes' => ['nullable', 'string'],
        ]);

        $settings = \App\Models\ClinicSetting::query()->pluck('value', 'key')->toArray();
        $defaults = [
            'workday_start' => '08:00',
            'workday_end' => '20:00',
        ];
        $settings = $defaults + $settings;

        $time = \Carbon\Carbon::parse($data['visited_at'])->format('H:i');
        if ($time < $settings['workday_start'] || $time > $settings['workday_end']) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'visited_at' => ['Visit is outside clinic working hours.'],
            ]);
        }

        return $data;
    }

    private function visitsForUser(Request $request)
    {
        $query = Visit::with(['patient', 'doctor.user', 'appointment']);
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

    private function ensureVisitAccess(Visit $visit, Request $request): void
    {
        $user = $request->user();
        if ($user && $user->role === 'doctor') {
            $doctor = Doctor::where('user_id', $user->id)->first();
            if (!$doctor || $visit->doctor_id !== $doctor->id) {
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
}
