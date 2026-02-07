<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Patient;
use App\Models\Visit;
use App\Support\AuditLogger;
use App\Support\ExcelXml;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class VisitController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $request = request();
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
        $doctors = $this->doctorsForUser($request);

        return view('visits.index', compact('visits', 'doctors'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $patients = Patient::orderBy('last_name')->orderBy('first_name')->get();
        $doctors = $this->doctorsForUser(request());
        $appointments = $this->appointmentsForUser(request())
            ->orderByDesc('starts_at')
            ->limit(50)
            ->get();

        $defaults = [
            'patient_id' => null,
            'doctor_id' => null,
            'appointment_id' => null,
            'visited_at' => null,
        ];

        if (request()->filled('appointment_id')) {
            $appointment = $this->appointmentsForUser(request())
                ->where('id', request()->integer('appointment_id'))
                ->first();

            if ($appointment) {
                $defaults['appointment_id'] = $appointment->id;
                $defaults['patient_id'] = $appointment->patient_id;
                $defaults['doctor_id'] = $appointment->doctor_id;
                $defaults['visited_at'] = $appointment->starts_at?->format('Y-m-d\\TH:i');
            }
        }

        return view('visits.create', compact('patients', 'doctors', 'appointments', 'defaults'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validateVisit($request);
        $data = $this->enforceDoctorScope($request, $data);
        $data['created_by'] = $request->user()->id;

        $visit = Visit::create($data);
        AuditLogger::log($request->user(), 'created', $visit, null, $visit->toArray(), $request);

        return redirect()->route('visits.show', $visit)->with('success', 'Visit created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Visit $visit)
    {
        $this->ensureVisitAccess($visit, request());
        $visit->load(['patient', 'doctor.user', 'appointment']);

        return view('visits.show', compact('visit'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Visit $visit)
    {
        if (request()->user()?->role === 'registrar') {
            abort(403);
        }
        $this->ensureVisitAccess($visit, request());
        $patients = Patient::orderBy('last_name')->orderBy('first_name')->get();
        $doctors = $this->doctorsForUser(request());
        $appointments = $this->appointmentsForUser(request())
            ->orderByDesc('starts_at')
            ->limit(50)
            ->get();

        return view('visits.edit', compact('visit', 'patients', 'doctors', 'appointments'));
    }

    /**
     * Update the specified resource in storage.
     */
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

        return redirect()->route('visits.show', $visit)->with('success', 'Visit updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Visit $visit)
    {
        $this->ensureVisitAccess($visit, request());
        $this->ensureDeleteAllowed(request());
        $before = $visit->toArray();
        $visit->delete();
        AuditLogger::log(request()->user(), 'deleted', $visit, $before, null, request());

        return redirect()->route('visits.index')->with('success', 'Visit deleted.');
    }

    public function export(Request $request)
    {
        $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'doctor_id' => ['nullable', 'integer'],
        ]);

        $query = $this->visitsForUser($request)
            ->orderBy('visited_at');

        if ($request->filled('from')) {
            $query->whereDate('visited_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('visited_at', '<=', $request->date('to'));
        }
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        $visits = $query->get();

        $filename = 'visits_' . now()->format('Ymd_His') . '.csv';
        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = static function () use ($visits) {
            $out = fopen('php://output', 'w');
            fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));
            fputcsv($out, [
                'Visited at',
                'Patient',
                'Phone',
                'Doctor',
                'Appointment ID',
                'Notes',
            ]);

            foreach ($visits as $visit) {
                $patientName = trim(($visit->patient?->last_name ?? '').' '.($visit->patient?->first_name ?? '').' '.($visit->patient?->middle_name ?? ''));
                $doctorName = $visit->doctor?->user?->name ?? '';

                fputcsv($out, [
                    $visit->visited_at?->format('Y-m-d H:i'),
                    $patientName,
                    $visit->patient?->phone ?? '',
                    $doctorName,
                    $visit->appointment_id ?? '',
                    $visit->notes,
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
            'doctor_id' => ['nullable', 'integer'],
        ]);

        $query = $this->visitsForUser($request)
            ->orderBy('visited_at');

        if ($request->filled('from')) {
            $query->whereDate('visited_at', '>=', $request->date('from'));
        }
        if ($request->filled('to')) {
            $query->whereDate('visited_at', '<=', $request->date('to'));
        }
        if ($request->filled('doctor_id')) {
            $query->where('doctor_id', $request->integer('doctor_id'));
        }

        $visits = $query->get();
        $rows = [];

        foreach ($visits as $visit) {
            $patientName = trim(($visit->patient?->last_name ?? '').' '.($visit->patient?->first_name ?? '').' '.($visit->patient?->middle_name ?? ''));
            $doctorName = $visit->doctor?->user?->name ?? '';

            $rows[] = [
                $visit->visited_at?->format('Y-m-d H:i'),
                $patientName,
                $visit->patient?->phone ?? '',
                $doctorName,
                $visit->appointment_id ?? '',
                $visit->notes,
            ];
        }

        $filename = 'visits_' . now()->format('Ymd_His') . '.xls';

        return ExcelXml::stream($filename, [
            'Visited at',
            'Patient',
            'Phone',
            'Doctor',
            'Appointment ID',
            'Notes',
        ], $rows);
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

    private function appointmentsForUser(Request $request)
    {
        $query = Appointment::with(['patient', 'doctor.user']);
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
