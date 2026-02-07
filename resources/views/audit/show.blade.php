@extends('layouts.app')

@section('title', 'Audit entry')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Audit entry</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('audit.index') }}">Back</a>
        </div>
    </div>

    <div class="card">
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
            <div><strong>When:</strong> {{ $log->created_at?->format('Y-m-d H:i:s') }}</div>
            <div><strong>User:</strong> {{ $log->user?->name ?? '—' }}</div>
            <div><strong>Action:</strong> {{ $log->action }}</div>
            <div><strong>Entity:</strong> {{ $log->entity_type }} #{{ $log->entity_id }}</div>
            <div><strong>IP:</strong> {{ $log->ip_address ?? '—' }}</div>
            <div><strong>User Agent:</strong> {{ $log->user_agent ?? '—' }}</div>
        </div>

        <div style="margin-top: 16px;">
            <strong>Before</strong>
            <pre style="background: #f7f8fb; padding: 12px; border-radius: 8px; overflow: auto;">{{ json_encode($log->before_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>

        <div style="margin-top: 16px;">
            <strong>After</strong>
            <pre style="background: #f7f8fb; padding: 12px; border-radius: 8px; overflow: auto;">{{ json_encode($log->after_data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
        </div>
    </div>
@endsection
