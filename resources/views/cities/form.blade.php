@extends('layout')

@php
    $editing = $city->exists;
    $title = $editing ? 'Редактировать город' : 'Добавить город';
    $action = $editing ? route('cities.update', $city) : route('cities.store');
@endphp

@section('title', $title)

@section('content')
    <div class="container py-5">
        <a href="{{ $editing ? route('cities.show', $city) : route('cities.index') }}">← Назад</a>
        <h1 class="mt-3 mb-4">{{ $title }}</h1>
        <form method="post" action="{{ $action }}" enctype="multipart/form-data" class="col-lg-8">
            @csrf
            @if ($editing)
                @method('PUT')
            @endif
            <div class="mb-3">
                <label class="form-label" for="name">Название</label>
                <input class="form-control @error('name') is-invalid @enderror" id="name" name="name"
                       required maxlength="100" value="{{ old('name', $city->name) }}">
                @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="summary">Краткое описание</label>
                <textarea class="form-control @error('summary') is-invalid @enderror" id="summary" name="summary"
                          required maxlength="240" rows="2">{{ old('summary', $city->summary) }}</textarea>
                @error('summary') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="description">Подробности</label>
                <textarea class="form-control @error('description') is-invalid @enderror" id="description" name="description"
                          required maxlength="5000" rows="6">{{ old('description', $city->description) }}</textarea>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="image">Изображение</label>
                <input type="file" class="form-control @error('image') is-invalid @enderror" id="image" name="image"
                       accept="image/jpeg,image/png,image/webp" @required(!$editing)>
                @error('image') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">JPEG, PNG или WebP до 5 МБ. @if ($editing) Без нового файла сохранится текущее фото. @endif</div>
            </div>
            <button class="btn btn-dark">Сохранить</button>
        </form>
    </div>
@endsection
