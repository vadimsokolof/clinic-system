<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Doctor;
use Illuminate\Http\Request;

class DoctorController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $query = Doctor::with('user')->orderBy('id');

        if ($user && $user->role === 'doctor') {
            $query->where('user_id', $user->id);
        } else {
            $query->where('is_active', true);
        }

        $doctors = $query->get();

        return response()->json(['data' => $doctors]);
    }

    public function show(Doctor $doctor, Request $request)
    {
        $user = $request->user();

        if ($user && $user->role === 'doctor' && $doctor->user_id !== $user->id) {
            abort(403);
        }

        if ($user && $user->role !== 'doctor' && !$doctor->is_active) {
            abort(404);
        }

        $doctor->load('user');

        return response()->json(['data' => $doctor]);
    }
}
