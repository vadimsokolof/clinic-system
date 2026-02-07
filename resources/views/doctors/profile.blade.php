@extends('layouts.app')

@section('title', 'Doctor Profile')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Doctor profile</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
            <div><strong>Name:</strong> {{ $doctor->user?->name ?? '—' }}</div>
            <div><strong>Email:</strong> {{ $doctor->user?->email ?? '—' }}</div>
            <div><strong>Specialty:</strong> {{ $doctor->specialty ?? '—' }}</div>
            <div><strong>Status:</strong> {{ $doctor->is_active ? 'Active' : 'Inactive' }}</div>
            <div><strong>Work days:</strong> {{ $doctor->work_days ?? '—' }}</div>
            <div><strong>Work hours:</strong> {{ $doctor->work_hours ?? '—' }}</div>
        </div>
    </div>

    <div class="card" style="margin-bottom: 16px;">
        <div class="row-between" style="margin-bottom: 8px;">
            <h2 style="margin: 0; font-size: 18px;">Recent appointments</h2>
            <a class="btn btn-secondary" href="{{ route('appointments.index') }}">All</a>
        </div>
        @if($appointments->isEmpty())
            <p>No appointments.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">When</th>
                        <th style="padding: 8px;">Patient</th>
                        <th style="padding: 8px;">Service</th>
                        <th style="padding: 8px;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($appointments as $appointment)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">{{ $appointment->starts_at?->format('Y-m-d H:i') }}</td>
                            <td style="padding: 8px;">{{ $appointment->patient?->last_name }} {{ $appointment->patient?->first_name }}</td>
                            <td style="padding: 8px;">{{ $appointment->service?->name ?? '—' }}</td>
                            <td style="padding: 8px;">{{ ucfirst($appointment->status) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="card">
        <div class="row-between" style="margin-bottom: 8px;">
            <h2 style="margin: 0; font-size: 18px;">Recent visits</h2>
            <a class="btn btn-secondary" href="{{ route('visits.index') }}">All</a>
        </div>
        @if($visits->isEmpty())
            <p>No visits.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">When</th>
                        <th style="padding: 8px;">Patient</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($visits as $visit)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">{{ $visit->visited_at?->format('Y-m-d H:i') }}</td>
                            <td style="padding: 8px;">{{ $visit->patient?->last_name }} {{ $visit->patient?->first_name }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
