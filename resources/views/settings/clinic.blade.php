@extends('layouts.app')

@section('title', 'Clinic settings')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Clinic settings</h1>
        <a class="btn btn-secondary" href="{{ route('dashboard') }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('settings.clinic.update') }}">
            @csrf
            @method('PUT')

            <div style="display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px;">
                <div>
                    <label class="label" for="workday_start">Workday start</label>
                    <input class="input" id="workday_start" name="workday_start" type="time" value="{{ old('workday_start', $settings['workday_start'] ?? '') }}" required>
                    @error('workday_start')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>
                <div>
                    <label class="label" for="workday_end">Workday end</label>
                    <input class="input" id="workday_end" name="workday_end" type="time" value="{{ old('workday_end', $settings['workday_end'] ?? '') }}" required>
                    @error('workday_end')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>
                <div>
                    <label class="label" for="slot_minutes">Slot minutes</label>
                    <input class="input" id="slot_minutes" name="slot_minutes" type="number" min="5" max="120" value="{{ old('slot_minutes', $settings['slot_minutes'] ?? '') }}" required>
                    @error('slot_minutes')
                        <div class="error">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="row" style="margin-top: 20px;">
                <button class="btn" type="submit">Save</button>
            </div>
        </form>
    </div>
@endsection
