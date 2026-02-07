@extends('layouts.app')

@section('title', 'New appointment')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">New appointment</h1>
        <a class="btn btn-secondary" href="{{ route('appointments.index') }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('appointments.store') }}">
            @csrf
            @include('appointments._form')
        </form>
    </div>
@endsection
