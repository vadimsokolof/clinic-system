@extends('layouts.app')

@section('title', 'New user')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">New user</h1>
        <a class="btn btn-secondary" href="{{ route('users.index') }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('users.store') }}">
            @csrf
            @include('users.form', ['user' => null])
        </form>
    </div>
@endsection
