<?php

namespace App\Http\Controllers;

use App\Models\Doctor;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $query = User::orderBy('name');

        if (request()->filled('q')) {
            $q = trim(request()->string('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'ilike', "%{$q}%")
                    ->orWhere('email', 'ilike', "%{$q}%")
                    ->orWhere('role', 'ilike', "%{$q}%");
            });
        }

        $users = $query->paginate(20)->withQueryString();

        return view('users.index', compact('users'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('users.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $data = $this->validateUser($request);
        $data['password'] = Hash::make($data['password']);

        $user = User::create($data);

        if ($user->role === 'doctor') {
            Doctor::firstOrCreate(['user_id' => $user->id], [
                'is_active' => true,
            ]);
        }

        return redirect()->route('users.edit', $user)->with('success', 'User created.');
    }

    /**
     * Display the specified resource.
     */
    public function show(User $user)
    {
        return redirect()->route('users.edit', $user);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(User $user)
    {
        return view('users.edit', compact('user'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, User $user)
    {
        $data = $this->validateUser($request, $user->id, true);

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $user->update($data);

        if ($user->role === 'doctor') {
            Doctor::firstOrCreate(['user_id' => $user->id], [
                'is_active' => true,
            ]);
        } else {
            $doctor = Doctor::where('user_id', $user->id)->first();
            if ($doctor) {
                $doctor->is_active = false;
                $doctor->save();
            }
        }

        return redirect()->route('users.edit', $user)->with('success', 'User updated.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(User $user)
    {
        if ($user->id === request()->user()->id) {
            return redirect()->route('users.index');
        }

        $user->delete();

        return redirect()->route('users.index')->with('success', 'User deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUser(Request $request, ?int $userId = null, bool $isUpdate = false): array
    {
        $passwordRules = $isUpdate ? ['nullable', 'string', 'min:8'] : ['required', 'string', 'min:8'];

        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'role' => ['required', 'string', Rule::in(['admin', 'doctor', 'registrar'])],
            'password' => $passwordRules,
        ]);
    }
}
