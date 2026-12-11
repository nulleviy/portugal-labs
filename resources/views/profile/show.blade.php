@extends('layout')

@section('title', 'Профиль')

@section('content')
    <div class="container py-5">
        <h1 class="mb-4">Профиль</h1>
        <p>{{ $user->name }} <span class="text-body-secondary">{{ '@'.$user->username }}</span></p>
        <p>Электронная почта — {{ $user->email }}</p>
        <a class="btn btn-dark" href="{{ route('users.cities', $user->username) }}">Мои города</a>

        <section id="api-token" class="mt-5 col-lg-8">
            <h2 class="h4">API-токен</h2>
            <p>Создайте персональный токен для запросов к API. Он действует 30 дней и показывается один раз,
                сразу после создания. Скопируйте его и храните отдельно от проекта.</p>
            <p>В Postman выберите тип авторизации Bearer Token и вставьте токен. Для запроса из терминала
                передайте заголовок <code>Authorization: Bearer ВАШ_ТОКЕН</code>.</p>
            @error('token')
                <p class="alert alert-danger" role="alert">{{ $message }}</p>
            @enderror
            @isset($token)
                <label for="issued-api-token" class="form-label">Новый токен</label>
                <textarea id="issued-api-token" class="form-control mb-3 font-monospace" rows="4"
                          readonly spellcheck="false">{{ $token }}</textarea>
            @endisset
            <form method="post" action="{{ route('profile.tokens.store') }}#api-token">
                @csrf
                <button class="btn btn-dark">Создать токен</button>
            </form>
        </section>
    </div>
@endsection
