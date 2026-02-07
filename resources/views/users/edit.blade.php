@extends('layouts.app')

@section('title', 'Edit user')

@section('content')
    <div class="row-between" style="margin-bottom: 16px;">
        <h1 style="margin: 0;">Edit user</h1>
        <a class="btn btn-secondary" href="{{ route('users.index') }}">Back</a>
    </div>

    <div class="card">
        <form method="POST" action="{{ route('users.update', $user) }}">
            @csrf
            @method('PUT')
            @include('users.form', ['user' => $user])
        </form>
    </div>
@endsection
