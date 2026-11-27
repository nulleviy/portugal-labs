@extends('layout')

@section('title', 'Регистрация')

@section('content')
    <div class="container py-5">
        <h1 class="mb-4">Регистрация</h1>
        <form method="post" action="{{ route('register') }}" class="col-lg-6">
            @csrf
            <div class="mb-3">
                <label for="name" class="form-label">Имя</label>
                <input id="name" name="name" autocomplete="name" value="{{ old('name') }}"
                       required maxlength="255" class="form-control @error('name') is-invalid @enderror">
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="username" class="form-label">Имя пользователя</label>
                <input id="username" name="username" autocomplete="username" value="{{ old('username') }}"
                       required minlength="3" maxlength="32" pattern="[a-z0-9_\-]+"
                       class="form-control @error('username') is-invalid @enderror">
                @error('username') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">От 3 до 32 символов. Строчные латинские буквы, цифры, дефис и подчёркивание.</div>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Электронная почта</label>
                <input id="email" name="email" type="email" autocomplete="email" value="{{ old('email') }}"
                       required maxlength="255" class="form-control @error('email') is-invalid @enderror">
                @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Пароль</label>
                <input id="password" name="password" type="password" autocomplete="new-password"
                       required minlength="8" class="form-control @error('password') is-invalid @enderror">
                @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label for="password_confirmation" class="form-label">Повторите пароль</label>
                <input id="password_confirmation" name="password_confirmation" type="password"
                       autocomplete="new-password" required minlength="8" class="form-control">
            </div>
            <button class="btn btn-dark">Зарегистрироваться</button>
        </form>
    </div>
@endsection
