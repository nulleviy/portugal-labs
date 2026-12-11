@extends('layout')

@section('title', 'Страница не найдена')

@section('content')
    <div class="container py-5">
        <h1>Страница не найдена</h1>
        <p>Проверьте адрес или вернитесь к списку городов.</p>
        <a href="{{ route('cities.index') }}">К городам</a>
    </div>
@endsection
