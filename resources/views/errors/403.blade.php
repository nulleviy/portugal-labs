@extends('layout')

@section('title', 'Доступ запрещён')

@section('content')
    <div class="container py-5">
        <h1>Доступ запрещён</h1>
        <p>У вашей учётной записи нет прав на это действие.</p>
        <a href="{{ route('cities.index') }}">К городам</a>
    </div>
@endsection
