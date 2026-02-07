@extends('layouts.app')

@section('title', 'New visit')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">New visit</h1>
        <a class="btn btn-secondary" href="{{ route('visits.index') }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('visits.store') }}">
            @csrf
            @include('visits._form')
        </form>
    </div>
@endsection
