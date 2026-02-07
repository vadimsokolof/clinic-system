<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DoctorController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $doctors = Doctor::with('user')
            ->orderBy('id', 'desc')
            ->paginate(20);

        return view('doctors.index', compact('doctors'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $users = User::orderBy('name')->get();

        return view('doctors.create', compact('users'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validateDoctor($request);
        $data['is_active'] = $request->boolean('is_active');

        $doctor = Doctor::create($data);
        AuditLogger::log($request->user(), 'created', $doctor, null, $doctor->toArray(), $request);

        return redirect()->route('doctors.show', $doctor)->with('success', 'Doctor created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(Doctor $doctor)
    {
        $doctor->load('user');

        return view('doctors.show', compact('doctor'));
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Doctor $doctor)
    {
        $users = User::orderBy('name')->get();

        return view('doctors.edit', compact('doctor', 'users'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Doctor $doctor)
    {
        $data = $this->validateDoctor($request, $doctor->id);
        $data['is_active'] = $request->boolean('is_active');

        $before = $doctor->toArray();
        $doctor->update($data);
        AuditLogger::log($request->user(), 'updated', $doctor, $before, $doctor->toArray(), $request);

        return redirect()->route('doctors.show', $doctor)->with('success', 'Doctor updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Doctor $doctor)
    {
        $before = $doctor->toArray();
        $doctor->delete();
        AuditLogger::log(request()->user(), 'deleted', $doctor, $before, null, request());

        return redirect()->route('doctors.index')->with('success', 'Doctor deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDoctor(Request $request, ?int $doctorId = null): array
    {
        return $request->validate([
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
                Rule::unique('doctors', 'user_id')->ignore($doctorId),
            ],
            'specialty' => ['nullable', 'string', 'max:255'],
            'work_days' => ['nullable', 'string', 'max:255'],
            'work_hours' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);
    }
}
