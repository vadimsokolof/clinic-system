@extends('layouts.app')

@section('title', 'Login logs')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Login logs</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('login-logs.index') }}" class="row" style="margin-bottom: 16px; gap: 8px; flex-wrap: wrap;">
            <div>
                <label class="label" for="event" style="margin-bottom: 4px;">Event</label>
                <select class="input" id="event" name="event">
                    <option value="">All</option>
                    <option value="login" {{ request('event') === 'login' ? 'selected' : '' }}>login</option>
                    <option value="logout" {{ request('event') === 'logout' ? 'selected' : '' }}>logout</option>
                </select>
            </div>
            <div>
                <label class="label" for="email" style="margin-bottom: 4px;">Email</label>
                <input class="input" id="email" name="email" value="{{ request('email') }}" placeholder="Filter by email">
            </div>
            <div style="align-self: end;">
                <button class="btn btn-secondary" type="submit">Apply</button>
                <a class="btn btn-secondary" href="{{ route('login-logs.index') }}">Reset</a>
            </div>
        </form>

        @if($logs->count() === 0)
            <p>No logs yet.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">When</th>
                        <th style="padding: 8px;">Event</th>
                        <th style="padding: 8px;">User</th>
                        <th style="padding: 8px;">Email</th>
                        <th style="padding: 8px;">IP</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($logs as $log)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">{{ $log->created_at?->format('Y-m-d H:i') }}</td>
                            <td style="padding: 8px;">{{ $log->event }}</td>
                            <td style="padding: 8px;">{{ $log->user?->name ?? '—' }}</td>
                            <td style="padding: 8px;">{{ $log->email ?? '—' }}</td>
                            <td style="padding: 8px;">{{ $log->ip_address ?? '—' }}</td>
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
