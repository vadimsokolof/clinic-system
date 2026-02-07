@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
    <div class="nav row-between">
        <div>
            <strong>Clinic System</strong>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="btn btn-secondary" type="submit">Logout</button>
        </form>
    </div>

    <div class="card">
        <h1 style="margin-top: 0;">Dashboard</h1>
        <p>Welcome, {{ auth()->user()->name }} ({{ auth()->user()->role }})</p>

        <div style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 12px; margin: 16px 0;">
            <div class="card" style="padding: 14px;">
                <div style="font-size: 12px; color: #6b7280;">Today appointments</div>
                <div style="font-size: 20px; font-weight: 700;">{{ $stats['today_appointments'] ?? 0 }}</div>
            </div>
            <div class="card" style="padding: 14px;">
                <div style="font-size: 12px; color: #6b7280;">Today canceled</div>
                <div style="font-size: 20px; font-weight: 700;">{{ $stats['today_canceled'] ?? 0 }}</div>
            </div>
            <div class="card" style="padding: 14px;">
                <div style="font-size: 12px; color: #6b7280;">Today done</div>
                <div style="font-size: 20px; font-weight: 700;">{{ $stats['today_done'] ?? 0 }}</div>
            </div>
            <div class="card" style="padding: 14px;">
                <div style="font-size: 12px; color: #6b7280;">Today visits</div>
                <div style="font-size: 20px; font-weight: 700;">{{ $stats['today_visits'] ?? 0 }}</div>
            </div>
            <div class="card" style="padding: 14px;">
                <div style="font-size: 12px; color: #6b7280;">Upcoming</div>
                <div style="font-size: 20px; font-weight: 700;">{{ $stats['upcoming'] ?? 0 }}</div>
            </div>
        </div>

        <div class="row" style="margin-top: 12px;">
            <a class="btn" href="{{ route('patients.index') }}">Patients</a>
            @if(auth()->user()->role === 'admin')
                <a class="btn" href="{{ route('doctors.index') }}">Doctors</a>
                <a class="btn" href="{{ route('services.index') }}">Services</a>
                <a class="btn" href="{{ route('users.index') }}">Users</a>
                <a class="btn" href="{{ route('settings.clinic') }}">Settings</a>
                <a class="btn" href="{{ route('login-logs.index') }}">Login logs</a>
                <a class="btn" href="{{ route('audit.index') }}">Audit log</a>
            @endif
            @if(auth()->user()->role === 'doctor')
                <a class="btn" href="{{ route('doctor.profile') }}">My profile</a>
            @endif
            <a class="btn" href="{{ route('appointments.index') }}">Appointments</a>
            <a class="btn" href="{{ route('visits.index') }}">Visits</a>
            <a class="btn" href="{{ route('calendar') }}">Calendar</a>
        </div>

        <div class="row" style="margin-top: 12px;">
            <a class="btn btn-secondary" href="{{ route('appointments.create') }}">New appointment</a>
            @if(auth()->user()->role !== 'registrar')
                <a class="btn btn-secondary" href="{{ route('visits.create') }}">New visit</a>
            @endif
        </div>
    </div>
@endsection
