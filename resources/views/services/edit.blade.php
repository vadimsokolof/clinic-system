@extends('layouts.app')

@section('title', 'Edit service')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Edit service</h1>
        <a class="btn btn-secondary" href="{{ route('services.show', $service) }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('services.update', $service) }}">
            @csrf
            @method('PUT')
            @include('services._form', ['service' => $service])
        </form>
    </div>
@endsection
