@extends('layouts.app')

@section('title', 'Appointments')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Appointments</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="btn" href="{{ route('appointments.create') }}">New appointment</a>
            <a class="btn btn-secondary" href="{{ route('appointments.export') }}">Export CSV</a>
            <a class="btn btn-secondary" href="{{ route('appointments.exportExcel') }}">Export Excel</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('appointments.index') }}" class="row" style="margin-bottom: 16px; gap: 8px; flex-wrap: wrap;">
            <input class="input" name="q" placeholder="Search patient/doctor/service" value="{{ request('q') }}" style="max-width: 260px;">
            <div>
                <label class="label" for="from" style="margin-bottom: 4px;">From</label>
                <input class="input" id="from" name="from" type="date" value="{{ request('from') }}">
            </div>
            <div>
                <label class="label" for="to" style="margin-bottom: 4px;">To</label>
                <input class="input" id="to" name="to" type="date" value="{{ request('to') }}">
            </div>
            <div>
                <label class="label" for="status" style="margin-bottom: 4px;">Status</label>
                <select class="input" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach(['scheduled' => 'Scheduled', 'moved' => 'Moved', 'canceled' => 'Canceled', 'done' => 'Done'] as $value => $label)
                        <option value="{{ $value }}" {{ request('status') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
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
                <a class="btn btn-secondary" href="{{ route('appointments.index') }}">Reset</a>
            </div>
        </form>

        <form method="GET" action="{{ route('appointments.export') }}" class="row" style="margin-bottom: 16px; gap: 8px;">
            <input type="hidden" name="from" value="{{ request('from') }}">
            <input type="hidden" name="to" value="{{ request('to') }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="hidden" name="doctor_id" value="{{ request('doctor_id') }}">
            <button class="btn btn-secondary" type="submit">Export current range</button>
        </form>

        <form method="GET" action="{{ route('appointments.exportExcel') }}" class="row" style="margin-bottom: 16px; gap: 8px;">
            <input type="hidden" name="from" value="{{ request('from') }}">
            <input type="hidden" name="to" value="{{ request('to') }}">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="hidden" name="doctor_id" value="{{ request('doctor_id') }}">
            <button class="btn btn-secondary" type="submit">Export current range (Excel)</button>
        </form>

        <form method="GET" action="{{ route('appointments.statusReport') }}" class="row" style="margin-bottom: 16px; gap: 8px;">
            <input type="hidden" name="from" value="{{ request('from') }}">
            <input type="hidden" name="to" value="{{ request('to') }}">
            <input type="hidden" name="doctor_id" value="{{ request('doctor_id') }}">
            <button class="btn btn-secondary" type="submit">Status report (CSV)</button>
        </form>

        <form method="GET" action="{{ route('appointments.statusReportExcel') }}" class="row" style="margin-bottom: 16px; gap: 8px;">
            <input type="hidden" name="from" value="{{ request('from') }}">
            <input type="hidden" name="to" value="{{ request('to') }}">
            <input type="hidden" name="doctor_id" value="{{ request('doctor_id') }}">
            <button class="btn btn-secondary" type="submit">Status report (Excel)</button>
        </form>

        @if($appointments->count() === 0)
            <p>No appointments yet.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">When</th>
                        <th style="padding: 8px;">Patient</th>
                        <th style="padding: 8px;">Doctor</th>
                        <th style="padding: 8px;">Service</th>
                        <th style="padding: 8px;">Status</th>
                        <th style="padding: 8px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($appointments as $appointment)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">
                                {{ $appointment->starts_at->format('Y-m-d H:i') }}
                            </td>
                            <td style="padding: 8px;">
                                @if($appointment->patient)
                                    <a href="{{ route('patients.show', $appointment->patient) }}">
                                        {{ $appointment->patient->last_name }} {{ $appointment->patient->first_name }}
                                    </a>
                                @else
                                    —
                                @endif
                            </td>
                            <td style="padding: 8px;">
                                {{ $appointment->doctor?->user?->name ?? '—' }}
                            </td>
                            <td style="padding: 8px;">
                                {{ $appointment->service?->name ?? '—' }}
                            </td>
                            <td style="padding: 8px;">{{ ucfirst($appointment->status) }}</td>
                            <td style="padding: 8px;">
                                <a class="btn btn-secondary" href="{{ route('appointments.show', $appointment) }}">View</a>
                                <a class="btn btn-secondary" href="{{ route('appointments.edit', $appointment) }}">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="margin-top: 16px;">
                {{ $appointments->links() }}
            </div>
        @endif
    </div>
@endsection
