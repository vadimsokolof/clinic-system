@extends('layouts.app')

@section('title', 'Login')

@section('content')
    <div class="card" style="max-width: 420px; margin: 0 auto;">
        <h1 style="margin-top: 0;">Login</h1>
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div style="margin-bottom: 16px;">
                <label class="label" for="email">Email</label>
                <input class="input" id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
                @error('email')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div style="margin-bottom: 16px;">
                <label class="label" for="password">Password</label>
                <input class="input" id="password" name="password" type="password" required>
                @error('password')
                    <div class="error">{{ $message }}</div>
                @enderror
            </div>

            <div style="margin-bottom: 16px;">
                <label>
                    <input type="checkbox" name="remember"> Remember me
                </label>
            </div>

            <button class="btn" type="submit">Sign in</button>
        </form>
    </div>
@endsection
