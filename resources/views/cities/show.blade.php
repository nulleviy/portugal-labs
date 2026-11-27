@extends('layout')

@section('title', $city->name)

@section('content')
    <div class="container py-5">
        <a href="{{ route('cities.index') }}">← К каталогу</a>
        <h1 class="mt-3">{{ $city->name }}</h1>
        <p class="text-body-secondary">Добавлен {{ $city->displayed_date }}</p>
        <img class="img-fluid detail-image rounded mb-4" src="{{ asset('storage/'.$city->image_path) }}"
             alt="{{ $city->name }}">
        <p class="lead">{{ $city->summary }}</p>
        <p class="city-description">{{ $city->description }}</p>
        <div class="d-flex gap-2 flex-wrap">
            <a class="btn btn-dark" href="{{ route('cities.edit', $city) }}">Редактировать</a>
            <form class="delete-city" data-confirm="Удалить город?" method="post"
                  action="{{ route('cities.destroy', $city) }}">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger">Удалить</button>
            </form>
        </div>
    </div>
@endsection
