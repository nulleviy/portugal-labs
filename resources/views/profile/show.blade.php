@extends('layout')

@section('title', 'Профиль')

@section('content')
    <div class="container py-5">
        <h1 class="mb-4">Профиль</h1>
        <p>{{ $user->name }} <span class="text-body-secondary">{{ '@'.$user->username }}</span></p>
        <p>Электронная почта — {{ $user->email }}</p>
        <a class="btn btn-dark" href="{{ route('users.cities', $user->username) }}">Мои города</a>
    </div>
@endsection
