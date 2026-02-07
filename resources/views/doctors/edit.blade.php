@extends('layouts.app')

@section('title', 'Edit doctor')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Edit doctor</h1>
        <a class="btn btn-secondary" href="{{ route('doctors.show', $doctor) }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('doctors.update', $doctor) }}">
            @csrf
            @method('PUT')
            @include('doctors._form', ['doctor' => $doctor])
        </form>
    </div>
@endsection
