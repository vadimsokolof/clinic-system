@extends('layouts.app')

@section('title', 'Doctor')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Doctor</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('doctors.index') }}">Back</a>
            <a class="btn" href="{{ route('doctors.edit', $doctor) }}">Edit</a>
        </div>
    </div>

    <div class="card">
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
            <div><strong>Name:</strong> {{ $doctor->user?->name ?? '—' }}</div>
            <div><strong>Email:</strong> {{ $doctor->user?->email ?? '—' }}</div>
            <div><strong>Specialty:</strong> {{ $doctor->specialty ?? '—' }}</div>
            <div><strong>Status:</strong> {{ $doctor->is_active ? 'Active' : 'Inactive' }}</div>
            <div><strong>Work days:</strong> {{ $doctor->work_days ?? '—' }}</div>
            <div><strong>Work hours:</strong> {{ $doctor->work_hours ?? '—' }}</div>
        </div>

        <form method="POST" action="{{ route('doctors.destroy', $doctor) }}" style="margin-top: 20px;">
            @csrf
            @method('DELETE')
            <button class="btn btn-secondary" type="submit" onclick="return confirm('Delete this doctor?')">Delete</button>
        </form>
    </div>
@endsection
