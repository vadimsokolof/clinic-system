@extends('layouts.app')

@section('title', 'New doctor')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">New doctor</h1>
        <a class="btn btn-secondary" href="{{ route('doctors.index') }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('doctors.store') }}">
            @csrf
            @include('doctors._form')
        </form>
    </div>
@endsection
