<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Visit;
use Illuminate\Http\Request;

class DoctorProfileController extends Controller
{
    public function show(Request $request)
    {
        $user = $request->user();
        $doctor = Doctor::with('user')->where('user_id', $user->id)->firstOrFail();

        $appointments = Appointment::with(['patient', 'service'])
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('starts_at')
            ->limit(20)
            ->get();

        $visits = Visit::with(['patient'])
            ->where('doctor_id', $doctor->id)
            ->orderByDesc('visited_at')
            ->limit(20)
            ->get();

        return view('doctors.profile', compact('doctor', 'appointments', 'visits'));
    }
}
