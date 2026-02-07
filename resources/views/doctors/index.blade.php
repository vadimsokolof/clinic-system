@extends('layouts.app')

@section('title', 'Doctors')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Doctors</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="btn" href="{{ route('doctors.create') }}">New doctor</a>
        </div>
    </div>

    <div class="card">
        @if($doctors->count() === 0)
            <p>No doctors yet.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">Name</th>
                        <th style="padding: 8px;">Specialty</th>
                        <th style="padding: 8px;">Status</th>
                        <th style="padding: 8px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($doctors as $doctor)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">{{ $doctor->user?->name ?? '—' }}</td>
                            <td style="padding: 8px;">{{ $doctor->specialty ?? '—' }}</td>
                            <td style="padding: 8px;">{{ $doctor->is_active ? 'Active' : 'Inactive' }}</td>
                            <td style="padding: 8px;">
                                <a class="btn btn-secondary" href="{{ route('doctors.show', $doctor) }}">View</a>
                                <a class="btn btn-secondary" href="{{ route('doctors.edit', $doctor) }}">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="margin-top: 16px;">
                {{ $doctors->links() }}
            </div>
        @endif
    </div>
@endsection
