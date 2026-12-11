@extends('layout')

@section('title', 'Редактировать комментарий')

@section('content')
    <div class="container py-5">
        <a href="{{ route('cities.show', $city) }}#comments">← К комментариям</a>
        <h1 class="mt-3 mb-4">Редактировать комментарий</h1>
        <form method="post" action="{{ route('comments.update', [$city, $comment]) }}" class="col-lg-8">
            @csrf
            @method('PUT')
            <div class="mb-3">
                <label class="form-label" for="text">Комментарий</label>
                <textarea class="form-control @error('text') is-invalid @enderror" id="text" name="text"
                          required maxlength="{{ \App\Models\Comment::TEXT_MAX }}" rows="4">{{ old('text', $comment->text) }}</textarea>
                @error('text') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <button class="btn btn-dark">Сохранить</button>
        </form>
    </div>
@endsection
