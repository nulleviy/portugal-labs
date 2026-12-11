@extends('layout')

@section('title', 'Форма устарела')

@section('content')
    <div class="container py-5">
        <h1>Форма устарела</h1>
        <p>Откройте свежую страницу и заполните форму снова.</p>
        <a href="{{ route('cities.index') }}">К городам</a>
    </div>
@endsection
