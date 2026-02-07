<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Support\AuditLogger;
use Illuminate\Http\Request;

class PatientController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $query = $this->patientsForUser(request())
            ->orderBy('last_name')
            ->orderBy('first_name');

        if (request()->filled('q')) {
            $q = trim(request()->string('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('last_name', 'ilike', "%{$q}%")
                    ->orWhere('first_name', 'ilike', "%{$q}%")
                    ->orWhere('middle_name', 'ilike', "%{$q}%")
                    ->orWhere('phone', 'ilike', "%{$q}%")
                    ->orWhere('email', 'ilike', "%{$q}%")
                    ->orWhere('external_id', 'ilike', "%{$q}%");
            });
        }

        $patients = $query->paginate(20)->withQueryString();

        return view('patients.index', compact('patients'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        if (in_array(request()->user()?->role, ['doctor', 'registrar'], true)) {
            abort(403);
        }
        return view('patients.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        if (in_array($request->user()?->role, ['doctor', 'registrar'], true)) {
            abort(403);
        }
        $data = $this->validatePatient($request);
        $data['consent_personal_data'] = $request->boolean('consent_personal_data');

        $patient = Patient::create($data);
        AuditLogger::log($request->user(), 'created', $patient, null, $patient->toArray(), $request);

        return redirect()->route('patients.show', $patient)->with('success', 'Patient created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Patient $patient)
    {
        $this->ensurePatientAccess($patient, request());
        $patient->load([
            'appointments' => function ($q) {
                $q->orderByDesc('starts_at')->limit(10);
            },
            'visits' => function ($q) {
                $q->orderByDesc('visited_at')->limit(10);
            },
        ]);

        return view('patients.show', compact('patient'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Patient $patient)
    {
        if (in_array(request()->user()?->role, ['doctor', 'registrar'], true)) {
            abort(403);
        }
        $this->ensurePatientAccess($patient, request());
        return view('patients.edit', compact('patient'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Patient $patient)
    {
        if (in_array($request->user()?->role, ['doctor', 'registrar'], true)) {
            abort(403);
        }
        $this->ensurePatientAccess($patient, $request);
        $data = $this->validatePatient($request);
        $data['consent_personal_data'] = $request->boolean('consent_personal_data');

        $before = $patient->toArray();
        $patient->update($data);
        AuditLogger::log($request->user(), 'updated', $patient, $before, $patient->toArray(), $request);

        return redirect()->route('patients.show', $patient)->with('success', 'Patient updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Patient $patient)
    {
        if (in_array(request()->user()?->role, ['doctor', 'registrar'], true)) {
            abort(403);
        }
        $this->ensurePatientAccess($patient, request());
        $before = $patient->toArray();
        $patient->delete();
        AuditLogger::log(request()->user(), 'deleted', $patient, $before, null, request());

        return redirect()->route('patients.index')->with('success', 'Patient deleted.');
    }

    private function patientsForUser(Request $request)
    {
        $query = Patient::query();
        $user = $request->user();

        if ($user && $user->role === 'doctor') {
            $doctor = \App\Models\Doctor::where('user_id', $user->id)->first();
            if (!$doctor) {
                return $query->whereRaw('1=0');
            }

            $query->where(function ($q) use ($doctor) {
                $q->whereHas('appointments', function ($sub) use ($doctor) {
                    $sub->where('doctor_id', $doctor->id);
                })->orWhereHas('visits', function ($sub) use ($doctor) {
                    $sub->where('doctor_id', $doctor->id);
                });
            });
        }

        return $query;
    }

    private function ensurePatientAccess(Patient $patient, Request $request): void
    {
        $user = $request->user();
        if ($user && $user->role === 'doctor') {
            $doctor = \App\Models\Doctor::where('user_id', $user->id)->first();
            if (!$doctor) {
                abort(403);
            }

            $hasAppointment = $patient->appointments()->where('doctor_id', $doctor->id)->exists();
            $hasVisit = $patient->visits()->where('doctor_id', $doctor->id)->exists();

            if (!$hasAppointment && !$hasVisit) {
                abort(403);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePatient(Request $request): array
    {
        return $request->validate([
            'last_name' => ['required', 'string', 'max:255'],
            'first_name' => ['required', 'string', 'max:255'],
            'middle_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'birth_date' => ['nullable', 'date'],
            'source' => ['nullable', 'string', 'max:255'],
            'preferred_contact' => ['nullable', 'string', 'max:255'],
            'preferred_days' => ['nullable', 'string', 'max:255'],
            'preferred_time' => ['nullable', 'string', 'max:255'],
            'external_id' => ['nullable', 'string', 'max:255'],
            'consent_personal_data' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
