@extends('layout')

@section('title', $city->name)

@section('content')
    <div class="container py-5">
        <a href="{{ route('cities.index') }}">← К каталогу</a>
        <h1 class="mt-3">{{ $city->name }}</h1>
        <p class="text-body-secondary">Добавлен {{ $city->displayed_date }}</p>
        @auth
            <p>Автор <a href="{{ route('users.cities', $city->user->username) }}">{{ '@'.$city->user->username }}</a></p>
        @endauth
        @if ($city->trashed())
            <p class="text-danger">Мягко удалён {{ $city->deleted_at->format('d.m.Y H:i') }}</p>
        @endif
        <img class="img-fluid detail-image rounded mb-4" src="{{ asset('storage/'.$city->image_path) }}"
             alt="{{ $city->name }}">
        <p class="lead">{{ $city->summary }}</p>
        <p class="city-description">{{ $city->description }}</p>
        <div class="d-flex gap-2 flex-wrap">
            @if ($city->trashed())
                @can('moderate-cities')
                    <form method="post" action="{{ route('cities.restore', $city) }}">
                        @csrf
                        @method('PATCH')
                        <button class="btn btn-dark">Восстановить</button>
                    </form>
                    <form method="post" action="{{ route('cities.force', $city) }}" class="delete-city"
                          data-confirm="Удалить город окончательно?">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger">Удалить окончательно</button>
                    </form>
                @endcan
            @else
                @can('manage-city', $city)
                    <a class="btn btn-dark" href="{{ route('cities.edit', $city) }}">Редактировать</a>
                    <form class="delete-city" data-confirm="Удалить город?" method="post"
                          action="{{ route('cities.destroy', $city) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-outline-danger">Удалить</button>
                    </form>
                @endcan
            @endif
        </div>
        @include('cities.comments')
    </div>
@endsection
