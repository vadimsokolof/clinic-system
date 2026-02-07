@extends('layouts.app')

@section('title', 'Service')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Service</h1>
        <div class="row">
            <a class="btn btn-secondary" href="{{ route('services.index') }}">Back</a>
            <a class="btn" href="{{ route('services.edit', $service) }}">Edit</a>
        </div>
    </div>

    <div class="card">
        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px;">
            <div><strong>Name:</strong> {{ $service->name }}</div>
            <div><strong>Duration:</strong> {{ $service->duration_minutes }} min</div>
            <div><strong>Price:</strong> {{ $service->price_cents !== null ? number_format($service->price_cents / 100, 2) : '—' }}</div>
            <div><strong>Status:</strong> {{ $service->is_active ? 'Active' : 'Inactive' }}</div>
        </div>

        <form method="POST" action="{{ route('services.destroy', $service) }}" style="margin-top: 20px;">
            @csrf
            @method('DELETE')
            <button class="btn btn-secondary" type="submit" onclick="return confirm('Delete this service?')">Delete</button>
        </form>
    </div>
@endsection
