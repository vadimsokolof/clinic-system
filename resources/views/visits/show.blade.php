@extends('layouts.app')

@section('title', 'Visit')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Visit</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('visits.index') }}">Back</a>
            @if(auth()->user()->role !== 'registrar')
                <a class="btn" href="{{ route('visits.edit', $visit) }}">Edit</a>
            @endif
        </div>
    </div>

    <div class="card">
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
            <div><strong>Visited at:</strong> {{ $visit->visited_at?->format('Y-m-d H:i') }}</div>
            <div><strong>Patient:</strong>
                @if($visit->patient)
                    <a href="{{ route('patients.show', $visit->patient) }}">
                        {{ $visit->patient->last_name }} {{ $visit->patient->first_name }}
                    </a>
                @else
                    —
                @endif
            </div>
            <div><strong>Doctor:</strong> {{ $visit->doctor?->user?->name ?? '—' }}</div>
            <div><strong>Appointment:</strong> {{ $visit->appointment_id ? '#'.$visit->appointment_id : '—' }}</div>
        </div>

        <div style="margin-top: 16px;">
            <strong>Notes:</strong>
            <div style="margin-top: 6px; white-space: pre-wrap;">{{ $visit->notes ?? '—' }}</div>
        </div>

        @if(auth()->user()->role === 'admin')
            <form method="POST" action="{{ route('visits.destroy', $visit) }}" style="margin-top: 20px;">
                @csrf
                @method('DELETE')
                <button class="btn btn-secondary" type="submit" onclick="return confirm('Delete this visit?')">Delete</button>
            </form>
        @endif
    </div>
@endsection
