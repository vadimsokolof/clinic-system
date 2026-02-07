@extends('layouts.app')

@section('title', 'Patient')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Patient</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('patients.index') }}">Back</a>
            @if(!in_array(auth()->user()->role, ['doctor', 'registrar'], true))
                <a class="btn" href="{{ route('patients.edit', $patient) }}">Edit</a>
            @endif
        </div>
    </div>

    <div class="card">
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
            <div><strong>Name:</strong> {{ $patient->last_name }} {{ $patient->first_name }} {{ $patient->middle_name }}</div>
            <div><strong>Phone:</strong> {{ $patient->phone }}</div>
            <div><strong>Email:</strong> {{ $patient->email ?? '—' }}</div>
            <div><strong>Birth date:</strong> {{ $patient->birth_date?->format('Y-m-d') ?? '—' }}</div>
            <div><strong>Source:</strong> {{ $patient->source ?? '—' }}</div>
            <div><strong>External ID:</strong> {{ $patient->external_id ?? '—' }}</div>
            <div><strong>Preferred contact:</strong> {{ $patient->preferred_contact ?? '—' }}</div>
            <div><strong>Preferred days:</strong> {{ $patient->preferred_days ?? '—' }}</div>
            <div><strong>Preferred time:</strong> {{ $patient->preferred_time ?? '—' }}</div>
            <div><strong>Consent:</strong> {{ $patient->consent_personal_data ? 'Yes' : 'No' }}</div>
        </div>

        <div style="margin-top: 16px;">
            <strong>Notes:</strong>
            <div style="margin-top: 6px; white-space: pre-wrap;">{{ $patient->notes ?? '—' }}</div>
        </div>

        <div class="row" style="margin-top: 16px;">
            <a class="btn btn-secondary" href="{{ route('appointments.index', ['q' => $patient->last_name.' '.$patient->first_name]) }}">Appointments</a>
            <a class="btn btn-secondary" href="{{ route('visits.index', ['q' => $patient->last_name.' '.$patient->first_name]) }}">Visits</a>
        </div>

        <div class="card" style="margin-top: 16px;">
            <h3 style="margin-top: 0;">Recent appointments</h3>
            @if($patient->appointments->isEmpty())
                <p>No appointments.</p>
            @else
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                            <th style="padding: 8px;">When</th>
                            <th style="padding: 8px;">Doctor</th>
                            <th style="padding: 8px;">Service</th>
                            <th style="padding: 8px;">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($patient->appointments as $appointment)
                            <tr style="border-bottom: 1px solid #f0f2f7;">
                                <td style="padding: 8px;">{{ $appointment->starts_at?->format('Y-m-d H:i') }}</td>
                                <td style="padding: 8px;">{{ $appointment->doctor?->user?->name ?? '—' }}</td>
                                <td style="padding: 8px;">{{ $appointment->service?->name ?? '—' }}</td>
                                <td style="padding: 8px;">{{ ucfirst($appointment->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        <div class="card" style="margin-top: 16px;">
            <h3 style="margin-top: 0;">Recent visits</h3>
            @if($patient->visits->isEmpty())
                <p>No visits.</p>
            @else
                <table style="width: 100%; border-collapse: collapse;">
                    <thead>
                        <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                            <th style="padding: 8px;">When</th>
                            <th style="padding: 8px;">Doctor</th>
                            <th style="padding: 8px;">Appointment</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($patient->visits as $visit)
                            <tr style="border-bottom: 1px solid #f0f2f7;">
                                <td style="padding: 8px;">{{ $visit->visited_at?->format('Y-m-d H:i') }}</td>
                                <td style="padding: 8px;">{{ $visit->doctor?->user?->name ?? '—' }}</td>
                                <td style="padding: 8px;">{{ $visit->appointment_id ? '#'.$visit->appointment_id : '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>

        @if(!in_array(auth()->user()->role, ['doctor', 'registrar'], true))
            <form method="POST" action="{{ route('patients.destroy', $patient) }}" style="margin-top: 20px;">
                @csrf
                @method('DELETE')
                <button class="btn btn-secondary" type="submit" onclick="return confirm('Delete this patient?')">Delete</button>
            </form>
        @endif
    </div>
@endsection
