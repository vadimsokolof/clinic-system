@extends('layouts.app')

@section('title', 'Users')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Users</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('dashboard') }}">Dashboard</a>
            <a class="btn" href="{{ route('users.create') }}">New user</a>
        </div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('users.index') }}" class="row" style="margin-bottom: 16px; gap: 8px;">
            <input class="input" name="q" placeholder="Search name, email, role" value="{{ request('q') }}" style="max-width: 260px;">
            <button class="btn btn-secondary" type="submit">Search</button>
            <a class="btn btn-secondary" href="{{ route('users.index') }}">Reset</a>
        </form>

        @if($users->count() === 0)
            <p>No users yet.</p>
        @else
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="text-align: left; border-bottom: 1px solid #e6e9f2;">
                        <th style="padding: 8px;">Name</th>
                        <th style="padding: 8px;">Email</th>
                        <th style="padding: 8px;">Role</th>
                        <th style="padding: 8px;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($users as $user)
                        <tr style="border-bottom: 1px solid #f0f2f7;">
                            <td style="padding: 8px;">{{ $user->name }}</td>
                            <td style="padding: 8px;">{{ $user->email }}</td>
                            <td style="padding: 8px;">{{ $user->role }}</td>
                            <td style="padding: 8px;">
                                <a class="btn btn-secondary" href="{{ route('users.edit', $user) }}">Edit</a>
                                @if($user->id !== auth()->id())
                                    <form method="POST" action="{{ route('users.destroy', $user) }}" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-secondary" type="submit" onclick="return confirm('Delete this user?')">Delete</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div style="margin-top: 16px;">
                {{ $users->links() }}
            </div>
        @endif
    </div>
@endsection
