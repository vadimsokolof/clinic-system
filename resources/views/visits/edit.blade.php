@extends('layouts.app')

@section('title', 'Edit visit')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Edit visit</h1>
        <a class="btn btn-secondary" href="{{ route('visits.show', $visit) }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('visits.update', $visit) }}">
            @csrf
            @method('PUT')
            @include('visits._form', ['visit' => $visit])
        </form>
    </div>
@endsection
