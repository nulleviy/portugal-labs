<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Города Португалии')</title>
    <link rel="stylesheet" href="{{ mix('css/app.css') }}">
    <script defer src="{{ mix('js/app.js') }}"></script>
</head>
<body>
<header class="site-header sticky-top shadow-sm">
    <nav class="navbar navbar-expand-lg" aria-label="Главная навигация">
        <div class="container-fluid container-xxxl">
            <a class="navbar-brand fw-bold" href="{{ route('cities.index') }}">Города Португалии</a>
            <button type="button" class="navbar-toggler" data-bs-toggle="collapse" data-bs-target="#mainNav"
                    aria-controls="mainNav" aria-expanded="false" aria-label="Открыть меню">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <div class="nav nav-pills ms-auto">
                    <a class="nav-link" href="{{ route('cities.index') }}">Города</a>
                    @auth
                        <a class="nav-link" href="{{ route('users.index') }}">Пользователи</a>
                        <a class="nav-link" href="{{ route('users.cities', auth()->user()->username) }}">Мои города</a>
                        <a class="nav-link" href="{{ route('friends.index') }}">Друзья</a>
                        <a class="nav-link" href="{{ route('friends.feed') }}">Лента друзей</a>
                        <a class="nav-link" href="{{ route('profile.show') }}">Профиль</a>
                        <a class="nav-link" href="{{ route('profile.show') }}#api-token">API-токен</a>
                        @can('moderate-cities')
                            <a class="nav-link" href="{{ route('cities.trash') }}">Удалённые города</a>
                        @endcan
                        <form method="post" action="{{ route('logout') }}">
                            @csrf
                            <button class="nav-link">Выйти</button>
                        </form>
                    @else
                        <a class="nav-link" href="{{ route('login') }}">Войти</a>
                        <a class="nav-link" href="{{ route('register') }}">Регистрация</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>
<main>
    @if (session('status'))
        <div class="container-fluid container-xxxl mt-3">
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        </div>
    @endif
    @yield('content')
</main>
<footer class="py-4 mt-auto">
    <div class="container-fluid container-xxxl">Веб-технологии · Города Португалии</div>
</footer>
</body>
</html>
