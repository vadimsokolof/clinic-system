@extends('layouts.app')

@section('title', 'Audit Log')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Audit log</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
        </div>
    </div>

    <div class="card">
        @if($logs->count() === 0)
            <p>No actions yet.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">When</th>
                        <th style="padding: 8px;">User</th>
                        <th style="padding: 8px;">Action</th>
                        <th style="padding: 8px;">Entity</th>
                        <th style="padding: 8px;">IP</th>
                        <th style="padding: 8px;">Details</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                            <td style="padding: 8px;">{{ $log->user?->name ?? '—' }}</td>
                            <td style="padding: 8px;">{{ $log->action }}</td>
                            <td style="padding: 8px;">{{ $log->entity_type }} #{{ $log->entity_id }}</td>
                            <td style="padding: 8px;">{{ $log->ip_address ?? '—' }}</td>
                            <td style="padding: 8px;"><a class="btn btn-secondary" href="{{ route('audit.show', $log) }}">View</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="margin-top: 16px;">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
@endsection
