@extends('layout')

@section('title', $title)

@section('content')
    <section class="hero py-5">
        <div class="container-fluid container-xxxl py-3 py-md-4">
            <h1 class="display-5 fw-bold mb-0">{{ $title }}</h1>
        </div>
    </section>

    <section class="py-5">
        <div class="container-fluid container-xxxl">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2 class="h3 mb-0">Каталог</h2>
                @unless(request()->routeIs('cities.trash'))
                    @can('create-city')
                        <a class="btn btn-dark" href="{{ route('cities.create') }}">Добавить</a>
                    @endcan
                @endunless
            </div>
            <div class="row g-4">
                @forelse ($cities as $city)
                    <div class="city-col col-12 col-sm-6 col-lg-4 col-xl-3 col-xxxl">
                        <article class="card city-card h-100 border-0 overflow-hidden">
                            <img class="card-img-top img-fluid city-image"
                                 src="{{ asset('storage/'.$city->image_path) }}" alt="{{ $city->name }}"
                                 width="960" height="600">
                            <div class="card-body d-flex flex-column">
                                <h3 class="card-title h4">{{ $city->name }}</h3>
                                <p class="card-text">{{ $city->summary }}</p>
                                @auth
                                    <p class="small text-body-secondary">
                                        Автор <a href="{{ route('users.cities', $city->user->username) }}">{{ '@'.$city->user->username }}</a>
                                    </p>
                                @endauth
                                @if ($city->trashed())
                                    <p class="small text-danger">Мягко удалён</p>
                                @endif
                                <div class="mt-auto">
                                    <a class="btn btn-dark" href="{{ route('cities.show', $city) }}">Подробнее</a>
                                </div>
                            </div>
                        </article>
                    </div>
                @empty
                    <p>Городов пока нет.</p>
                @endforelse
            </div>
        </div>
    </section>
@endsection
