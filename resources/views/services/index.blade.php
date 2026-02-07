@extends('layouts.app')

@section('title', 'Services')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Services</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="btn" href="{{ route('services.create') }}">New service</a>
        </div>
    </div>

    <div class="card">
        @if($services->count() === 0)
            <p>No services yet.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">Name</th>
                        <th style="padding: 8px;">Duration</th>
                        <th style="padding: 8px;">Price</th>
                        <th style="padding: 8px;">Status</th>
                        <th style="padding: 8px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($services as $service)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">{{ $service->name }}</td>
                            <td style="padding: 8px;">{{ $service->duration_minutes }} min</td>
                            <td style="padding: 8px;">
                                {{ $service->price_cents !== null ? number_format($service->price_cents / 100, 2) : '—' }}
                            </td>
                            <td style="padding: 8px;">{{ $service->is_active ? 'Active' : 'Inactive' }}</td>
                            <td style="padding: 8px;">
                                <a class="btn btn-secondary" href="{{ route('services.show', $service) }}">View</a>
                                <a class="btn btn-secondary" href="{{ route('services.edit', $service) }}">Edit</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="margin-top: 16px;">
                {{ $services->links() }}
            </div>
        @endif
    </div>
@endsection
