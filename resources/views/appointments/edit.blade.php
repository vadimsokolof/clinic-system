@extends('layouts.app')

@section('title', 'Edit appointment')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Edit appointment</h1>
        <a class="btn btn-secondary" href="{{ route('appointments.show', $appointment) }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('appointments.update', $appointment) }}">
            @csrf
            @method('PUT')
            @include('appointments._form', ['appointment' => $appointment])
        </form>
    </div>
@endsection
