@extends('layout')

@section('title', 'Пользователи')

@section('content')
    <div class="container py-5">
        <h1 class="mb-4">Пользователи</h1>
        <ul class="list-group">
            @foreach ($users as $user)
                <li class="list-group-item">
                    <a href="{{ route('users.cities', $user->username) }}">
                        {{ $user->name }} <span class="text-body-secondary">{{ '@'.$user->username }}</span>
                    </a>
                </li>
            @endforeach
        </ul>
    </div>
@endsection
