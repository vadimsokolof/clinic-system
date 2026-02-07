@extends('layouts.app')

@section('title', 'New service')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">New service</h1>
        <a class="btn btn-secondary" href="{{ route('services.index') }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('services.store') }}">
            @csrf
            @include('services._form')
        </form>
    </div>
@endsection
