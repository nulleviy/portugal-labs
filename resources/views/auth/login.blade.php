@extends('layout')

@section('title', 'Вход')

@section('content')
    <div class="container py-5">
        <h1 class="mb-4">Вход</h1>
        <form method="post" action="{{ route('login') }}" class="col-lg-6">
            @csrf
            <div class="mb-3">
                <label for="email" class="form-label">Электронная почта</label>
                <input id="email" name="email" type="email" autocomplete="email"
                       value="{{ old('email') }}" required class="form-control @error('email') is-invalid @enderror">
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Пароль</label>
                <input id="password" name="password" type="password" autocomplete="current-password"
                       required class="form-control @error('password') is-invalid @enderror">
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button class="btn btn-dark">Войти</button>
        </form>
    </div>
@endsection
