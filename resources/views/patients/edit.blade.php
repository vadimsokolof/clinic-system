@extends('layouts.app')

@section('title', 'Edit patient')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Edit patient</h1>
        <a class="btn btn-secondary" href="{{ route('patients.show', $patient) }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('patients.update', $patient) }}">
            @csrf
            @method('PUT')
            @include('patients._form', ['patient' => $patient])
        </form>
    </div>
@endsection
