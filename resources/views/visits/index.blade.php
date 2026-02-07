@extends('layouts.app')

@section('title', 'Visits')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Visits</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
            @if(auth()->user()->role !== 'registrar')
                <a class="btn" href="{{ route('visits.create') }}">New visit</a>
            @endif
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('visits.index') }}" class="row" style="margin-bottom: 16px; gap: 8px; flex-wrap: wrap;">
            <input class="input" name="q" placeholder="Search patient/doctor" value="{{ request('q') }}" style="max-width: 260px;">
            <div>
                <label class="label" for="from" style="margin-bottom: 4px;">From</label>
                <input class="input" id="from" name="from" type="date" value="{{ request('from') }}">
            </div>
            <div>
                <label class="label" for="to" style="margin-bottom: 4px;">To</label>
                <input class="input" id="to" name="to" type="date" value="{{ request('to') }}">
            </div>
            @if(auth()->user()->role !== 'doctor')
                <div>
                    <label class="label" for="doctor_id" style="margin-bottom: 4px;">Doctor</label>
                    <select class="input" id="doctor_id" name="doctor_id">
                        <option value="">All doctors</option>
                        @foreach($doctors as $doctor)
                            <option value="{{ $doctor->id }}" {{ (string) request('doctor_id') === (string) $doctor->id ? 'selected' : '' }}>
                                {{ $doctor->user?->name ?? '—' }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div style="align-self: end;">
                <button class="btn btn-secondary" type="submit">Apply</button>
                <a class="btn btn-secondary" href="{{ route('visits.index') }}">Reset</a>
            </div>
        </form>

        <form method="GET" action="{{ route('visits.export') }}" class="row" style="margin-bottom: 16px; gap: 8px;">
            <input type="hidden" name="from" value="{{ request('from') }}">
            <input type="hidden" name="to" value="{{ request('to') }}">
            <input type="hidden" name="doctor_id" value="{{ request('doctor_id') }}">
            <button class="btn btn-secondary" type="submit">Export current range</button>
        </form>

        <form method="GET" action="{{ route('visits.exportExcel') }}" class="row" style="margin-bottom: 16px; gap: 8px;">
            <input type="hidden" name="from" value="{{ request('from') }}">
            <input type="hidden" name="to" value="{{ request('to') }}">
            <input type="hidden" name="doctor_id" value="{{ request('doctor_id') }}">
            <button class="btn btn-secondary" type="submit">Export current range (Excel)</button>
        </form>

        @if($visits->count() === 0)
            <p>No visits yet.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">When</th>
                        <th style="padding: 8px;">Patient</th>
                        <th style="padding: 8px;">Doctor</th>
                        <th style="padding: 8px;">Appointment</th>
                        <th style="padding: 8px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($visits as $visit)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">{{ $visit->visited_at?->format('Y-m-d H:i') }}</td>
                            <td style="padding: 8px;">
                                @if($visit->patient)
                                    <a href="{{ route('patients.show', $visit->patient) }}">
                                        {{ $visit->patient->last_name }} {{ $visit->patient->first_name }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td style="padding: 8px;">{{ $visit->doctor?->user?->name ?? '—' }}</td>
                            <td style="padding: 8px;">{{ $visit->appointment_id ? '#'.$visit->appointment_id : '—' }}</td>
                            <td style="padding: 8px;">
                                <a class="btn btn-secondary" href="{{ route('visits.show', $visit) }}">View</a>
                                @if(auth()->user()->role !== 'registrar')
                                    <a class="btn btn-secondary" href="{{ route('visits.edit', $visit) }}">Edit</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="margin-top: 16px;">
                {{ $visits->links() }}
            </div>
        @endif
    </div>
@endsection
