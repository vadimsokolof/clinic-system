@extends('layouts.app')

@section('title', 'Patients')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Patients</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
            @if(!in_array(auth()->user()->role, ['doctor', 'registrar'], true))
                <a class="btn" href="{{ route('patients.create') }}">New patient</a>
            @endif
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('patients.index') }}" class="row" style="margin-bottom: 16px; gap: 8px;">
            <input class="input" name="q" placeholder="Search name, phone, email, external ID" value="{{ request('q') }}" style="max-width: 360px;">
            <button class="btn btn-secondary" type="submit">Search</button>
            <a class="btn btn-secondary" href="{{ route('patients.index') }}">Reset</a>
        </form>

        @if($patients->count() === 0)
            <p>No patients yet.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">Name</th>
                        <th style="padding: 8px;">Phone</th>
                        <th style="padding: 8px;">Email</th>
                        <th style="padding: 8px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($patients as $patient)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">
                                {{ $patient->last_name }} {{ $patient->first_name }} {{ $patient->middle_name }}
                            </td>
                            <td style="padding: 8px;">{{ $patient->phone }}</td>
                            <td style="padding: 8px;">{{ $patient->email ?? '—' }}</td>
                            <td style="padding: 8px;">
                                <a class="btn btn-secondary" href="{{ route('patients.show', $patient) }}">View</a>
                                <a class="btn btn-secondary" href="{{ route('patients.edit', $patient) }}">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="margin-top: 16px;">
                {{ $patients->links() }}
            </div>
        @endif
    </div>
@endsection
