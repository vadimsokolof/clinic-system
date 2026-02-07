@extends('layouts.app')

@section('title', 'New patient')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">New patient</h1>
        <a class="btn btn-secondary" href="{{ route('patients.index') }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('patients.store') }}">
            @csrf
            @include('patients._form')
        </form>
    </div>
@endsection
