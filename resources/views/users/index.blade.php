@extends('layout')

@section('title', $title)

@section('content')
    <div class="container py-5">
        <h1 class="mb-4">{{ $title }}</h1>
        <ul class="list-group">
            @forelse ($users as $user)
                <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <a href="{{ route('users.cities', $user->username) }}">
                        {{ $user->name }} <span class="text-body-secondary">{{ '@'.$user->username }}</span>
                    </a>
                    @if (!$user->is(auth()->user()))
                        @if ($friendIds->contains($user->id))
                            <form method="post" action="{{ route('friends.destroy', $user->username) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Удалить из друзей</button>
                            </form>
                        @else
                            <form method="post" action="{{ route('friends.store', $user->username) }}">
                                @csrf
                                <button class="btn btn-sm btn-dark">Добавить в друзья</button>
                            </form>
                        @endif
                    @endif
                </li>
            @empty
                <li class="list-group-item">Друзей пока нет.</li>
            @endforelse
        </ul>
    </div>
@endsection
